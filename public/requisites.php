<?php
declare(strict_types=1);
// Retired public links must remain closed even for older desktop clients.
http_response_code(410);
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, noarchive');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header('Content-Type: text/plain; charset=utf-8');
echo 'Страница недоступна.';
