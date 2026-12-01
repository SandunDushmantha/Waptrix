<?php
// sitemap.php - open it as /Waptrix/sitemap.xml. Lists the home page, info pages and every gig.
require_once __DIR__ . '/apis/config.php';
waptrix_page_init();

header('Content-Type: application/xml; charset=UTF-8');
$urls = [[waptrix_abs_url(''), null]];
foreach (['about', 'privacy', 'terms'] as $p) {
    $urls[] = [waptrix_abs_url($p), null];
}
foreach ($pdo->query('SELECT public_id, created_at FROM services ORDER BY id ASC')->fetchAll() as $r) {
    $urls[] = [waptrix_abs_url('gig/' . $r['public_id']), date('c', strtotime($r['created_at']))];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '  <url><loc>' . htmlspecialchars($u[0], ENT_XML1) . '</loc>' . ($u[1] ? '<lastmod>' . $u[1] . '</lastmod>' : '') . '</url>' . "\n";
}
echo '</urlset>' . "\n";