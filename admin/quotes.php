<?php
require_once __DIR__ . '/functions.php';
est_require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resp = est_api_post([
        'action_type' => 'admin_update_quote',
        'quote_id' => $_POST['quote_id'] ?? '',
        'status' => $_POST['status'] ?? '',
        'admin_memo' => $_POST['admin_memo'] ?? '',
        'assigned_to' => $_POST['assigned_to'] ?? '',
        'final_adjustment_price' => $_POST['final_adjustment_price'] ?? '',
        'actor' => '관리자'
    ]);
    est_flash(!empty($resp['success']) ? 'success' : 'error', $resp['message'] ?? '처리 완료');
    header('Location: ' . est_admin_base_url('quotes.php')); exit;
}
$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$data = est_api_get(['mode' => 'admin_quotes', 'q' => $q, 'status' => $status]);
$rows = $data['quotes'] ?? [];
est_render_header('견적 관리', 'quotes');
?>
<div class="card">
  <div class="section-head compact">
    <div>
      <h2>견적 파이프라인</h2>
      <p>상태, 담당자, 최종 조정금액을 목록에서 바로 관리할 수 있습니다.</p>
    </div>
  </div>
  <form class="filter-bar" method="get">
    <input type="text" name="q" value="<?php echo est_h($q); ?>" placeholder="업체명, 견적번호 검색">
    <select name="status">
      <option value="">전체 상태</option>
      <?php foreach (est_quote_statuses() as $opt): ?>
      <option value="<?php echo est_h($opt); ?>" <?php echo $status === $opt ? 'selected' : ''; ?>><?php echo est_h($opt); ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn primary" type="submit">검색</button>
  </form>
  <div class="table-wrap"><table><thead><tr><th>견적번호</th><th>업체명</th><th>사이트유형</th><th>생성일</th><th>금액</th><th>상태</th><th>담당자</th><th>액션</th></tr></thead><tbody>
  <?php if (!empty($rows)): foreach ($rows as $row): ?>
    <tr>
      <td class="mono"><?php echo est_h($row['quote_id']); ?></td>
      <td>
        <div class="cell-title"><?php echo est_h($row['company_name']); ?></div>
        <div class="cell-sub"><?php echo est_h($row['inquiry_id']); ?></div>
      </td>
      <td><?php echo est_h($row['site_type_label']); ?></td>
      <td><?php echo est_h($row['created_at']); ?></td>
      <td class="amount"><?php echo est_money($row['display_total_price'] ?? $row['total_price'] ?? 0); ?></td>
      <td><span class="badge <?php echo est_status_class($row['status']); ?>"><?php echo est_h($row['status']); ?></span></td>
      <td><?php echo est_h($row['assigned_to'] ?: '-'); ?></td>
      <td>
        <div class="inline-actions">
          <?php if (!empty($row['pdf_url'])): ?><a class="btn sm" href="<?php echo est_h($row['pdf_url']); ?>" target="_blank">PDF</a><?php endif; ?>
          <a class="btn sm primary" href="<?php echo est_admin_base_url('quote-view.php?quote_id=' . urlencode($row['quote_id'])); ?>">상세</a>
        </div>
      </td>
    </tr>
  <?php endforeach; else: ?>
    <tr><td colspan="8" class="empty-cell">조건에 맞는 견적이 없습니다.</td></tr>
  <?php endif; ?>
  </tbody></table></div>
</div>
<?php est_render_footer(); ?>
