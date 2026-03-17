<?php
/**
 * 역할:
 * 관리자 시스템 공통 설정.
 * 실제 값은 ../app-config.php 하나만 수정하면 됩니다.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$estimateAppConfig = require dirname(__DIR__) . '/app-config.php';

define('EST_ADMIN_APP_SCRIPT_URL', $estimateAppConfig['apps_script_url']);
define('EST_ADMIN_APP_SCRIPT_KEY', $estimateAppConfig['admin_key']);
define('EST_ADMIN_SITE_BASE', parse_url((string)($estimateAppConfig['site_base_url'] ?? '/estimate/'), PHP_URL_PATH) ?: '/estimate/');
define('EST_ADMIN_LOGIN_PASSWORD', $estimateAppConfig['admin_login_password'] ?? $estimateAppConfig['admin_key']);
define('EST_ADMIN_TITLE', $estimateAppConfig['site_name'] ?? '외주 견적 자동화 시스템');
