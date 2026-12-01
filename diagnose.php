<?php
/* diagnose.php - checks why images do not show. Open: yoursite/diagnose.php
   It shows where the site thinks it lives, whether the image files exist, and whether the browser can open each image.
   DELETE THIS FILE when you are done (it shows server folder names). */
require_once __DIR__ . '/apis/config.php';
list($root, $base) = waptrix_detect_paths();
$dir = rtrim($root, '/') . '/' . WAPTRIX_UPLOAD_DIR;
$files = is_dir($dir) ? array_values(array_filter(scandir($dir), function ($f) { return preg_match('/\.(jpe?g|png|gif|webp)$/i', $f); })) : [];
$rows = [];
$dbError = '';
try {
    $pdo = waptrix_connect();
    $rows = $pdo->query('SELECT id, title, images FROM services ORDER BY id DESC LIMIT 12')->fetchAll();
} catch (Throwable $e) {
    $dbError = 'Database problem: ' . $e->getMessage();
}
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
function d_e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Waptrix image check</title>
<style>
body{font-family:system-ui,sans-serif;margin:0;padding:16px;background:#fff7ed;color:#1c1917;line-height:1.5}
h1{font-size:22px}h2{font-size:17px;margin:24px 0 8px}
table{border-collapse:collapse;width:100%;background:#fff;font-size:13px}
td,th{border:1px solid #fed7aa;padding:6px 8px;text-align:left;vertical-align:top;word-break:break-all}
.ok{color:#15803d;font-weight:700}.bad{color:#b91c1c;font-weight:700}
code{background:#ffedd5;padding:1px 5px;border-radius:4px}
img{max-width:90px;max-height:60px;display:block;background:#eee}
</style></head><body>
<h1>Waptrix image check</h1>
<p>Delete <code>diagnose.php</code> after you finish.</p>

<h2>1. Where the site thinks it is</h2>
<table>
<tr><th>Site folder in the address (base)</th><td><code id="baseVal"><?= d_e($base) ?></code> &nbsp; <small>(should be <code>/</code> when the site is in the root of the domain)</small></td></tr>
<tr><th>Project folder on the server</th><td><code><?= d_e($root) ?></code></td></tr>
<tr><th>Image folder <code><?= d_e(WAPTRIX_UPLOAD_DIR) ?></code></th>
  <td><?= is_dir($dir) ? '<span class="ok">exists</span>' : '<span class="bad">MISSING - upload the upload/services folder</span>' ?>
  <?= is_dir($dir) ? ', ' . (is_writable($dir) ? '<span class="ok">writable</span>' : '<span class="bad">NOT writable (set permission 755/775)</span>') : '' ?></td></tr>
<tr><th>Image files found in that folder</th><td><?= count($files) ?> <?= count($files) === 0 ? '<span class="bad">- the folder is empty, so no image can show. Upload the images (upload/services/s1-1.jpg ...).</span>' : '<span class="ok">ok</span>' ?></td></tr>
<tr><th>PHP version</th><td><?= d_e(PHP_VERSION) ?></td></tr>
</table>

<h2>2. Gigs in the database</h2>
<?php if ($dbError): ?><p class="bad"><?= d_e($dbError) ?></p><?php endif; ?>
<table id="tbl">
<tr><th>Gig</th><th>Image path saved in database</th><th>File on server</th><th>Browser test (can it be opened?)</th><th>Preview</th></tr>
<?php foreach ($rows as $r):
    $imgs = waptrix_decode_images($r['images']);
    $first = $imgs[0] ?? '';
    $exists = $first !== '' && is_file(rtrim($root, '/') . '/' . ltrim($first, '/'));
    ?>
<tr data-path="<?= d_e($first) ?>">
  <td>#<?= (int) $r['id'] ?> <?= d_e($r['title']) ?></td>
  <td><?= $first === '' ? '<span class="bad">no image saved</span>' : d_e($first) . (count($imgs) > 1 ? ' (+' . (count($imgs) - 1) . ' more)' : '') ?></td>
  <td><?= $first === '' ? '-' : ($exists ? '<span class="ok">found (' . number_format(filesize(rtrim($root, '/') . '/' . ltrim($first, '/'))) . ' bytes)</span>' : '<span class="bad">NOT FOUND on the server</span>') ?></td>
  <td class="test">...</td>
  <td class="pv"></td>
</tr>
<?php endforeach; ?>
</table>
<p><small>"Browser test" asks your browser to open the image. <b>image/jpeg</b> or <b>image/png</b> is good. If it says <b>text/html</b>, the host sends a web page (a security check or an error page) instead of the picture.</small></p>

<script>
(function () {
  var base = document.getElementById('baseVal').textContent;
  var rows = document.querySelectorAll('#tbl tr[data-path]');
  rows.forEach(function (tr) {
    var p = tr.getAttribute('data-path');
    var cell = tr.querySelector('.test'), pv = tr.querySelector('.pv');
    if (!p) { cell.textContent = '-'; return; }
    var name = p.split('/').pop();
    var urls = [
      ['normal', base + p],
      ['from root', '/' + p],
      ['PHP backup', base + 'apis/image.php?f=' + encodeURIComponent(name)]
    ];
    cell.innerHTML = '';
    urls.forEach(function (u) {
      var line = document.createElement('div');
      line.textContent = u[0] + ': checking...';
      cell.appendChild(line);
      fetch(u[1], { credentials: 'same-origin' }).then(function (r) {
        var t = (r.headers.get('content-type') || '').split(';')[0];
        var good = r.ok && /^image\//.test(t);
        line.innerHTML = u[0] + ' <code>' + u[1] + '</code> &rarr; <span class="' + (good ? 'ok' : 'bad') + '">' + r.status + ' ' + (t || 'no type') + '</span>';
        if (good && !pv.firstChild) { var im = new Image(); im.src = u[1]; pv.appendChild(im); }
      }).catch(function () { line.innerHTML = u[0] + ' <code>' + u[1] + '</code> &rarr; <span class="bad">failed</span>'; });
    });
  });
})();
</script>
</body></html>
