<?php
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false, 'error' => 'Use POST']);

if (!empty($_POST['website'])) out(200, ['ok' => true, 'message' => 'Message sent. Thank you!']); // honeypot: bots fill this

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');
if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) > 100 || mb_strlen($message) > 3000) {
  out(422, ['ok' => false, 'error' => 'Please fill in your name, a valid email and a message.']);
}

// DNS: the sender's email domain must have a mail server (MX record) or at least an address (A record)
$domain = substr(strrchr($email, '@'), 1);
if (!checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
  out(422, ['ok' => false, 'error' => 'This email domain does not exist (DNS check failed).']);
}

try {
  $m = new_mailer();
  $m->addAddress(cfg()['site_owner_email']);
  $m->addReplyTo($email, $name);
  $m->isHTML(true); // MIME: multipart/alternative with an HTML part and a plain-text part
  $m->Subject = 'HireHub contact message from ' . $name;
  $n = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
  $e = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
  $t = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
  $m->Body = "<p><strong>From:</strong> $n ($e)</p><p>$t</p>";
  $m->AltBody = "From: $name ($email)\n\n$message";
  $m->send();
  out(200, ['ok' => true, 'message' => 'Message sent. Thank you!']);
} catch (\Throwable $ex) {
  error_log($ex->getMessage());
  out(500, ['ok' => false, 'error' => 'Could not send the message right now.']);
}