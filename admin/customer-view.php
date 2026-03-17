<?php
require_once __DIR__ . '/functions.php';
est_require_login();
$customerKey = trim($_GET['customer_key'] ?? '');
if (!$customerKey) {
    est_flash('error', '고객 키가 없습니다.');
    header('Location: ' . est_admin_base_url('customers.php'));
    exit;
}
$data = est_api_get(['mode' => 'admin_customer_detail', 'customer_key' => $customerKey]);
$customer = $data['customer'] ?? null;
if (!$customer) {
    est_flash('error', $data['message'] ?? '고객 데이터를 불러오지 못했습니다.');
    header('Location: ' . est_admin_base_url('customers.php'));
    exit;
}

$quotes = $customer['quotes'] ?? [];
$reservations = $customer['reservations'] ?? [];
$latestQuote = !empty($quotes) ? $quotes[0] : null;
$latestReservation = !empty($reservations) ? $reservations[0] : null;
$flowStatus = !empty($reservations) ? '예약 진행 중' : (!empty($quotes) ? '견적 진행 중' : '초기 문의');
$flowClass = !empty($reservations) ? 'is-green' : (!empty($quotes) ? 'is-indigo' : 'is-gray');

est_render_header('고객 상세', 'customers');
?>
<div class="hero-card">
  <div>
    <div class="eyebrow">고객 360</div>
    <h2><?php echo est_h($customer['company_name'] ?: '업체명 미확인'); ?></h2>
    <p class="hero-meta"><?php echo est_h($customer['manager_name'] ?: '-'); ?> · <?php echo est_h($customer['email'] ?: ($customer['phone'] ?: '-')); ?></p>
  </div>
  <div class="hero-side">
    <div class="kpi-mini"><span>현재 단계</span><strong><?php echo est_h($flowStatus); ?></strong></div>
    <div class="kpi-mini"><span>최근 견적</span><strong class="mono"><?php echo est_h($latestQuote['quote_id'] ?? '-'); ?></strong></div>
  </div>
</div>

<div class="grid-4 mt-16">
  <div class="card"><div class="kpi-label">견적 수</div><div class="kpi-value"><?php echo number_format((int)($customer['quote_count'] ?? 0)); ?></div></div>
  <div class="card"><div class="kpi-label">예약 수</div><div class="kpi-value"><?php echo number_format((int)($customer['reservation_count'] ?? 0)); ?></div></div>
  <div class="card"><div class="kpi-label">최근 예약</div><div class="kpi-value mono small"><?php echo est_h($latestReservation['reservation_id'] ?? '-'); ?></div></div>
  <div class="card"><div class="kpi-label">현재 흐름</div><div class="kpi-value"><span class="badge <?php echo $flowClass; ?>"><?php echo est_h($flowStatus); ?></span></div></div>
</div>

