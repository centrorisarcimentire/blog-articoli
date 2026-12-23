<?php
define('CR_ADMIN', true);
require __DIR__ . '/_lib.php';
start_session();
require_login();
date_default_timezone_set('Europe/Rome');
require dirname(__DIR__, 2) . '/blog-import/contatti-lib.php';
$periodi = [30 => 'Ultimi 30 giorni', 90 => 'Ultimi 3 mesi', 365 => 'Ultimo anno'];
$gg = (int)($_GET['g'] ?? 30); if (!isset($periodi[$gg])) $gg = 30;
[$f, $pag, $come, $inizio] = cr_stat_leggi($gg);
$righe = []; $tot = ['visita' => 0, 'telefono' => 0, 'whatsapp' => 0, 'email' => 0, 'consulenza' => 0, 'richiamami' => 0];
foreach (CR_FONTI as $k => $nome) {
    if (empty($f[$k])) continue;
    $r = array_merge(array_fill_keys(CR_AZIONI, 0), $f[$k]);
    foreach ($tot as $a => $_) $tot[$a] += $r[$a];
    $r['nome'] = $nome; $r['k'] = $k; $r['contatti'] = $r['telefono'] + $r['whatsapp'] + $r['email'] + $r['consulenza'] + $r['richiamami'];
    $righe[] = $r;
}
usort($righe, fn($a, $b) => [$b['contatti'], $b['visita']] <=> [$a['contatti'], $a['visita']]);
$contatti = array_sum($tot) - $tot['visita'];
$resa = fn($r) => $r['visita'] >= 50 ? number_format(100 * $r['contatti'] / $r['visita'], 1, ',', '') . '%' : '–';
// Lettura in parole semplici: solo con abbastanza visite, altrimenti il dato inganna
$frasi = []; $media = $tot['visita'] > 0 ? $contatti / $tot['visita'] : 0;
foreach ($righe as $r) {
    if (in_array($r['k'], ['non_nota', 'diretto'], true) || $r['visita'] < 50 || $media <= 0) continue;
    $q = $r['contatti'] / $r['visita'];
    if ($r['contatti'] >= 5 && $q >= $media * 1.3) $frasi[] = ['ok', "<strong>" . h($r['nome']) . "</strong>: rende più della media, conviene spingere qui."];
    elseif ($r['visita'] >= 100 && $q <= $media * 0.5) $frasi[] = ['mid', "<strong>" . h($r['nome']) . "</strong>: porta visite ma pochi contatti, c'è da migliorare."];
}
page_open('Contatti'); ?>
<style>
.ct-tabs{display:flex;gap:.5rem;flex-wrap:wrap;margin:0 0 1.25rem}.ct-tabs a[aria-current]{background:var(--primary);color:#fff;border-color:var(--primary)}
.ct-num{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.75rem;margin:0 0 1.5rem}.ct-num div{background:var(--card);border:1px solid var(--line);border-radius:.75rem;padding:1rem}.ct-num b{display:block;font-size:1.75rem;color:var(--primary)}
.ct-box{background:var(--card);border:1px solid var(--line);border-radius:.75rem;padding:1.1rem;margin:0 0 1.25rem}.ct-box h2{font-size:1.2rem;margin:0 0 .75rem}.ct-scroll{overflow-x:auto}
.ct-box table{width:100%;border-collapse:collapse;font-size:.95rem}.ct-box th,.ct-box td{padding:.55rem .5rem;text-align:right;border-bottom:1px solid var(--line);white-space:nowrap}.ct-box th:first-child,.ct-box td:first-child{text-align:left;white-space:normal;min-width:150px}
.ct-box th{color:var(--muted);font-weight:600}.ct-box p{margin:.4rem 0}.ct-nota{color:var(--muted);font-size:.9rem}
</style>
<p class="back"><a href="index.php">← Torna agli articoli</a></p>
<h1>Da dove arrivano i contatti</h1>
<nav class="ct-tabs" aria-label="Periodo"><?php foreach ($periodi as $n => $t): ?><a class="btn" href="?g=<?= $n ?>"<?= $n === $gg ? ' aria-current="page"' : '' ?>><?= h($t) ?></a><?php endforeach; ?></nav>
<div class="ct-num">
  <div><b><?= $contatti ?></b>contatti in tutto</div>
  <div><b><?= $tot['consulenza'] + $tot['richiamami'] ?></b>moduli ricevuti</div>
  <div><b><?= $tot['telefono'] ?></b>clic sul telefono</div>
  <div><b><?= $tot['whatsapp'] ?></b>clic su WhatsApp</div>
  <div><b><?= $tot['visita'] ?></b>visite</div>
</div>
<?php if (!$righe): ?><p class="msg msg--ok">Nessun dato in questo periodo. I conteggi si riempiono da soli con le prossime visite.</p><?php else: ?>
<div class="ct-box"><h2>Cosa dicono i numeri</h2>
  <?php foreach ($frasi as [$t, $x]): ?><p><span class="tag <?= $t === 'ok' ? 'tag--ok' : 'tag--draft' ?>"><?= $t === 'ok' ? 'Va bene' : 'Da migliorare' ?></span> <?= $x ?></p><?php endforeach; ?>
  <?php if (!$frasi): ?><p>Ancora troppo pochi dati per dare un giudizio. Servono almeno 50 visite per fonte.</p><?php endif; ?>
</div>
<div class="ct-box"><h2>Fonte per fonte</h2><div class="ct-scroll"><table>
  <thead><tr><th>Fonte</th><th>Visite</th><th>Telefono</th><th>WhatsApp</th><th>Email</th><th>Consulenza</th><th>Richiamami</th><th>Contatti</th><th>Resa</th></tr></thead><tbody>
  <?php foreach ($righe as $r): ?><tr><td><?= h($r['nome']) ?></td><?php foreach (CR_AZIONI as $a): ?><td><?= (int)$r[$a] ?></td><?php endforeach; ?><td><strong><?= $r['contatti'] ?></strong></td><td><?= $resa($r) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><p class="ct-nota">Resa = contatti ogni 100 visite. Appare da 50 visite in su.</p></div>
<?php if ($come): ?><div class="ct-box"><h2>Cosa rispondono i clienti a «Come ci hai conosciuto?»</h2><table><tbody>
  <?php foreach ($come as $k => $n): ?><tr><td><?= h(CR_COME[$k] ?? $k) ?></td><td><strong><?= (int)$n ?></strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if ($pag): ?><div class="ct-box"><h2>Pagine che portano più contatti</h2><table><tbody>
  <?php foreach (array_slice($pag, 0, 10, true) as $k => $n): ?><tr><td><a href="..<?= h($k) ?>" target="_blank" rel="noopener"><?= $k === '/' ? 'Home' : h(trim($k, '/')) ?></a></td><td><strong><?= (int)$n ?></strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php endif; ?>
<p class="ct-nota">Un clic su telefono o WhatsApp non vuol dire per forza che la persona abbia poi chiamato o scritto. «Non rilevata» compare quando chi visita rifiuta i cookie di analisi e cambia pagina: in quel caso aiuta la domanda nel modulo.<?= $inizio ? ' Conteggi attivi dal ' . h(date_it($inizio)) . '.' : '' ?></p>
<?php page_close();
