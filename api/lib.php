<?php
use PHPMailer\PHPMailer\PHPMailer;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function cfg() { static $c = null; if ($c === null) { $c = require __DIR__ . '/config.php'; } return $c; }
function out($code, $data) { http_response_code($code); echo json_encode($data); exit; }
function body_json() { $d = json_decode(file_get_contents('php://input'), true); return is_array($d) ? $d : []; }
function b64url_decode($s) { return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)); }

// JWT: verify a Firebase ID token (header.payload.signature, signed with RS256)
function verify_firebase_jwt($jwt) {
  $parts = explode('.', $jwt);
  if (count($parts) !== 3) return null;
  list($h64, $p64, $s64) = $parts;
  $header = json_decode(b64url_decode($h64), true);
  $claims = json_decode(b64url_decode($p64), true);
  $sig = b64url_decode($s64);
  if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) return null;

  // Google's public certificates, cached for one hour
  $cache = __DIR__ . '/certs_cache.json';
  $certs = (is_file($cache) && time() - filemtime($cache) < 3600) ? json_decode(file_get_contents($cache), true) : null;
  if (!is_array($certs)) {
    $url = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true], 'http' => ['timeout' => 10]]);
    $raw = @file_get_contents($url, false, $ctx);
    $certs = $raw ? json_decode($raw, true) : null;
    if (!is_array($certs)) return null;
    file_put_contents($cache, json_encode($certs));
  }
  if (empty($certs[$header['kid']])) return null;
  $pub = openssl_pkey_get_public($certs[$header['kid']]);
  if (!$pub || openssl_verify("$h64.$p64", $sig, $pub, OPENSSL_ALGO_SHA256) !== 1) return null;

  $pid = cfg()['firebase_project_id'];
  $now = time();
  if (($claims['aud'] ?? '') !== $pid) return null;
  if (($claims['iss'] ?? '') !== "https://securetoken.google.com/$pid") return null;
  if (($claims['exp'] ?? 0) < $now) return null;
  if (($claims['iat'] ?? $now) > $now + 300) return null;
  if (empty($claims['sub'])) return null;
  return $claims;
}

// Reads "Authorization: Bearer <jwt>" and returns the verified claims, or stops with 401
function require_user() {
  $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
  if ($auth === '' && function_exists('apache_request_headers')) {
    foreach (apache_request_headers() as $k => $v) { if (strtolower($k) === 'authorization') $auth = $v; }
  }
  if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) out(401, ['ok' => false, 'error' => 'Missing token']);
  $claims = verify_firebase_jwt(trim($m[1]));
  if (!$claims) out(401, ['ok' => false, 'error' => 'Invalid or expired token']);
  return $claims;
}

// SMTP mailer. Never turn off certificate checks: that would allow a man-in-the-middle attack.
function new_mailer() {
  require_once __DIR__ . '/phpmailer/Exception.php';
  require_once __DIR__ . '/phpmailer/PHPMailer.php';
  require_once __DIR__ . '/phpmailer/SMTP.php';
  $c = cfg();
  $m = new PHPMailer(true);
  $m->isSMTP();
  $m->Host = $c['smtp_host'];
  $m->Port = $c['smtp_port'];
  $m->SMTPAuth = true;
  $m->Username = $c['smtp_user'];
  $m->Password = $c['smtp_pass'];
  $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $m->CharSet = 'UTF-8';
  $m->Encoding = 'base64';
  $m->setFrom($c['smtp_user'], $c['from_name']);
  return $m;
}