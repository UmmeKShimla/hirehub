<?php
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') out(405, ['ok' => false, 'error' => 'Use GET']);

$claims = require_user();
$c = cfg();
$email = strtolower($claims['email'] ?? '');
if (!in_array($email, array_map('strtolower', $c['admin_emails']), true)) out(403, ['ok' => false, 'error' => 'Admins only']);

function pop_cmd($fp, $cmd) { fwrite($fp, $cmd . "\r\n"); return fgets($fp, 1024); }

// POP3 over SSL (port 995) with certificate verification
$ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
$fp = @stream_socket_client('ssl://' . $c['pop_host'] . ':' . $c['pop_port'], $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
if (!$fp) out(502, ['ok' => false, 'error' => 'POP3 connection failed: ' . $errstr]);
stream_set_timeout($fp, 15);
fgets($fp, 1024); // server greeting: +OK
$u = pop_cmd($fp, 'USER recent:' . $c['smtp_user']);
$p = strpos($u, '+OK') === 0 ? pop_cmd($fp, 'PASS ' . $c['smtp_pass']) : '';
if (strpos($p, '+OK') !== 0) { fclose($fp); out(401, ['ok' => false, 'error' => 'POP3 login failed']); }

$stat = pop_cmd($fp, 'STAT'); // +OK <count> <size>
preg_match('/^\+OK\s+(\d+)/', $stat, $mm);
$count = (int)($mm[1] ?? 0);

$items = [];
for ($i = $count; $i > max(0, $count - 10); $i--) { // newest 10
  if (strpos(pop_cmd($fp, "TOP $i 0"), '+OK') !== 0) continue; // headers only
  $hdr = '';
  while (($line = fgets($fp, 4096)) !== false) {
    if (rtrim($line) === '.') break;
    $hdr .= $line;
  }
  $hdr = preg_replace("/\r?\n[ \t]+/", ' ', $hdr);
  $get = function ($name) use ($hdr) { return preg_match('/^' . $name . ':\s*(.*)$/mi', $hdr, $x) ? trim($x[1]) : ''; };
  $dec = function ($s) { return function_exists('mb_decode_mimeheader') ? mb_decode_mimeheader($s) : $s; };
  $items[] = ['from' => $dec($get('From')), 'subject' => $dec($get('Subject')), 'date' => $get('Date')];
}
pop_cmd($fp, 'QUIT');
fclose($fp);
out(200, ['ok' => true, 'count' => $count, 'messages' => $items]);