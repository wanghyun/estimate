<?php
require_once __DIR__ . '/functions.php';
est_require_login();

$data = est_api_get(['mode' => 'admin_dashboard_stats']);

$summary = $data['summary'] ?? [
    'today_quotes' => 0,
    'today_reservations' => 0,
    'active_quotes' => 0,
    'month_expected_revenue' => 0
];

$recentQuotes = $data['recent_quotes'] ?? [];
$recentReservations = $data['recent_reservations'] ?? [];
$recentActivities = $data['recent_activities'] ?? [];
$monthlyQuotes = $data['monthly_quotes'] ?? [];
$monthlyReservations = $data['monthly_reservations'] ?? [];
$quoteStatusCounts = $data['quote_status_counts'] ?? [];

est_render_header('Dashboard', 'dashboard');
?>

<div class="hero-card">
  <div>
    <div class="eyebrow">Estimate SaaS Dashboard</div>
    <h2>운영 현황판</h2>
    <p class="hero-meta">오늘 접수부터 월별 흐름, 최근 활동까지 한 화면에서 빠르게 확인합니다.</p>
  </div>
  <div class="hero-side">
    <div class="kpi-mini"><span>오늘 견적</span><strong><?php echo number_format((int)$summary['today_quotes']); ?></strong></div>
    <div class="kpi-mini"><span>오늘 예약</span><strong><?php echo number_format((int)$summary['today_reservations']); ?></strong></div>
  </div>
</div>

<div class="grid-4 mt-16">
  <div class="card">
    <div class="kpi-label">오늘 견적 수</div>
    <div class="kpi-value"><?php echo number_format((int)$summary['today_quotes']); ?></div>
  </div>
  <div class="card">
    <div class="kpi-label">오늘 예약 수</div>
    <div class="kpi-value"><?php echo number_format((int)$summary['today_reservations']); ?></div>
  </div>
  <div class="card">
    <div class="kpi-label">진행 중 견적</div>
    <div class="kpi-value"><?php echo number_format((int)$summary['active_quotes']); ?></div>
  </div>
  <div class="card">
    <div class="kpi-label">이번 달 예상 매출</div>
    <div class="kpi-value"><?php echo est_money($summary['month_expected_revenue'] ?? 0); ?></div>
  </div>
</div>

<div class="grid-2 mt-24">
  <div class="card">
    <div class="section-head compact">
      <div>
        <h2>월별 견적 추이</h2>
        <p>최근 6개월 기준 견적 생성 흐름</p>
      </div>
    </div>
    <div style="height:320px;">
      <canvas id="quotesChart"></canvas>
    </div>
  </div>

  <div class="card">
    <div class="section-head compact">
      <div>
        <h2>월별 예약 추이</h2>
        <p>최근 6개월 기준 예약 생성 흐름</p>
      </div>
    </div>
    <div style="height:320px;">
      <canvas id="reservationsChart"></canvas>
    </div>
  </div>
</div>

<div class="card mt-24">
  <div class="section-head compact">
    <div>
      <h2>견적 상태 분포</h2>
      <p>현재 파이프라인 상태 분포를 빠르게 확인합니다.</p>
    </div>
  </div>
  <div style="max-width:420px;height:320px;">
    <canvas id="statusChart"></canvas>
  </div>
</div>

