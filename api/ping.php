<?php
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') out(405, ['ok' => false, 'error' => 'Use GET']);
out(200, ['ok' => true, 'method' => 'GET', 'time' => date('c'), 'php' => PHP_VERSION]);