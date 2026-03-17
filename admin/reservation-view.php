<?php
require_once __DIR__ . '/functions.php';
est_require_login();

$reservationId = trim($_GET['reservation_id'] ?? '');
if ($reservationId === '') {
    est_flash('error', '예약번호가 없습니다.');
    header('Location: ' . est_admin_base_url('reservations.php'));
    exit;
}

/**
 * 역할:
 * 예약 정보 저장 처리
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postReservationId = trim($_POST['reservation_id'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $handledBy = trim($_POST['handled_by'] ?? '');
    $confirmedDatetime = trim($_POST['confirmed_datetime'] ?? '');
    $adminMemo = trim($_POST['admin_memo'] ?? '');

    if ($postReservationId === '') {
        est_flash('error', '예약번호가 누락되었습니다.');
        header('Location: ' . est_admin_base_url('reservations.php'));
        exit;
    }

    // functions.php 에 est_api_post()가 있다고 가정
    $result = est_api_post([
        'action_type' => 'admin_update_reservation',
        'reservation_id' => $postReservationId,
        'status' => $status,
        'handled_by' => $handledBy,
        'confirmed_datetime' => $confirmedDatetime,
        'admin_memo' => $adminMemo,
        'actor' => '관리자'
    ]);

    if (!empty($result['success'])) {
        est_flash('success', $result['message'] ?? '예약 정보가 저장되었습니다.');
        header('Location: ' . est_admin_base_url('reservation-view.php?reservation_id=' . urlencode($postReservationId)));
        exit;
    } else {
        est_flash('error', $result['message'] ?? '예약 정보 저장 중 오류가 발생했습니다.');
        header('Location: ' . est_admin_base_url('reservation-view.php?reservation_id=' . urlencode($postReservationId)));
        exit;
    }
}

/**
 * 역할:
 * 상세 데이터 조회
 */
$data = est_api_get([
    'mode' => 'admin_reservation_detail',
    'reservation_id' => $reservationId
]);

$reservation = $data['reservation'] ?? null;
$quote = $data['quote'] ?? [];
$inquiry = $data['inquiry'] ?? [];
$activities = $data['activities'] ?? [];

if (!$reservation) {
    est_flash('error', $data['message'] ?? '예약 데이터를 불러오지 못했습니다.');
    header('Location: ' . est_admin_base_url('reservations.php'));
    exit;
}

$quoteId = trim((string)($reservation['quote_id'] ?? ($quote['quote_id'] ?? '')));
$companyName = trim((string)($reservation['company_name'] ?? ($inquiry['company_name'] ?? '-')));
$managerName = trim((string)($reservation['manager_name'] ?? ($inquiry['manager_name'] ?? '-')));
$phone = trim((string)($reservation['phone'] ?? ($inquiry['phone'] ?? '-')));
$email = trim((string)($reservation['email'] ?? ($inquiry['email'] ?? '-')));

$status = trim((string)($reservation['status'] ?? '접수'));
$handledBy = trim((string)($reservation['handled_by'] ?? ''));
$confirmedDatetime = trim((string)($reservation['confirmed_datetime'] ?? ''));
$adminMemo = trim((string)($reservation['admin_memo'] ?? ''));

$preferredDate = trim((string)($reservation['preferred_date'] ?? ''));
$preferredTime = trim((string)($reservation['preferred_time'] ?? ''));
$consultType = trim((string)($reservation['consult_type'] ?? ''));
$message = trim((string)($reservation['message'] ?? ''));

$flowClass = 'is-gray';
if (in_array($status, ['확정', '완료'], true)) {
    $flowClass = 'is-green';
} elseif (in_array($status, ['확인중'], true)) {
    $flowClass = 'is-indigo';
} elseif (in_array($status, ['취소'], true)) {
    $flowClass = 'is-red';
}

est_render_header('예약 상세', 'reservations');
?>

<div class="hero-card">
  <div>
    <div class="eyebrow">Reservation 360</div>
    <h2><?php echo est_h($companyName ?: '업체명 미확인'); ?></h2>
    <p class="hero-meta">
      예약번호 <?php echo est_h($reservation['reservation_id'] ?? '-'); ?>
      · 견적번호 <?php echo est_h($quoteId ?: '-'); ?>
    </p>
  </div>
  <div class="hero-side">
    <div class="kpi-mini">
      <span>현재 상태</span>
      <strong><?php echo est_h($status ?: '-'); ?></strong>
    </div>
    <div class="kpi-mini">
      <span>희망 일정</span>
      <strong class="mono"><?php echo est_h(trim($preferredDate . ' ' . $preferredTime) ?: '-'); ?></strong>
    </div>
  </div>
</div>

<div class="grid-4 mt-16">
  <div class="card">
    <div class="kpi-label">예약 상태</div>
    <div class="kpi-value">
      <span class="badge <?php echo $flowClass; ?>"><?php echo est_h($status ?: '-'); ?></span>
    </div>
  </div>
  <div class="card">
    <div class="kpi-label">상담 방식</div>
    <div class="kpi-value small"><?php echo est_h($consultType ?: '-'); ?></div>
  </div>
  <div class="card">
    <div class="kpi-label">담당자</div>
    <div class="kpi-value small"><?php echo est_h($handledBy ?: '-'); ?></div>
  </div>
  <div class="card">
    <div class="kpi-label">확정 일시</div>
    <div class="kpi-value small mono"><?php echo est_h($confirmedDatetime ?: '-'); ?></div>
  </div>
</div>

