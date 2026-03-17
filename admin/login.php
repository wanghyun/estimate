<?php
require_once __DIR__ . '/functions.php';
if (!empty($_SESSION['est_admin_logged_in'])) {
    header('Location: ' . est_admin_base_url('index.php'));
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (est_login($password)) {
        est_flash('success', '로그인되었습니다.');
        header('Location: ' . est_admin_base_url('index.php'));
        exit;
    }
    $error = '관리자 비밀번호가 올바르지 않습니다.';
}
?>
<!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>관리자 로그인</title><link rel="stylesheet" href="<?php echo est_admin_base_url('assets/admin.css'); ?>"></head><body>
<div class="login-wrap"><div class="login-card"><h1>외주 견적 관리자</h1><p>Apps Script 관리자 키로 로그인합니다.</p><?php if ($error): ?><div class="flash error" style="margin-top:16px"><?php echo est_h($error); ?></div><?php endif; ?><form method="post"><input type="password" name="password" placeholder="관리자 비밀번호" required><button class="btn primary" type="submit">로그인</button></form></div></div>
</body></html>
