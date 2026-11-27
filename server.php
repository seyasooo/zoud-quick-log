<?php
declare(strict_types=1);
// Deploy to Hostinger only. This file contains no credentials.
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Content-Type: application/json; charset=utf-8');
function reply(int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}
$configPath = dirname(__DIR__) . '/quicklog-private.php';
if (!is_file($configPath)) reply(503, ['error'=>'Server configuration missing']);
$config = require $configPath;
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && $origin !== $config['allowed_origin']) reply(403, ['error'=>'Origin not permitted']);
if ($origin !== '') {
    header('Access-Control-Allow-Origin: ' . $config['allowed_origin']);
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: Content-Type, X-QuickLog-Session');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
}
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'OPTIONS') { http_response_code(204); exit; }
$route = trim($_SERVER['PATH_INFO'] ?? '', '/');
$privateDir = dirname(__DIR__) . '/quicklog-data';
if (!is_dir($privateDir) && !mkdir($privateDir, 0700)) reply(503, ['error'=>'Private storage unavailable']);
$accountPath = $privateDir . '/administrator.json';
$account = is_file($accountPath) ? json_decode(file_get_contents($accountPath), true) : null;
if ($route === 'health' && $method === 'GET') {
    reply(200, ['service'=>'Zoud Quick Log independent connection', 'administratorConfigured'=>is_array($account), 'dataEnabled'=>($config['enabled'] ?? false) === true]);
}
function requestBody(): array {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) reply(413, ['error'=>'Request too large']);
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) reply(415, ['error'=>'JSON required']);
    $raw = file_get_contents('php://input', false, null, 0, 1048577);
    if (strlen($raw) > 1048576) reply(413, ['error'=>'Request too large']);
    $body = json_decode($raw, true);
    if (!is_array($body)) reply(400, ['error'=>'Invalid JSON']);
    return $body;
}
function rateLimit(string $file, int $limit, int $window): void {
    $fh = fopen($file, 'c+');
    if (!$fh || !flock($fh, LOCK_EX)) reply(503, ['error'=>'Rate limiter unavailable']);
    $state = json_decode(stream_get_contents($fh), true) ?: ['start'=>time(), 'count'=>0];
    if (time() - $state['start'] >= $window) $state = ['start'=>time(), 'count'=>0];
    $state['count']++;
    ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($state)); fflush($fh);
    flock($fh, LOCK_UN); fclose($fh); chmod($file, 0600);
    if ($state['count'] > $limit) { header('Retry-After: ' . $window); reply(429, ['error'=>'Please wait before trying again']); }
}
if ($route === 'login' && $method === 'POST') {
    rateLimit($privateDir . '/login-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json', 10, 900);
    $body = requestBody();
    $password = $body['password'] ?? '';
    $email = $body['email'] ?? '';
    if (!is_string($password) || !is_string($email) || strlen($password)>256) reply(400, ['error'=>'Invalid sign-in']);
    if (!$account || !hash_equals($account['email'], strtolower(trim($email))) || !password_verify($password, $account['passwordHash'])) {
        reply(401, ['error'=>'Email or password is incorrect']);
    }
    $session = bin2hex(random_bytes(32));
    $expires = time()+28800;
    $sessionFile = $privateDir.'/session-'.hash('sha256', $session).'.json';
    file_put_contents($sessionFile, json_encode(['role'=>'administrator','expires'=>$expires]), LOCK_EX);
    chmod($sessionFile, 0600);
    reply(200, ['session'=>$session, 'expires'=>$expires, 'role'=>'administrator']);
}
$session = $_SERVER['HTTP_X_QUICKLOG_SESSION'] ?? '';
if (!preg_match('/^[a-f0-9]{64}$/D', $session)) reply(401, ['error'=>'Sign-in required']);
$sessionFile = $privateDir.'/session-'.hash('sha256', $session).'.json';
$auth = is_file($sessionFile) ? json_decode(file_get_contents($sessionFile), true) : null;
if (!$auth || $auth['expires'] < time() || $auth['role'] !== 'administrator') reply(401, ['error'=>'Session expired']);
if ($route === 'logout' && $method === 'POST') {
    unlink($sessionFile);
    reply(200, ['ok'=>true]);
}
if ($route === 'me' && $method === 'GET') reply(200, ['role'=>'administrator','expires'=>$auth['expires']]);
// Deliberately disabled until the frontend and permission model have been validated.
if (($config['enabled'] ?? false) !== true) reply(503, ['error'=>'Database access is not enabled yet']);
$parts = explode('/', $route);
$table = $parts[0];
$tables = ['staffDirectory','settings','Children','SessionLogDays','sessionCoverage','escalations','meetings','observations','spotchecks','staffComplaints','wishes','recognitions','leaveRequests','delayedReports','familyFeedbackSends','trainingLog','conductIncidents','departmentClinicalQuality','FamilyFeedbackResponses'];
if (!in_array($table, $tables, true) || count($parts)>2 || (isset($parts[1]) && !preg_match('/^rec[A-Za-z0-9]{14}$/D', $parts[1]))) reply(404, ['error'=>'Unknown resource']);
if (!in_array($method, ['GET','POST','PATCH','DELETE'], true)) reply(405, ['error'=>'Method not permitted']);
rateLimit($privateDir.'/api-'.hash('sha256', $session).'.json', 100, 60);
$query = $_SERVER['QUERY_STRING'] ?? '';
if (strlen($query)>16000) reply(400, ['error'=>'Query too long']);
$url = 'https://api.airtable.com/v0/' . rawurlencode($config['base_id']) . '/' . rawurlencode($table);
if (isset($parts[1])) $url .= '/' . $parts[1];
if ($query !== '') $url .= '?' . $query;
$ch = curl_init($url);
// Airtable limits each base to five requests per second across all callers.
$pace = fopen($privateDir.'/airtable-pace', 'c+');
if (!$pace || !flock($pace, LOCK_EX)) reply(503, ['error'=>'Database pacing unavailable']);
$last = (float)stream_get_contents($pace);
$delay = max(0, 0.27 - (microtime(true) - $last));
if ($delay > 0) usleep((int)($delay * 1000000));
ftruncate($pace,0); rewind($pace); fwrite($pace,(string)microtime(true)); fflush($pace);
flock($pace,LOCK_UN); fclose($pace);
$opts = [CURLOPT_RETURNTRANSFER=>true, CURLOPT_CUSTOMREQUEST=>$method, CURLOPT_CONNECTTIMEOUT=>10, CURLOPT_TIMEOUT=>30, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$config['airtable_token'],'Content-Type: application/json']];
if (in_array($method,['POST','PATCH'],true)) $opts[CURLOPT_POSTFIELDS]=json_encode(requestBody());
curl_setopt_array($ch, $opts);
$response = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
if ($response === false || $status === 0) reply(502, ['error'=>'Database connection unavailable']);
$result = json_decode($response, true);
if (!is_array($result)) reply(502, ['error'=>'Invalid database response']);
reply($status, $result);