<div class="grid-2 mt-24">
  <div class="card">
    <div class="section-head compact"><div><h2>기본 정보</h2><p>실제 연락과 후속 상담에 필요한 기본값입니다.</p></div></div>
    <div class="detail-grid">
      <div class="detail-box"><div class="detail-label">업체명</div><div class="detail-value"><?php echo est_h($customer['company_name'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">담당자</div><div class="detail-value"><?php echo est_h($customer['manager_name'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">이메일</div><div class="detail-value"><?php echo est_h($customer['email'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">연락처</div><div class="detail-value"><?php echo est_h($customer['phone'] ?? '-'); ?></div></div>
      <div class="detail-box detail-box-wide"><div class="detail-label">최근 견적번호</div><div class="detail-value mono"><?php echo est_h($customer['last_quote_id'] ?? '-'); ?></div></div>
    </div>
  </div>
  <div class="card">
    <div class="section-head compact"><div><h2>고객 흐름 요약</h2><p>처음 문의부터 최근 예약까지 흐름을 한눈에 보여줍니다.</p></div></div>
    <div class="customer-flow-board">
      <div class="flow-node <?php echo !empty($quotes) ? 'done' : ''; ?>">
        <span class="flow-node-dot"></span>
        <div>
          <strong>견적 접수</strong>
          <p><?php echo !empty($quotes) ? '견적 이력 ' . number_format(count($quotes)) . '건' : '아직 견적 이력 없음'; ?></p>
        </div>
      </div>
      <div class="flow-node <?php echo !empty($reservations) ? 'done' : ''; ?>">
        <span class="flow-node-dot"></span>
        <div>
          <strong>상담 예약</strong>
          <p><?php echo !empty($reservations) ? '예약 이력 ' . number_format(count($reservations)) . '건' : '예약 대기 상태'; ?></p>
        </div>
      </div>
      <div class="flow-node <?php echo !empty($reservations) ? 'done' : ''; ?> muted">
        <span class="flow-node-dot"></span>
        <div>
          <strong>후속 관리</strong>
          <p><?php echo !empty($latestReservation) ? est_h(trim(($latestReservation['preferred_date'] ?? '') . ' ' . ($latestReservation['preferred_time'] ?? ''))) : '상담 일정 미확정'; ?></p>
        </div>
      </div>
    </div>
    <div class="callout-box mt-16">
      <strong>빠른 판단</strong>
      <p>
        <?php
          if (!empty($latestReservation)) {
              echo '최근 예약이 등록된 고객입니다. 상담 결과와 후속 액션을 우선 기록하는 것이 좋습니다.';
          } elseif (!empty($latestQuote)) {
              echo '견적은 발행되었지만 예약은 아직 없는 고객입니다. 예약 유도 또는 재안내가 필요한 상태입니다.';
          } else {
              echo '초기 문의 단계 고객입니다. 기본 정보 확인 후 견적 생성 흐름을 먼저 점검하세요.';
          }
        ?>
      </p>
    </div>
  </div>
</div>

<div class="grid-2 mt-24">
  <div class="card">
    <div class="section-head compact"><div><h2>견적 이력</h2><p>최근 견적부터 확인할 수 있습니다.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>견적번호</th><th>생성일</th><th>금액</th><th>상태</th><th>액션</th></tr></thead><tbody>
    <?php if (!empty($quotes)): foreach ($quotes as $quote): ?>
      <tr>
        <td class="mono"><?php echo est_h($quote['quote_id']); ?></td>
        <td><?php echo est_h($quote['created_at']); ?></td>
        <td class="amount"><?php echo est_money($quote['display_total_price'] ?? $quote['total_price'] ?? 0); ?></td>
        <td><span class="badge <?php echo est_status_class($quote['status'] ?? ''); ?>"><?php echo est_h($quote['status'] ?? '-'); ?></span></td>
        <td><a class="btn sm primary" href="<?php echo est_admin_base_url('quote-view.php?quote_id=' . urlencode($quote['quote_id'])); ?>">견적 보기</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="5" class="empty-cell">견적 이력이 없습니다.</td></tr>
    <?php endif; ?>
    </tbody></table></div>
  </div>
  <div class="card">
    <div class="section-head compact"><div><h2>예약 이력</h2><p>고객의 상담 진행 상태를 함께 봅니다.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>예약번호</th><th>희망일시</th><th>상태</th><th>담당자</th><th>액션</th></tr></thead><tbody>
    <?php if (!empty($reservations)): foreach ($reservations as $reservation): ?>
      <tr>
        <td class="mono"><?php echo est_h($reservation['reservation_id']); ?></td>
        <td><?php echo est_h(trim(($reservation['preferred_date'] ?? '') . ' ' . ($reservation['preferred_time'] ?? ''))); ?></td>
        <td><span class="badge <?php echo est_status_class($reservation['status'] ?? ''); ?>"><?php echo est_h($reservation['status'] ?? '-'); ?></span></td>
        <td><?php echo est_h($reservation['handled_by'] ?? '-'); ?></td>
        <td><a class="btn sm" href="<?php echo est_admin_base_url('reservation-view.php?reservation_id=' . urlencode($reservation['reservation_id'])); ?>">예약 보기</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="5" class="empty-cell">예약 이력이 없습니다.</td></tr>
    <?php endif; ?>
    </tbody></table></div>
  </div>
</div>
<?php est_render_footer(); ?>
