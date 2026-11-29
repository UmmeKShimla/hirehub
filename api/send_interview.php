<?php
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false, 'error' => 'Use POST']);

$claims = require_user(); // JWT must be valid

$d = body_json();
$to = trim($d['to_email'] ?? '');
$toName = trim($d['to_name'] ?? '');
$job = trim($d['job_title'] ?? '');
$company = trim($d['company_name'] ?? '');
if (!filter_var($to, FILTER_VALIDATE_EMAIL) || $job === '' || mb_strlen($job) > 150 || mb_strlen($company) > 150) {
  out(422, ['ok' => false, 'error' => 'Invalid data.']);
}

// at most 20 emails per user per hour
$f = __DIR__ . '/rate.json';
$rate = is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
$uid = $claims['sub'];
$rate[$uid] = array_values(array_filter($rate[$uid] ?? [], fn($t) => $t > time() - 3600));
if (count($rate[$uid]) >= 20) out(429, ['ok' => false, 'error' => 'Too many emails. Try again later.']);
$rate[$uid][] = time();
file_put_contents($f, json_encode($rate));

try {
  $m = new_mailer();
  $m->addAddress($to, $toName);
  if (!empty($claims['email'])) $m->addReplyTo($claims['email']);
  $m->isHTML(true);
  $m->Subject = "Interview invitation for $job at $company";
  $n = htmlspecialchars($toName ?: 'candidate', ENT_QUOTES, 'UTF-8');
  $j = htmlspecialchars($job, ENT_QUOTES, 'UTF-8');
  $c = htmlspecialchars($company ?: 'our company', ENT_QUOTES, 'UTF-8');
  $m->Body = "<p>Dear $n,</p><p>Thank you for applying for the <strong>$j</strong> position at $c.</p><p>We reviewed your CV and would like to invite you for an interview. Please reply to this email to confirm a suitable date and time.</p><p>Best regards,<br>$c</p>";
  $m->AltBody = "Dear " . ($toName ?: 'candidate') . ",\n\nThank you for applying for the $job position at " . ($company ?: 'our company') . ".\nWe would like to invite you for an interview. Please reply to confirm a suitable date and time.\n\nBest regards,\n" . ($company ?: 'our company');
  $m->send();
  out(200, ['ok' => true]);
} catch (\Throwable $ex) {
  error_log($ex->getMessage());
  out(500, ['ok' => false, 'error' => 'Could not send the email.']);
}