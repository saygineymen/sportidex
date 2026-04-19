<?php
// api-proxy.php — put in public_html (sportidex.com root)
// Proxies API calls server-side to bypass any CORS issues.

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache');

$endpoint = isset($_GET['ep']) ? trim($_GET['ep'], '/') : '';

// Whitelist of allowed proxy endpoints
$allowed_patterns = [
    '/^public\/stats\/counts$/',
    '/^stats\/bulk-sport-counts$/',
    '/^public\/advertisements$/',
    '/^auth\/.*$/',
    '/^users\/.*$/',
    '/^messages\/.*$/',
    '/^conversations\/.*$/',
    '/^notifications\/.*$/',
    '/^posts\/.*$/',
    '/^search\/.*$/',
    '/^stats\/.*$/',
    '/^uploads\/.*$/'
];

$is_allowed = false;
foreach ($allowed_patterns as $pattern) {
    if (preg_match($pattern, $endpoint)) {
        $is_allowed = true;
        break;
    }
}

if (!$is_allowed) {
    http_response_code(403);
    echo json_encode(['error' => 'Endpoint not allowed', 'endpoint' => $endpoint]);
    exit;
}

// Try to resolve backend path - Defaulting to api subdomain but allowing fallback
$apiUrl = 'https://api.sportidex.com/' . $endpoint;

$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false, // Bypass SSL issues for internal proxying
    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4, // Force IPv4 (faster on many hosts)
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_USERAGENT => 'SportideX-Proxy/1.0'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    http_response_code(502);
    echo json_encode([
        'error' => 'Proxy fetch failed', 
        'details' => $error, 
        'url' => $apiUrl,
        'hint' => 'Check if api.sportidex.com is accessible from the server.'
    ]);
    exit;
}

http_response_code($httpCode);
echo $response;
