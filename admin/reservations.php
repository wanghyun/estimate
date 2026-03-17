<?php
require_once __DIR__ . '/functions.php';
est_require_login();

$data = est_api_get([
    'mode' => 'admin_reservations'
]);

$reservations = $data['reservations'] ?? [];

$groups = [
    '접수' => [],
    '확인중' => [],
    '확정' => [],
    '완료' => [],
    '취소' => []
];

foreach ($reservations as $row) {
    $status = trim((string)($row['status'] ?? '접수'));
    if (!isset($groups[$status])) {
        $groups['접수'][] = $row;
    } else {
        $groups[$status][] = $row;
    }
}

est_render_header('예약 관리', 'reservations');
?>

<div class="hero-card">
  <div>
    <div class="eyebrow">Reservation CRM Board</div>
    <h2>예약 관리 보드</h2>
    <p class="hero-meta">예약 상태를 컬럼별로 보고, 카드에서 바로 상태를 변경할 수 있습니다.</p>
  </div>
  <div class="hero-side">
    <div class="kpi-mini">
      <span>전체 예약</span>
      <strong><?php echo number_format(count($reservations)); ?></strong>
    </div>
    <div class="kpi-mini">
      <span>오늘 예약</span>
      <strong>
        <?php
        $todayCount = 0;
        $today = date('Y-m-d');
        foreach ($reservations as $r) {
            $createdAt = trim((string)($r['created_at'] ?? ''));
            if ($createdAt !== '' && strpos($createdAt, $today) === 0) {
                $todayCount++;
            }
        }
        echo number_format($todayCount);
        ?>
      </strong>
    </div>
  </div>
</div>

<div class="filter-bar mt-16">
  <input type="text" id="boardSearch" placeholder="업체명, 예약번호, 견적번호 검색">
</div>

<div class="reservation-board mt-24" id="reservationBoard">
  <?php foreach ($groups as $status => $items): ?>
    <div class="reservation-column" data-status="<?php echo est_h($status); ?>">
      <div class="reservation-column-head">
        <div>
          <h3><?php echo est_h($status); ?></h3>
          <p><?php echo number_format(count($items)); ?>건</p>
        </div>
      </div>

      <div class="reservation-card-list">
        <?php if (!empty($items)): ?>
          <?php foreach ($items as $row): ?>
            <?php
              $reservationId = trim((string)($row['reservation_id'] ?? ''));
              $quoteId = trim((string)($row['quote_id'] ?? ''));
              $companyName = trim((string)($row['company_name'] ?? '-'));
              $preferredDate = trim((string)($row['preferred_date'] ?? ''));
              $preferredTime = trim((string)($row['preferred_time'] ?? ''));
              $consultType = trim((string)($row['consult_type'] ?? ''));
              $phone = trim((string)($row['phone'] ?? ''));
              $handledBy = trim((string)($row['handled_by'] ?? ''));
              $badgeClass = 'is-gray';

              if ($status === '확인중') $badgeClass = 'is-indigo';
              if ($status === '확정') $badgeClass = 'is-green';
              if ($status === '완료') $badgeClass = 'is-blue';
              if ($status === '취소') $badgeClass = 'is-red';
            ?>
            <div
              class="reservation-board-card"
              data-search="<?php echo est_h(mb_strtolower($reservationId . ' ' . $quoteId . ' ' . $companyName . ' ' . $phone)); ?>"
              data-reservation-id="<?php echo est_h($reservationId); ?>"
            >
              <div class="reservation-board-top">
                <div>
                  <div class="mono small"><?php echo est_h($reservationId); ?></div>
                  <h4><?php echo est_h($companyName ?: '-'); ?></h4>
                </div>
                <span class="badge <?php echo $badgeClass; ?>"><?php echo est_h($status); ?></span>
              </div>

              <div class="reservation-board-meta">
                <div class="stream-chip">
                  <span>견적번호</span>
                  <strong class="mono"><?php echo est_h($quoteId ?: '-'); ?></strong>
                </div>
                <div class="stream-chip">
                  <span>희망 일정</span>
                  <strong><?php echo est_h(trim($preferredDate . ' ' . $preferredTime) ?: '-'); ?></strong>
                </div>
                <div class="stream-chip">
                  <span>상담 방식</span>
                  <strong><?php echo est_h($consultType ?: '-'); ?></strong>
                </div>
              </div>

              <div class="detail-grid">
                <div class="detail-box">
                  <div class="detail-label">연락처</div>
                  <div class="detail-value"><?php echo est_h($phone ?: '-'); ?></div>
                </div>
                <div class="detail-box">
                  <div class="detail-label">담당자</div>
                  <div class="detail-value"><?php echo est_h($handledBy ?: '-'); ?></div>
                </div>
              </div>

              <div class="reservation-board-actions">
                <select class="reservation-status-select" data-reservation-id="<?php echo est_h($reservationId); ?>">
                  <?php foreach (array_keys($groups) as $opt): ?>
                    <option value="<?php echo est_h($opt); ?>" <?php echo $status === $opt ? 'selected' : ''; ?>>
                      <?php echo est_h($opt); ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <a class="btn sm" href="<?php echo est_admin_base_url('reservation-view.php?reservation_id=' . urlencode($reservationId)); ?>">
                  상세 보기
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-state is-board-empty">
            <strong>데이터 없음</strong>
            <p>이 상태의 예약이 없습니다.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const searchInput = document.getElementById('boardSearch');
  const cards = Array.from(document.querySelectorAll('.reservation-board-card'));
  const statusSelects = Array.from(document.querySelectorAll('.reservation-status-select'));

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const keyword = (this.value || '').trim().toLowerCase();

      cards.forEach(function (card) {
        const haystack = (card.getAttribute('data-search') || '').toLowerCase();
        card.style.display = (!keyword || haystack.indexOf(keyword) > -1) ? '' : 'none';
      });
    });
  }

  statusSelects.forEach(function (selectEl) {
    selectEl.addEventListener('change', function () {
      const reservationId = this.getAttribute('data-reservation-id');
      const status = this.value;
      const originalValue = this.getAttribute('data-original') || '';

      this.disabled = true;

      const formData = new FormData();
      formData.append('action_type', 'admin_update_reservation_status_only');
      formData.append('reservation_id', reservationId);
      formData.append('status', status);

      fetch('<?php echo est_h(EST_ADMIN_AJAX_URL ?? 'ajax.php'); ?>', {
        method: 'POST',
        body: formData
      })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (!json || !json.success) {
          alert(json && json.message ? json.message : '상태 변경에 실패했습니다.');
          window.location.reload();
          return;
        }
        window.location.reload();
      })
      .catch(function () {
        alert('상태 변경 중 오류가 발생했습니다.');
        window.location.reload();
      })
      .finally(() => {
        selectEl.disabled = false;
      });
    });
  });
});
</script>

<?php est_render_footer(); ?>