<div class="grid-2 mt-24">
  <div class="card">
    <div class="section-head compact">
      <div>
        <h2>최근 견적</h2>
        <p>가장 최근 생성된 견적 5건</p>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>견적번호</th>
            <th>업체명</th>
            <th>금액</th>
            <th>상태</th>
            <th>액션</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($recentQuotes)): ?>
            <?php foreach ($recentQuotes as $row): ?>
              <tr>
                <td class="mono"><?php echo est_h($row['quote_id']); ?></td>
                <td><?php echo est_h($row['company_name'] ?: '-'); ?></td>
                <td class="amount"><?php echo est_money($row['display_total_price'] ?? $row['total_price'] ?? 0); ?></td>
                <td><span class="badge <?php echo est_status_class($row['status'] ?? ''); ?>"><?php echo est_h($row['status'] ?? '-'); ?></span></td>
                <td>
                  <a class="btn sm primary" href="<?php echo est_admin_base_url('quote-view.php?quote_id=' . urlencode($row['quote_id'])); ?>">견적 보기</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" class="empty-cell">최근 견적 데이터가 없습니다.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="section-head compact">
      <div>
        <h2>최근 예약</h2>
        <p>가장 최근 접수된 예약 5건</p>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>예약번호</th>
            <th>업체명</th>
            <th>희망일시</th>
            <th>상태</th>
            <th>액션</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($recentReservations)): ?>
            <?php foreach ($recentReservations as $row): ?>
              <tr>
                <td class="mono"><?php echo est_h($row['reservation_id']); ?></td>
                <td><?php echo est_h($row['company_name'] ?: '-'); ?></td>
                <td><?php echo est_h(trim(($row['preferred_date'] ?? '') . ' ' . ($row['preferred_time'] ?? '')) ?: '-'); ?></td>
                <td><span class="badge <?php echo est_status_class($row['status'] ?? ''); ?>"><?php echo est_h($row['status'] ?? '-'); ?></span></td>
                <td>
                  <a class="btn sm" href="<?php echo est_admin_base_url('reservation-view.php?reservation_id=' . urlencode($row['reservation_id'])); ?>">예약 보기</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" class="empty-cell">최근 예약 데이터가 없습니다.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card mt-24">
  <div class="section-head compact">
    <div>
      <h2>최근 활동 로그</h2>
      <p>관리자 작업 기록과 시스템 흐름을 최근 순서대로 확인합니다.</p>
    </div>
  </div>

  <?php if (!empty($recentActivities)): ?>
    <div class="activity-list">
      <?php foreach ($recentActivities as $log): ?>
        <div class="activity-item">
          <div class="activity-title">
            <strong><?php echo est_h($log['action_label'] ?? '-'); ?></strong>
            <span class="badge is-gray"><?php echo est_h($log['target_type'] ?? '-'); ?></span>
          </div>
          <div class="activity-meta">
            <span class="mono"><?php echo est_h($log['target_id'] ?? '-'); ?></span>
            <span><?php echo est_h($log['created_at'] ?? '-'); ?></span>
            <span><?php echo est_h($log['actor'] ?? '-'); ?></span>
          </div>
          <?php if (!empty($log['note'])): ?>
            <div class="activity-note"><?php echo nl2br(est_h($log['note'])); ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <strong>최근 활동이 없습니다.</strong>
      <p>견적 저장, 예약 변경, PDF 재발송 등의 활동이 쌓이면 여기에 표시됩니다.</p>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const dashboardStats = <?php echo json_encode([
    'monthly_quotes' => $monthlyQuotes,
    'monthly_reservations' => $monthlyReservations,
    'quote_status_counts' => $quoteStatusCounts
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

// 월별 견적 차트
const quoteLabels = dashboardStats.monthly_quotes.map(item => item.month);
const quoteCounts = dashboardStats.monthly_quotes.map(item => Number(item.count || 0));

new Chart(document.getElementById('quotesChart'), {
  type: 'bar',
  data: {
    labels: quoteLabels,
    datasets: [{
      label: '견적 건수',
      data: quoteCounts,
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false
  }
});

// 월별 예약 차트
const reservationLabels = dashboardStats.monthly_reservations.map(item => item.month);
const reservationCounts = dashboardStats.monthly_reservations.map(item => Number(item.count || 0));

new Chart(document.getElementById('reservationsChart'), {
  type: 'bar',
  data: {
    labels: reservationLabels,
    datasets: [{
      label: '예약 건수',
      data: reservationCounts,
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false
  }
});

// 상태 분포 차트
const statusLabels = dashboardStats.quote_status_counts.map(item => item.status);
const statusCounts = dashboardStats.quote_status_counts.map(item => Number(item.count || 0));

new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: statusLabels,
    datasets: [{
      label: '상태별 건수',
      data: statusCounts,
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false
  }
});
</script>

<?php est_render_footer(); ?>