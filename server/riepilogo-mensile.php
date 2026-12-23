<?php
// Email mensile con i numeri dei contatti (23-12-2026). Richiamato da importa-articoli.php a ogni giro:
// il primo del mese dalle 8 manda il riepilogo del mese precedente, una volta sola. Solo conteggi, nessun dato personale.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/contatti-lib.php';
const RM_STATO = __DIR__ . '/riepilogo-inviati.json';
const RM_DEST  = 'centrorisarcimentire@gmail.com';
const RM_MITT  = 'noreply@centrorisarcimenti.com';

function rm_somma(array $d, string $da, string $a): array {
    $f = $p = $c = [];
    foreach ($d as $g => $v) {
        if ($g < $da || $g > $a) continue;
        foreach ($v['f'] ?? [] as $k => $n) { [$fo, $az] = explode('|', $k) + ['', '']; $f[$fo][$az] = ($f[$fo][$az] ?? 0) + $n; }
        foreach ($v['p'] ?? [] as $k => $n) $p[$k] = ($p[$k] ?? 0) + $n;
        foreach ($v['c'] ?? [] as $k => $n) $c[$k] = ($c[$k] ?? 0) + $n;
    }
    arsort($p); arsort($c);
    $t = array_fill_keys(CR_AZIONI, 0); $righe = [];
    foreach ($f as $k => $r) {
        $r = array_merge(array_fill_keys(CR_AZIONI, 0), $r);
        foreach ($t as $az => $_) $t[$az] += $r[$az];
        $righe[] = ['k' => $k, 'nome' => CR_FONTI[$k] ?? $k, 'visite' => $r['visita'], 'contatti' => array_sum($r) - $r['visita']];
    }
    usort($righe, fn($x, $y) => [$y['contatti'], $y['visite']] <=> [$x['contatti'], $x['visite']]);
    return ['righe' => $righe, 'tot' => $t, 'visite' => $t['visita'], 'contatti' => array_sum($t) - $t['visita'], 'pagine' => $p, 'come' => $c];
}
function rm_html(array $r, ?array $prima, string $titolo, string $nota): string {
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $conf = function (int $ora, string $k) use ($prima) { return $prima ? ' <span style="color:#64748b;font-weight:normal">(mese prima: ' . $prima[$k] . ')</span>' : ''; };
    $td = 'padding:8px 12px 8px 0;border-bottom:1px solid #e2e8f0;'; $h2 = '<h2 style="margin:26px 0 8px;font-size:18px;color:#1a3a5c">';
    $x = '<h1 style="margin:0 0 12px;font-size:22px;color:#1a3a5c">' . $e($titolo) . '</h1>';
    if ($nota !== '') $x .= '<p style="margin:0 0 16px">' . $e($nota) . '</p>';
    $t = $r['tot'];
    $x .= '<p style="margin:0;font-size:18px"><strong>Contatti: ' . $r['contatti'] . '</strong>' . $conf($r['contatti'], 'contatti') . '<br><strong>Visite: ' . $r['visite'] . '</strong>' . $conf($r['visite'], 'visite') . '</p>'
        . '<p style="margin:8px 0 0;color:#475569">Moduli ricevuti: ' . ($t['consulenza'] + $t['richiamami']) . '<br>Clic sul telefono: ' . $t['telefono'] . '<br>Clic su WhatsApp: ' . $t['whatsapp'] . "<br>Clic sull'email: " . $t['email'] . '</p>';
    // Giudizio solo con abbastanza visite, come nella pagina del pannello
    $media = $r['visite'] ? $r['contatti'] / $r['visite'] : 0; $fr = [];
    foreach ($r['righe'] as $s) {
        if (in_array($s['k'], ['non_nota', 'diretto'], true) || $s['visite'] < 50 || $media <= 0) continue;
        $q = $s['contatti'] / $s['visite'];
        if ($s['contatti'] >= 5 && $q >= $media * 1.3) $fr[] = '<strong>' . $e($s['nome']) . '</strong>: rende più della media, conviene spingere qui.';
        elseif ($s['visite'] >= 100 && $q <= $media * 0.5) $fr[] = '<strong>' . $e($s['nome']) . "</strong>: porta visite ma pochi contatti, c'è da migliorare.";
    }
    $x .= $h2 . 'Cosa dicono i numeri</h2><p style="margin:0">' . ($fr ? implode('<br>', $fr) : 'Ancora troppo pochi dati per dire quale canale rende di più.') . '</p>';
    if ($r['righe']) {
        $x .= $h2 . 'Da dove arrivano</h2><table cellpadding="0" cellspacing="0" style="font-size:16px;border-collapse:collapse"><tr><th align="left" style="' . $td . '">Fonte</th><th align="right" style="' . $td . '">Visite</th><th align="right" style="' . $td . '">Contatti</th></tr>';
        foreach ($r['righe'] as $s) $x .= '<tr><td style="' . $td . '">' . $e($s['nome']) . '</td><td align="right" style="' . $td . '">' . $s['visite'] . '</td><td align="right" style="' . $td . '"><strong>' . $s['contatti'] . '</strong></td></tr>';
        $x .= '</table>';
    }
    if ($r['come']) { $x .= $h2 . 'Come ci hanno conosciuto (risposte nel modulo)</h2><p style="margin:0">'; foreach ($r['come'] as $k => $n) $x .= $e(CR_COME[$k] ?? $k) . ': <strong>' . $n . '</strong><br>'; $x .= '</p>'; }
    if ($r['pagine']) { $x .= $h2 . 'Pagine che portano più contatti</h2><p style="margin:0">'; foreach (array_slice($r['pagine'], 0, 5, true) as $k => $n) $x .= '<a style="color:#1a3a5c" href="https://centrorisarcimenti.com' . $e($k) . '">' . ($k === '/' ? 'Home' : $e(trim($k, '/'))) . '</a>: <strong>' . $n . '</strong><br>'; $x .= '</p>'; }
    return '<!doctype html><html lang="it"><head><meta charset="utf-8"></head><body style="margin:0;padding:20px;font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#0f172a"><div style="max-width:640px">' . $x
        . '<p style="margin:26px 0 0;font-size:13px;color:#64748b">Un clic su telefono o WhatsApp non vuol dire per forza che la persona abbia poi chiamato o scritto. Email automatica di centrorisarcimenti.com, il primo di ogni mese.</p></div></body></html>';
}
function rm_manda(string $ogg, string $html): bool {
    mb_internal_encoding('UTF-8');
    $testo = trim(html_entity_decode(strip_tags(preg_replace(['#<br>|</p>|</h\d>|</tr>#', '#</t[dh]>#'], ["\n", '  '], $html)), ENT_QUOTES, 'UTF-8'));
    $b = 'cr' . bin2hex(random_bytes(12)); $corpo = '';
    foreach (['plain' => $testo, 'html' => $html] as $k => $v) $corpo .= "--$b\r\nContent-Type: text/$k; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($v));
    $enc = fn(string $s) => mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n");
    return @mail(RM_DEST, $enc($ogg), $corpo . "--$b--\r\n", implode("\r\n", ['From: ' . $enc('Sito Centro Risarcimenti') . ' <' . RM_MITT . '>', 'MIME-Version: 1.0', "Content-Type: multipart/alternative; boundary=\"$b\""]), '-f' . RM_MITT);
}
function rm_giro(DateTimeImmutable $ora): void {
    $st = is_file(RM_STATO) ? json_decode((string)file_get_contents(RM_STATO), true) : [];
    if (!is_array($st)) return; // file rovinato: meglio non mandare che mandare ogni 15 minuti
    $d = is_file(CR_STAT) ? (json_decode((string)file_get_contents(CR_STAT), true) ?: []) : [];
    if (!$d) return;
    ksort($d); $inizio = (string)array_key_first($d);
    $mesi = ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    $m = $ora->modify('first day of last month'); $mese = $m->format('Y-m');
    if (empty($st['prova'])) { $k = 'prova'; $r = rm_somma($d, $inizio, $ora->format('Y-m-d')); $prima = null;
        $tit = 'Prova: contatti dal sito'; $nota = 'Questa è una prova. I conteggi sono partiti il ' . date('d/m/Y', strtotime($inizio)) . ', quindi i numeri sono ancora quasi a zero.'; }
    elseif ((int)$ora->format('G') >= 8 && empty($st[$mese]) && $inizio <= $m->format('Y-m-t')) { $k = $mese; $r = rm_somma($d, "$mese-01", $m->format('Y-m-t'));
        $pm = $m->modify('first day of last month'); $prima = $inizio <= $pm->format('Y-m-01') ? rm_somma($d, $pm->format('Y-m-01'), $pm->format('Y-m-t')) : null;
        $tit = 'Contatti dal sito: ' . $mesi[(int)$m->format('n')] . ' ' . $m->format('Y');
        $nota = $inizio > "$mese-01" ? 'I conteggi sono partiti il ' . date('d/m/Y', strtotime($inizio)) . ': questo mese è incompleto.' : ''; }
    else return;
    // Segno prima di spedire: se la scrittura non riesce non parte nulla, così non si ripete
    $st[$k] = $ora->format('Y-m-d H:i');
    if (file_put_contents(RM_STATO, json_encode($st, JSON_PRETTY_PRINT), LOCK_EX) === false) return;
    $ok = rm_manda($tit, rm_html($r, $prima, $tit, $nota));
    if (function_exists('logmsg')) logmsg("riepilogo $k: " . ($ok ? 'inviato' : 'invio non riuscito'));
}
if (!defined('RM_TEST')) rm_giro(new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')));
