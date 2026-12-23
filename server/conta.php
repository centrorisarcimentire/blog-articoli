<?php
// Conta in forma anonima visite e clic su telefono, WhatsApp ed email, con la fonte di provenienza.
declare(strict_types=1);
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
date_default_timezone_set('Europe/Rome');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
$s = fn(string $n): string => is_string($_POST[$n] ?? null) ? substr($_POST[$n], 0, 120) : '';
$robot = preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot');
if (($_SERVER['HTTP_ORIGIN'] ?? '') === 'https://centrorisarcimenti.com' && !$robot && in_array($s('a'), ['visita', 'telefono', 'whatsapp', 'email'], true)
    && is_file($lib = __DIR__ . '/../blog-import/contatti-lib.php')) {
    require $lib;
    cr_stat_registra($s('a'), $s('f'), $s('p'));
}
http_response_code(204);
