<?php
require_once __DIR__ . '/functions.php';
est_logout();
header('Location: ' . est_admin_base_url('login.php'));
exit;
