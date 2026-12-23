<?php
// Riceve i moduli del sito e manda l'email in italiano alla casella dell'agenzia (23-12-2026).
// Non salva i dati delle richieste sul server.
declare(strict_types=1);
const DEST    = 'centrorisarcimentire@gmail.com';
const MITT    = 'noreply@centrorisarcimenti.com';
const FRENO   = __DIR__ . '/../blog-import/invii-modulo.json'; // solo impronte IP e orari, fuori dal sito pubblico
const MAX_ORA = 6;    // invii all'ora per visitatore
const MAX_TOT = 60;   // invii all'ora in totale

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function rispondi(bool $ok, string $msg, int $code = 200): never {
    http_response_code($code);
    echo json_encode(['success' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}
function campo(string $n, int $max): string {
    $v = $_POST[$n] ?? '';
    if (!is_string($v)) return '';
    $v = mb_scrub($v, 'UTF-8');
    $v = preg_replace('/[^\P{C}\n\t]/u', '', str_replace(["\r\n", "\r"], "\n", $v)) ?? '';
    return trim(mb_substr($v, 0, $max));
}
function riga(string $s): string { return trim((string)preg_replace('/\s+/u', ' ', $s)); }
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') rispondi(false, 'Metodo non valido.', 405);
$orig = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($orig !== '' && $orig !== 'https://centrorisarcimenti.com') rispondi(false, 'Richiesta non valida.', 403);
if (!empty($_POST['botcheck'])) rispondi(true, 'ok'); // robot: fingo che sia andata

$tipo = campo('tipo', 20) === 'richiamami' ? 'richiamami' : 'consulenza';
$nome = riga(campo('nome', 100));
$tel  = riga(campo('telefono', 40));
$mail = riga(campo('email', 150));
$area = riga(campo('area', 60));
$msg  = campo('messaggio', 5000);
$sim  = riga(campo('simulazione', 700));
$pag  = riga(campo('pagina', 200));
$fonte = riga(campo('fonte', 20));
$come  = riga(campo('come', 20));
$lib = __DIR__ . '/../blog-import/contatti-lib.php';
if (is_file($lib)) require $lib;

if (mb_strlen($nome) < 2) rispondi(false, 'Scrivi il tuo nome.', 422);
if (strlen((string)preg_replace('/\D/', '', $tel)) < 8) rispondi(false, 'Controlla il numero di telefono.', 422);
if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) rispondi(false, "Controlla l'indirizzo email.", 422);
if (empty($_POST['privacy'])) rispondi(false, "Conferma di aver letto l'informativa privacy.", 422);
if ($tipo === 'consulenza' && $msg === '') rispondi(false, 'Raccontaci brevemente il tuo caso.', 422);
if ($tipo === 'consulenza' && empty($_POST['consenso_salute'])) rispondi(false, 'Serve il consenso al trattamento dei dati sulla salute.', 422);

// Freno contro gli invii a raffica
if ($fh = @fopen(FRENO, 'c+')) {
    flock($fh, LOCK_EX);
    $log = json_decode((string)stream_get_contents($fh), true) ?: [];
    $ora = time(); $chi = hash('sha256', 'cr' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $log = array_values(array_filter($log, fn($r) => is_array($r) && $ora - (int)($r[1] ?? 0) < 3600));
    $miei = count(array_filter($log, fn($r) => $r[0] === $chi));
    $stop = $miei >= MAX_ORA || count($log) >= MAX_TOT;
    if (!$stop) $log[] = [$chi, $ora];
    ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($log)); flock($fh, LOCK_UN); fclose($fh);
    if ($stop) rispondi(false, 'Troppi invii ravvicinati. Chiamaci al +39 346 7427990.', 429);
}

date_default_timezone_set('Europe/Rome');
$titolo = $tipo === 'richiamami' ? 'Da richiamare' : 'Nuova richiesta di consulenza';
$ogg = $tipo === 'richiamami' ? "Da richiamare: $nome" : 'Richiesta dal sito: ' . ($area !== '' ? "$area, " : '') . $nome;
$telUrl = (string)preg_replace('/[^\d+]/', '', $tel);
$righe = [['Nome', $nome], ['Telefono', $tel]];
if ($mail !== '') $righe[] = ['Email', $mail];
if ($area !== '') $righe[] = ['Tipo di caso', $area];
if ($msg !== '')  $righe[] = ['Messaggio', $msg];
if ($sim !== '')  $righe[] = ['Simulazione', $sim];
if ($pag !== '')  $righe[] = ['Pagina di partenza', $pag];
if (defined('CR_COME') && isset(CR_COME[$come])) $righe[] = ['Ci ha conosciuto tramite', CR_COME[$come]];
if (defined('CR_FONTI') && isset(CR_FONTI[$fonte]) && $fonte !== 'non_nota') $righe[] = ['Arrivato sul sito da', CR_FONTI[$fonte]];
$righe[] = ['Informativa privacy', 'Letta'];
if ($tipo === 'consulenza') $righe[] = ['Consenso dati sulla salute', 'Dato'];
$righe[] = ['Ricevuta il', date('d/m/Y') . ' alle ' . date('H:i')];

$testo = "$titolo\n\n"; $tab = '';
foreach ($righe as [$k, $v]) {
    $testo .= "$k: $v\n";
    $h = nl2br(e($v), false);
    if ($k === 'Telefono') $h = '<a href="tel:' . e($telUrl) . '" style="color:#1a3a5c;font-weight:bold">' . $h . '</a>';
    if ($k === 'Email') $h = '<a href="mailto:' . e($mail) . '" style="color:#1a3a5c">' . $h . '</a>';
    $tab .= '<tr><td style="padding:8px 16px 8px 0;color:#475569;vertical-align:top;width:150px">' . e($k) . '</td><td style="padding:8px 0;color:#0f172a">' . $h . '</td></tr>';
}
$testo .= "\nInviata dal modulo di centrorisarcimenti.com\n";
$html = '<!doctype html><html lang="it"><head><meta charset="utf-8"></head><body style="margin:0;padding:20px;font-family:Arial,sans-serif;font-size:16px;line-height:1.5">'
      . '<h1 style="margin:0 0 12px;font-size:22px;color:#1a3a5c">' . e($titolo) . '</h1><table role="presentation" cellpadding="0" cellspacing="0" style="max-width:640px;font-size:16px">' . $tab . '</table>'
      . '<p style="margin:20px 0 0;font-size:13px;color:#64748b">Inviata dal modulo di centrorisarcimenti.com</p></body></html>';

$b = 'cr' . bin2hex(random_bytes(12));
$corpo = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($testo))
       . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$b--\r\n";
$enc = fn(string $s) => mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n");
$head = ['From: ' . $enc('Sito Centro Risarcimenti') . ' <' . MITT . '>', 'MIME-Version: 1.0', "Content-Type: multipart/alternative; boundary=\"$b\""];
if ($mail !== '') $head[] = 'Reply-To: ' . $mail;
mb_internal_encoding('UTF-8');
if (@mail(DEST, $enc($ogg), $corpo, implode("\r\n", $head), '-f' . MITT)) {
    try { if (function_exists('cr_stat_registra')) cr_stat_registra($tipo, $fonte, $pag, $come); } catch (Throwable $e) {}
    rispondi(true, 'Richiesta inviata.');
}
rispondi(false, 'Invio non riuscito. Chiamaci al +39 346 7427990.', 500);
