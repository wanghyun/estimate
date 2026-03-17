<?php
require_once __DIR__ . '/functions.php';
est_require_login();
$quoteId = trim($_GET['quote_id'] ?? '');
if (!$quoteId) {
    est_flash('error', '견적번호가 없습니다.');
    header('Location: ' . est_admin_base_url('quotes.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['form_action'] ?? 'save');
    if ($action === 'resend_pdf') {
        $resp = est_api_post([
            'action_type' => 'admin_resend_quote_pdf',
            'quote_id' => $quoteId,
            'actor' => '관리자'
        ]);
    } else {
        $resp = est_api_post([
            'action_type' => 'admin_update_quote',
            'quote_id' => $quoteId,
            'status' => $_POST['status'] ?? '',
            'admin_memo' => $_POST['admin_memo'] ?? '',
            'assigned_to' => $_POST['assigned_to'] ?? '',
            'final_adjustment_price' => $_POST['final_adjustment_price'] ?? '',
            'actor' => '관리자'
        ]);
    }
    est_flash(!empty($resp['success']) ? 'success' : 'error', $resp['message'] ?? '처리 완료');
    header('Location: ' . est_admin_base_url('quote-view.php?quote_id=' . urlencode($quoteId)));
    exit;
}

$data = est_api_get(['mode' => 'admin_quote_detail', 'quote_id' => $quoteId]);
$row = $data['quote'] ?? null;
$inquiry = $data['inquiry'] ?? [];
$reservations = $data['reservations'] ?? [];
$activities = $data['activities'] ?? [];
if (!$row) {
    est_flash('error', $data['message'] ?? '데이터가 없습니다.');
    header('Location: ' . est_admin_base_url('quotes.php'));
    exit;
}
est_render_header('견적 상세', 'quotes');
?>
<div class="hero-card">
  <div>
    <div class="eyebrow">견적 허브</div>
    <h2><?php echo est_h($row['company_name'] ?: '업체명 미확인'); ?></h2>
    <p class="hero-meta"><?php echo est_h($row['quote_id']); ?> · 생성일 <?php echo est_h($row['created_at']); ?></p>
  </div>
  <div class="hero-side">
    <div class="kpi-mini">
      <span>현재 상태</span>
      <strong class="badge <?php echo est_status_class($row['status'] ?? ''); ?>"><?php echo est_h($row['status'] ?? '-'); ?></strong>
    </div>
    <div class="kpi-mini">
      <span>최종 금액</span>
      <strong class="amount"><?php echo est_money($row['display_total_price'] ?? $row['total_price'] ?? 0); ?></strong>
    </div>
  </div>
</div>

<div class="grid-2 mt-24">
  <div class="card">
    <div class="section-head compact"><div><h2>운영 제어</h2><p>상태, 담당자, 조정금액, 메모를 저장합니다.</p></div></div>
    <form method="post" class="stack-form">
      <input type="hidden" name="form_action" value="save">
      <div class="form-grid">
        <div>
          <label class="detail-label">상태</label>
          <select name="status"><?php foreach (est_quote_statuses() as $opt): ?><option value="<?php echo est_h($opt); ?>" <?php echo ($row['status'] ?? '') === $opt ? 'selected' : ''; ?>><?php echo est_h($opt); ?></option><?php endforeach; ?></select>
        </div>
        <div>
          <label class="detail-label">담당자</label>
          <input type="text" name="assigned_to" value="<?php echo est_h($row['assigned_to'] ?? ''); ?>" placeholder="예: 왕현 / 김팀장">
        </div>
        <div>
          <label class="detail-label">최종 조정금액</label><div class="field-help">초기 견적 대비 증감 금액입니다. 음수 입력도 가능합니다. 저장 후 PDF 재발송 시 조정 금액이 반영된 새 PDF가 생성됩니다.</div>
          <input type="text" name="final_adjustment_price" value="<?php echo est_h($row['final_adjustment_price'] ?? '0'); ?>" placeholder="예: 100000">
        </div>
        <div>
          <label class="detail-label">PDF</label>
          <div class="inline-actions">
            <?php if (!empty($row['pdf_url'])): ?><a class="btn" target="_blank" href="<?php echo est_h($row['pdf_url']); ?>">PDF 보기</a><?php endif; ?>
            <button class="btn" type="submit" name="form_action" value="resend_pdf">조정금액 반영 PDF 재발송</button>
          </div>
        </div>
      </div>
      <div>
        <label class="detail-label">관리 메모</label>
        <textarea name="admin_memo" placeholder="상담 전 확인할 사항, 할인 협의 내용, 고객 요청사항 등을 기록하세요."><?php echo est_h($row['admin_memo'] ?? ''); ?></textarea>
      </div>
      <div class="inline-actions">
        <button class="btn primary" type="submit">저장</button>
        <a class="btn" href="<?php echo est_admin_base_url('quotes.php'); ?>">목록</a>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="section-head compact"><div><h2>문의/연락 정보</h2><p>고객과 소통할 때 바로 확인할 기본 정보입니다.</p></div></div>
    <div class="detail-grid">
      <div class="detail-box"><div class="detail-label">문의번호</div><div class="detail-value mono"><?php echo est_h($row['inquiry_id'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">사이트 유형</div><div class="detail-value"><?php echo est_h($row['site_type_label'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">담당자명</div><div class="detail-value"><?php echo est_h($inquiry['manager_name'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">연락처</div><div class="detail-value"><?php echo est_h($inquiry['phone'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">이메일</div><div class="detail-value"><?php echo est_h($inquiry['email'] ?? '-'); ?></div></div>
      <div class="detail-box"><div class="detail-label">홈페이지</div><div class="detail-value"><?php echo !empty($inquiry['homepage_url']) ? '<a target="_blank" href="' . est_h($inquiry['homepage_url']) . '">열기</a>' : '-'; ?></div></div>
      <div class="detail-box detail-box-wide"><div class="detail-label">선택 기능</div><div class="detail-value"><?php echo nl2br(est_h($row['selected_features'] ?? '-')); ?></div></div>
      <div class="detail-box detail-box-wide"><div class="detail-label">추가 요청</div><div class="detail-value"><?php echo nl2br(est_h($row['site_specific_detail'] ?? '-')); ?></div></div>
    </div>
  </div>
</div>

<div class="grid-2 mt-24">
  <div class="card">
    <div class="section-head compact"><div><h2>금액 구성</h2><p>기본 금액과 최종 조정금액을 함께 확인합니다.</p></div></div>
    <div class="detail-grid">
      <?php foreach (['base_price'=>'기본 제작비','feature_price'=>'기능 추가','page_price'=>'페이지 추가','design_price'=>'디자인 난이도','maintenance_price'=>'유지보수','adjustment_price'=>'기본 조정','final_adjustment_price'=>'최종 조정','display_total_price'=>'최종 합계'] as $key => $label): ?>
      <div class="detail-box"><div class="detail-label"><?php echo est_h($label); ?></div><div class="detail-value amount"><?php echo est_money($row[$key] ?? 0); ?></div></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <div class="section-head compact"><div><h2>연결된 예약</h2><p>이 견적에 연결된 상담 예약입니다.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>예약번호</th><th>희망일시</th><th>상담방식</th><th>상태</th></tr></thead><tbody>
    <?php if (!empty($reservations)): foreach ($reservations as $reservation): ?>
      <tr>
        <td class="mono"><a href="<?php echo est_admin_base_url('reservation-view.php?reservation_id=' . urlencode($reservation['reservation_id'])); ?>"><?php echo est_h($reservation['reservation_id']); ?></a></td>
        <td><?php echo est_h(trim(($reservation['preferred_date'] ?? '') . ' ' . ($reservation['preferred_time'] ?? ''))); ?></td>
        <td><?php echo est_h($reservation['consult_type'] ?? '-'); ?></td>
        <td><span class="badge <?php echo est_status_class($reservation['status'] ?? ''); ?>"><?php echo est_h($reservation['status'] ?? '-'); ?></span></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="4" class="empty-cell">연결된 예약이 없습니다.</td></tr>
    <?php endif; ?>
    </tbody></table></div>
  </div>
</div>

<div class="card mt-24">
  <div class="section-head compact"><div><h2>작업 이력</h2><p>상태 변경, 메모 저장, PDF 재발송 기록입니다.</p></div></div>
  <div class="activity-list">
    <?php if (!empty($activities)): foreach ($activities as $activity): ?>
      <div class="activity-item">
        <div class="activity-title"><?php echo est_h($activity['action_label'] ?? '-'); ?></div>
        <div class="activity-meta"><?php echo est_h(($activity['actor'] ?? '관리자') . ' · ' . ($activity['created_at'] ?? '-')); ?></div>
        <?php if (!empty($activity['note'])): ?><div class="activity-note"><?php echo nl2br(est_h($activity['note'])); ?></div><?php endif; ?>
      </div>
    <?php endforeach; else: ?>
      <div class="empty-state small">아직 저장된 작업 이력이 없습니다.</div>
    <?php endif; ?>
  </div>
</div>
<?php est_render_footer(); ?>
