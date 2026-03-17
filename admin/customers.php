<?php
require_once __DIR__ . '/functions.php';
est_require_login();
$q = trim($_GET['q'] ?? '');
$data = est_api_get(['mode' => 'admin_customers', 'q' => $q]);
$rows = $data['customers'] ?? [];

$totalCustomers = count($rows);
$totalQuotes = 0;
$totalReservations = 0;
$activeCustomers = 0;
foreach ($rows as $row) {
    $quoteCount = (int)($row['quote_count'] ?? 0);
    $reservationCount = (int)($row['reservation_count'] ?? 0);
    $totalQuotes += $quoteCount;
    $totalReservations += $reservationCount;
    if ($quoteCount > 0 || $reservationCount > 0) {
        $activeCustomers++;
    }
}

est_render_header('고객 DB', 'customers');
?>
<div class="hero-card">
  <div>
    <div class="eyebrow">Customer pipeline</div>
    <h2>고객 흐름 중심 DB</h2>
    <p class="hero-meta">고객별 견적 → 예약 → 최근 진행상태를 한 화면에서 자연스럽게 확인할 수 있도록 정리했습니다.</p>
  </div>
  <div class="hero-side">
    <div class="kpi-mini"><span>전체 고객</span><strong><?php echo number_format($totalCustomers); ?></strong></div>
    <div class="kpi-mini"><span>활성 고객</span><strong><?php echo number_format($activeCustomers); ?></strong></div>
  </div>
</div>

<div class="grid-4 mt-16">
  <div class="card"><div class="kpi-label">전체 고객 수</div><div class="kpi-value"><?php echo number_format($totalCustomers); ?></div></div>
  <div class="card"><div class="kpi-label">전체 견적 수</div><div class="kpi-value"><?php echo number_format($totalQuotes); ?></div></div>
  <div class="card"><div class="kpi-label">전체 예약 수</div><div class="kpi-value"><?php echo number_format($totalReservations); ?></div></div>
  <div class="card"><div class="kpi-label">고객당 평균 견적</div><div class="kpi-value"><?php echo $totalCustomers > 0 ? number_format($totalQuotes / $totalCustomers, 1) : '0.0'; ?></div></div>
</div>

<div class="card mt-24">
  <div class="section-head compact">
    <div>
      <h2>고객 360 리스트</h2>
      <p>고객별 최근 접점과 진행 흐름을 기준으로 우선순위를 빠르게 판단할 수 있습니다.</p>
    </div>
  </div>
  <form class="filter-bar" method="get">
    <input type="text" name="q" value="<?php echo est_h($q); ?>" placeholder="업체명, 담당자, 이메일, 연락처, 최근 견적번호 검색">
    <button class="btn primary" type="submit">검색</button>
    <?php if ($q !== ''): ?>
      <a class="btn" href="<?php echo est_admin_base_url('customers.php'); ?>">초기화</a>
    <?php endif; ?>
  </form>

  <?php if (!empty($rows)): ?>
    <div class="customer-stream-list">
      <?php foreach ($rows as $row):
        $quoteCount = (int)($row['quote_count'] ?? 0);
        $reservationCount = (int)($row['reservation_count'] ?? 0);
        $lastQuoteId = trim((string)($row['last_quote_id'] ?? ''));
        $stageLabel = $reservationCount > 0 ? '예약 진행 고객' : ($quoteCount > 0 ? '견적 진행 고객' : '초기 문의 고객');
        $stageClass = $reservationCount > 0 ? 'is-green' : ($quoteCount > 0 ? 'is-indigo' : 'is-gray');
      ?>
      <article class="customer-stream-card">
        <div class="customer-stream-main">
          <div class="customer-stream-top">
            <div>
              <h3><?php echo est_h($row['company_name'] ?: '업체명 미확인'); ?></h3>
              <p><?php echo est_h($row['manager_name'] ?: '담당자 미확인'); ?> · <?php echo est_h($row['email'] ?: ($row['phone'] ?: '-')); ?></p>
            </div>
            <span class="badge <?php echo $stageClass; ?>"><?php echo est_h($stageLabel); ?></span>
          </div>

          <div class="customer-stream-meta">
            <div class="stream-chip"><span>연락처</span><strong><?php echo est_h($row['phone'] ?: '-'); ?></strong></div>
            <div class="stream-chip"><span>이메일</span><strong><?php echo est_h($row['email'] ?: '-'); ?></strong></div>
            <div class="stream-chip"><span>최근 견적</span><strong class="mono"><?php echo est_h($lastQuoteId ?: '-'); ?></strong></div>
          </div>

          <div class="customer-pipeline">
            <div class="pipeline-step <?php echo $quoteCount > 0 ? 'done' : ''; ?>">
              <span class="pipeline-dot"></span>
              <div>
                <strong>견적</strong>
                <p><?php echo number_format($quoteCount); ?>건</p>
              </div>
            </div>
            <div class="pipeline-step <?php echo $reservationCount > 0 ? 'done' : ''; ?>">
              <span class="pipeline-dot"></span>
              <div>
                <strong>예약</strong>
                <p><?php echo number_format($reservationCount); ?>건</p>
              </div>
            </div>
            <div class="pipeline-step <?php echo $reservationCount > 0 ? 'done' : ''; ?> muted">
              <span class="pipeline-dot"></span>
              <div>
                <strong>상담 후속</strong>
                <p><?php echo $reservationCount > 0 ? '후속 관리 필요' : '예약 대기'; ?></p>
              </div>
            </div>
          </div>
        </div>
        <div class="customer-stream-actions">
          <a class="btn primary" href="<?php echo est_admin_base_url('customer-view.php?customer_key=' . urlencode($row['customer_key'] ?? '')); ?>">고객 상세</a>
          <?php if ($lastQuoteId !== ''): ?>
            <a class="btn" href="<?php echo est_admin_base_url('quote-view.php?quote_id=' . urlencode($lastQuoteId)); ?>">최근 견적</a>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <strong>조건에 맞는 고객이 없습니다.</strong>
      <p>검색어를 비우고 다시 보거나, 새 견적 접수 후 고객 흐름을 확인해보세요.</p>
    </div>
  <?php endif; ?>
</div>
<?php est_render_footer(); ?>
