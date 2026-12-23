<?php
// Statistiche dei contatti (23-12-2026): solo conteggi per giorno. Nessun nome, telefono, email o indirizzo IP.
declare(strict_types=1);
const CR_STAT = __DIR__ . '/contatti-stat.json';
const CR_FONTI = ['google' => 'Google (ricerca)', 'google_maps' => 'Google Maps e scheda', 'bing' => 'Bing e altri motori', 'ai' => 'Assistenti AI (ChatGPT ecc.)',
    'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp (link condiviso)',
    'siti' => 'Altri siti', 'diretto' => 'Diretto (indirizzo scritto o salvato)', 'non_nota' => 'Non rilevata'];
const CR_AZIONI = ['visita', 'telefono', 'whatsapp', 'email', 'consulenza', 'richiamami'];
const CR_COME = ['google' => 'Google', 'ai' => 'ChatGPT o altra AI', 'facebook' => 'Facebook o Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube',
    'passaparola' => 'Passaparola', 'cliente' => 'Già cliente', 'altro' => 'Altro'];

function cr_stat_modifica(callable $fn): void {
    $fh = @fopen(CR_STAT, 'c+');
    if (!$fh) return;
    flock($fh, LOCK_EX);
    $testo = (string)stream_get_contents($fh);
    $d = json_decode($testo, true);
    if ($testo !== '' && !is_array($d)) { flock($fh, LOCK_UN); fclose($fh); return; } // file rovinato: non lo sovrascrivo
    $d = $fn($d ?: []);
    if (is_array($d)) { ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($d, JSON_UNESCAPED_SLASHES)); }
    flock($fh, LOCK_UN); fclose($fh);
}
function cr_stat_registra(string $azione, string $fonte, string $pagina = '', string $come = ''): void {
    if (!in_array($azione, CR_AZIONI, true)) return;
    if (!isset(CR_FONTI[$fonte])) $fonte = 'non_nota';
    $pagina = preg_match('#^/([a-z0-9-]+\.html)?$#', $pagina) ? $pagina : '';
    cr_stat_modifica(function (array $d) use ($azione, $fonte, $pagina, $come) {
        $g = date('Y-m-d');
        $modulo = in_array($azione, ['consulenza', 'richiamami'], true);
        if (!$modulo && array_sum($d[$g]['f'] ?? []) >= 5000) return null; // tetto contro abusi
        $k = "$fonte|$azione";
        $d[$g]['f'][$k] = ($d[$g]['f'][$k] ?? 0) + 1;
        if ($azione !== 'visita' && $pagina !== '' && (isset($d[$g]['p'][$pagina]) || count($d[$g]['p'] ?? []) < 200)) $d[$g]['p'][$pagina] = ($d[$g]['p'][$pagina] ?? 0) + 1;
        if ($modulo && isset(CR_COME[$come])) $d[$g]['c'][$come] = ($d[$g]['c'][$come] ?? 0) + 1;
        return $d;
    });
}
/** Totali degli ultimi $giorni: [fonti => [azione => n]], [pagine => n], [come => n], primo giorno registrato. */
function cr_stat_leggi(int $giorni): array {
    $d = is_file(CR_STAT) ? (json_decode((string)file_get_contents(CR_STAT), true) ?: []) : [];
    ksort($d);
    $da = date('Y-m-d', strtotime('-' . ($giorni - 1) . ' days'));
    $f = $p = $c = [];
    foreach ($d as $g => $v) {
        if ($g < $da) continue;
        foreach ($v['f'] ?? [] as $k => $n) { [$fo, $az] = explode('|', $k) + ['', '']; $f[$fo][$az] = ($f[$fo][$az] ?? 0) + $n; }
        foreach ($v['p'] ?? [] as $k => $n) $p[$k] = ($p[$k] ?? 0) + $n;
        foreach ($v['c'] ?? [] as $k => $n) $c[$k] = ($c[$k] ?? 0) + $n;
    }
    arsort($p); arsort($c);
    return [$f, $p, $c, array_key_first($d)];
}
