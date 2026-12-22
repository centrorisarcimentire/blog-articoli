<?php
// Incluso da importa-articoli.php prima di aggiorna-sito.php.
// Applica le modifiche agli articoli gia' pubblicati elencate in aggiorna-blog.json su GitHub:
// [{"uid":"...","slug":"...","seo_title":"...","description":"...","content":"<p>..</p>"}]  (campi facoltativi)
// Il titolo visibile (h1) e l'indirizzo non cambiano: seo_title e' il titolo mostrato da Google.

const BLOGUPD_STATE  = __DIR__ . '/blog-aggiornati.json';
const BLOGUPD_BACKUP = __DIR__ . '/backup-blog';

function cr_blog_updates(): void {
    $feed = http_get(FEED_BASE . 'aggiorna-blog.json');
    if ($feed === null) return;
    $items = json_decode($feed, true);
    if (!is_array($items)) { logmsg('aggiorna-blog.json non valido'); return; }
    $done = is_file(BLOGUPD_STATE) ? (json_decode((string)file_get_contents(BLOGUPD_STATE), true) ?: []) : [];
    $todo = array_filter($items, fn($i) => !empty($i['uid']) && !isset($done[$i['uid']]));
    if (!$todo) return;

    with_posts_lock(function () use ($todo, &$done) {
        $posts = load_posts();
        if (!$posts) { logmsg('aggiorna-blog: archivio vuoto, non tocco nulla'); return; }
        if (!is_dir(BLOGUPD_BACKUP)) mkdir(BLOGUPD_BACKUP, 0750, true);
        copy(POSTS_FILE, BLOGUPD_BACKUP . '/posts-' . date('Ymd-His') . '.json');
        $changed = false;
        foreach ($todo as $it) {
            $uid = (string)$it['uid']; $res = 'articolo non trovato';
            foreach ($posts as &$p) {
                if (($p['slug'] ?? '') !== ($it['slug'] ?? '-')) continue;
                $seo  = trim((string)($it['seo_title'] ?? ''));
                $desc = trim((string)($it['description'] ?? ''));
                $html = isset($it['content']) ? sanitize_html((string)$it['content']) : null;
                if ($seo !== '' && (mb_strlen($seo) < 10 || mb_strlen($seo) > 70)) { $res = 'titolo non valido'; break; }
                if ($desc !== '' && (mb_strlen($desc) < 50 || mb_strlen($desc) > 170)) { $res = 'descrizione non valida'; break; }
                if ($html !== null && (!empty($p['legacy']) || mb_strlen(plain_text($html)) < 2000)) { $res = 'testo non valido'; break; }
                if (!empty($p['legacy'])) {
                    $path = ROOT . '/' . post_file($p);
                    $page = is_file($path) ? (string)file_get_contents($path) : '';
                    if ($page === '') { $res = 'file inesistente'; break; }
                    copy($path, BLOGUPD_BACKUP . '/' . basename($path) . '.' . date('Ymd-His'));
                    $set = function (string $re, string $v) use (&$page) { $page = preg_replace_callback($re, fn($m) => $m[1] . h($v) . $m[2], $page, 1); };
                    if ($seo !== '')  { $set('/(<title>).*?(<\/title>)/s', $seo); $set('/(<meta property="og:title" content=")[^"]*(">)/', $seo); }
                    if ($desc !== '') { $set('/(<meta name="description" content=")[^"]*(">)/', $desc); $set('/(<meta property="og:description" content=")[^"]*(">)/', $desc); }
                    write_atomic($path, $page);
                }
                if ($seo !== '')  $p['seo_title'] = $seo;
                if ($desc !== '') $p['description'] = $desc;
                if ($html !== null) $p['content'] = $html;
                $p['updated_at'] = time();
                $changed = true; $res = 'ok';
                if (function_exists('cr_ping_add')) cr_ping_add(post_url($p));
                break;
            }
            unset($p);
            $done[$uid] = date('c') . ' ' . $res;
            logmsg("blog $uid: $res");
        }
        if ($changed) { save_posts($posts); rebuild_all($posts); }
    });
    file_put_contents(BLOGUPD_STATE, json_encode($done, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}
try { cr_blog_updates(); } catch (Throwable $e) { logmsg('aggiorna-blog: ' . $e->getMessage()); }
