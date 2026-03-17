
<?php
if (!defined('ESTIMATE_APP_BOOTSTRAPPED')) {
    define('ESTIMATE_APP_BOOTSTRAPPED', true);
    $estimateAppConfig = require __DIR__ . '/app-config.php';
    if (!defined('ESTIMATE_SITE_NAME')) define('ESTIMATE_SITE_NAME', (string)($estimateAppConfig['site_name'] ?? '외주 견적 자동화 시스템'));
    if (!defined('ESTIMATE_SITE_BASE_URL')) define('ESTIMATE_SITE_BASE_URL', rtrim((string)($estimateAppConfig['site_base_url'] ?? '/estimate/'), '/') . '/');
    if (!defined('ESTIMATE_APP_SCRIPT_URL')) define('ESTIMATE_APP_SCRIPT_URL', (string)($estimateAppConfig['apps_script_url'] ?? ''));
    if (!defined('ESTIMATE_ASSET_VERSION')) define('ESTIMATE_ASSET_VERSION', (string)($estimateAppConfig['asset_version'] ?? date('Ymd-His')));
    if (!defined('ESTIMATE_API_PROXY_URL')) define('ESTIMATE_API_PROXY_URL', ESTIMATE_SITE_BASE_URL . 'api.php');
}
function est_asset_version() {
    return rawurlencode((string)ESTIMATE_ASSET_VERSION);
}