<div class="grid-2 mt-24">
  <div class="card">
    <div class="section-head compact">
      <div>
        <h2>기본 정보</h2>
        <p>예약의 기본 고객 정보와 상담 요청 내용을 확인합니다.</p>
      </div>
    </div>

    <div class="detail-grid">
      <div class="detail-box">
        <div class="detail-label">업체명</div>
        <div class="detail-value"><?php echo est_h($companyName ?: '-'); ?></div>
      </div>

      <div class="detail-box">
        <div class="detail-label">담당자</div>
        <div class="detail-value"><?php echo est_h($managerName ?: '-'); ?></div>
      </div>

      <div class="detail-box">
        <div class="detail-label">연락처</div>
        <div class="detail-value"><?php echo est_h($phone ?: '-'); ?></div>
      </div>

      <div class="detail-box">
        <div class="detail-label">이메일</div>
        <div class="detail-value"><?php echo est_h($email ?: '-'); ?></div>
      </div>

      <div class="detail-box">
        <div class="detail-label">희망 상담일</div>
        <div class="detail-value"><?php echo est_h($preferredDate ?: '-'); ?></div>
      </div>

      <div class="detail-box">
        <div class="detail-label">희망 시간대</div>
        <div class="detail-value"><?php echo est_h($preferredTime ?: '-'); ?></div>
      </div>

      <div class="detail-box">
        <div class="detail-label">상담 방식</div>
        <div class="detail-value"><?php echo est_h($consultType ?: '-'); ?></div>
      </div>

      <div class="detail-box">
        <div class="detail-label">견적번호</div>
        <div class="detail-value mono"><?php echo est_h($quoteId ?: '-'); ?></div>
      </div>

      <div class="detail-box detail-box-wide">
        <div class="detail-label">상담 시 미리 전달할 내용</div>
        <div class="detail-value"><?php echo nl2br(est_h($message ?: '-')); ?></div>
      </div>
    </div>

    <?php if ($quoteId !== ''): ?>
      <div class="actions mt-16">
        <a class="btn primary" href="<?php echo est_admin_base_url('quote-view.php?quote_id=' . urlencode($quoteId)); ?>">연결된 견적 보기</a>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="section-head compact">
      <div>
        <h2>예약 관리</h2>
        <p>상태, 담당자, 확정 일시, 관리자 메모를 저장할 수 있습니다.</p>
      </div>
    </div>

    <form method="post">
      <input type="hidden" name="reservation_id" value="<?php echo est_h($reservation['reservation_id'] ?? ''); ?>">

      <div class="detail-grid">
        <div class="detail-box">
          <div class="detail-label">예약 상태</div>
          <div class="detail-value">
            <select name="status" style="width:100%;min-height:42px;border:1px solid #dbe4ef;border-radius:12px;padding:0 12px;">
              <?php
              $statusOptions = ['접수', '확인중', '확정', '완료', '취소'];
              foreach ($statusOptions as $opt):
              ?>
                <option value="<?php echo est_h($opt); ?>" <?php echo $status === $opt ? 'selected' : ''; ?>>
                  <?php echo est_h($opt); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="detail-box">
          <div class="detail-label">담당자 지정</div>
          <div class="detail-value">
            <input type="text" name="handled_by" value="<?php echo est_h($handledBy); ?>" placeholder="예: 김왕현"
                   style="width:100%;min-height:42px;border:1px solid #dbe4ef;border-radius:12px;padding:0 12px;">
          </div>
        </div>

        <div class="detail-box detail-box-wide">
          <div class="detail-label">확정 일시</div>
          <div class="detail-value">
            <input type="text" name="confirmed_datetime" value="<?php echo est_h($confirmedDatetime); ?>"
                   placeholder="예: 2026-03-18 14:00"
                   style="width:100%;min-height:42px;border:1px solid #dbe4ef;border-radius:12px;padding:0 12px;">
          </div>
        </div>

        <div class="detail-box detail-box-wide">
          <div class="detail-label">관리자 메모</div>
          <div class="detail-value">
            <textarea name="admin_memo"
                      placeholder="예: 일정 조율 필요, 통화 완료, 후속 연락 예정"
                      style="width:100%;min-height:140px;border:1px solid #dbe4ef;border-radius:12px;padding:12px;"><?php echo est_h($adminMemo); ?></textarea>
          </div>
        </div>
      </div>

      <div class="actions mt-16">
        <button type="submit" class="btn primary">예약 정보 저장</button>
        <a class="btn" href="<?php echo est_admin_base_url('reservations.php'); ?>">목록으로</a>
      </div>
    </form>
  </div>
</div>

<div class="card mt-24">
  <div class="section-head compact">
    <div>
      <h2>최근 활동 로그</h2>
      <p>예약과 관련된 변경 이력을 시간 순서대로 확인합니다.</p>
    </div>
  </div>

  <?php if (!empty($activities)): ?>
    <div class="activity-list">
      <?php foreach ($activities as $log): ?>
        <div class="activity-item">
          <div class="activity-title">
            <strong><?php echo est_h($log['action_label'] ?? '-'); ?></strong>
            <span class="badge is-gray"><?php echo est_h($log['action_code'] ?? '-'); ?></span>
          </div>
          <div class="activity-meta">
            <span><?php echo est_h($log['created_at'] ?? '-'); ?></span>
            <span><?php echo est_h($log['actor'] ?? '-'); ?></span>
            <span class="mono"><?php echo est_h($log['target_id'] ?? '-'); ?></span>
          </div>
          <?php if (!empty($log['note'])): ?>
            <div class="activity-note"><?php echo nl2br(est_h($log['note'])); ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <strong>활동 로그가 없습니다.</strong>
      <p>상태 변경, 담당자 지정, 메모 저장 이력이 쌓이면 여기에 표시됩니다.</p>
    </div>
  <?php endif; ?>
</div>

<?php est_render_footer(); ?>