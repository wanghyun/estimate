<?php
require_once __DIR__ . '/config.php';

function est_admin_base_url($path = '') {
    return rtrim(EST_ADMIN_SITE_BASE, '/') . '/admin/' . ltrim($path, '/');
}

function est_admin_public_url($path = '') {
    return rtrim(EST_ADMIN_SITE_BASE, '/') . '/' . ltrim($path, '/');
}

function est_require_login() {
    if (empty($_SESSION['est_admin_logged_in'])) {
        header('Location: ' . est_admin_base_url('login.php'));
        exit;
    }
}

function est_login($password) {
    if (hash_equals((string)EST_ADMIN_LOGIN_PASSWORD, trim((string)$password))) {
        $_SESSION['est_admin_logged_in'] = true;
        $_SESSION['est_admin_login_at'] = date('Y-m-d H:i:s');
        return true;
    }
    return false;
}

function est_logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function est_remote_json_request($method, $url, array $payload = []) {
    $method = strtoupper((string)$method);
    $payloadString = http_build_query($payload);

    if (function_exists('curl_init')) {
        $ch = curl_init();

        $headers = ['Accept: application/json'];
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'EstimateAdmin/2.0'
        ];

        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded; charset=UTF-8';
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $payloadString;
        } else {
            if (!empty($payload)) {
                $url .= (strpos($url, '?') !== false ? '&' : '?') . $payloadString;
            }
            $options[CURLOPT_URL] = $url;
            $options[CURLOPT_HTTPGET] = true;
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            curl_close($ch);
            return ['success' => false, 'message' => 'API 호출 실패(cURL): ' . $error];
        }

        curl_close($ch);
    } else {
        $headers = "Accept: application/json\r\n";
        $contextOptions = [
            'http' => [
                'method' => $method,
                'timeout' => 60,
                'ignore_errors' => true,
                'header' => $headers
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true
            ]
        ];

        if ($method === 'POST') {
            $contextOptions['http']['header'] .= "Content-Type: application/x-www-form-urlencoded; charset=UTF-8\r\n";
            $contextOptions['http']['content'] = $payloadString;
        } else {
            if (!empty($payload)) {
                $url .= (strpos($url, '?') !== false ? '&' : '?') . $payloadString;
            }
        }

        $context = stream_context_create($contextOptions);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            return ['success' => false, 'message' => 'API 호출 실패(stream)'];
        }

        $status = 200;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $headerLine) {
                if (preg_match('#HTTP/\S+\s+(\d{3})#', $headerLine, $matches)) {
                    $status = (int)$matches[1];
                    break;
                }
            }
        }
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return [
            'success' => false,
            'message' => 'API 응답 해석 실패',
            'status' => $status,
            'raw' => $response
        ];
    }

    return $decoded;
}

function est_api_get(array $params = []) {
    $params['admin_key'] = EST_ADMIN_APP_SCRIPT_KEY;
    $params['response_type'] = 'json';
    return est_remote_json_request('GET', EST_ADMIN_APP_SCRIPT_URL, $params);
}

function est_api_post(array $data = []) {
    $data['admin_key'] = EST_ADMIN_APP_SCRIPT_KEY;
    $data['response_type'] = 'json';
    return est_remote_json_request('POST', EST_ADMIN_APP_SCRIPT_URL, $data);
}

function est_flash($type, $message) {
    $_SESSION['est_flash'] = ['type' => $type, 'message' => $message];
}

function est_get_flash() {
    if (empty($_SESSION['est_flash'])) {
        return null;
    }
    $flash = $_SESSION['est_flash'];
    unset($_SESSION['est_flash']);
    return $flash;
}

function est_h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function est_money($value) {
    return number_format((float)$value) . '원';
}

function est_date($value) {
    if (!$value) return '-';
    return est_h($value);
}

function est_quote_statuses() {
    return ['접수', '검토중', '상담중', '견적확정', '예약완료', '완료', '보류', '취소'];
}

function est_reservation_statuses() {
    return ['접수', '확인중', '예약확정', '완료', '보류', '취소', '노쇼'];
}

function est_status_class($status) {
    $status = trim((string)$status);
    $map = [
        '접수' => 'is-blue',
        '검토중' => 'is-indigo',
        '상담중' => 'is-amber',
        '확인중' => 'is-indigo',
        '견적확정' => 'is-green',
        '예약완료' => 'is-green',
        '예약확정' => 'is-green',
        '완료' => 'is-green',
        '보류' => 'is-gray',
        '노쇼' => 'is-red',
        '취소' => 'is-red'
    ];
    return $map[$status] ?? 'is-gray';
}

function est_render_header($title, $activeMenu = '') {
    $flash = est_get_flash();
    ?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo est_h($title); ?> | <?php echo est_h(EST_ADMIN_TITLE); ?></title>
<link rel="stylesheet" href="<?php echo est_admin_base_url('assets/admin.css?v=' . urlencode(date('YmdHi'))); ?>">
</head>
<body>
<div class="admin-layout">
    <aside class="sidebar">
        <div class="brand">외주 견적 관리자</div>
        <div class="brand-sub"><?php echo est_h(parse_url(EST_ADMIN_SITE_BASE, PHP_URL_HOST) ?: 'academ.co.kr'); ?> estimate admin</div>
        <nav class="nav">
            <a href="<?php echo est_admin_base_url('index.php'); ?>" class="<?php echo $activeMenu === 'dashboard' ? 'active' : ''; ?>">대시보드</a>
            <a href="<?php echo est_admin_base_url('quotes.php'); ?>" class="<?php echo $activeMenu === 'quotes' ? 'active' : ''; ?>">견적 관리</a>
            <a href="<?php echo est_admin_base_url('reservations.php'); ?>" class="<?php echo $activeMenu === 'reservations' ? 'active' : ''; ?>">예약 관리</a>
            <a href="<?php echo est_admin_base_url('customers.php'); ?>" class="<?php echo $activeMenu === 'customers' ? 'active' : ''; ?>">고객 DB</a>
            <a href="<?php echo est_admin_base_url('logout.php'); ?>">로그아웃</a>
        </nav>
    </aside>
    <main class="main">
        <div class="topbar">
            <div>
                <h1><?php echo est_h($title); ?></h1>
                <p>견적 · 예약 · 고객 정보를 한 곳에서 관리합니다.</p>
            </div>
            <div class="top-actions">
                <a class="btn" href="<?php echo est_admin_public_url('index.html'); ?>" target="_blank">고객 페이지</a>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="flash <?php echo est_h($flash['type']); ?>"><?php echo est_h($flash['message']); ?></div>
        <?php endif; ?>
<?php
}

function est_render_footer() {
    ?>
    </main>
</div>
</body>
</html>
<?php
}
