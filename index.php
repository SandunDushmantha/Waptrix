<?php
// index.php - home page AND search results (URL: /Waptrix/ and /Waptrix/search?q=...)
// /search?q=... is sent to this file by .htaccess (as ?search=1&q=...), so there is no separate search page.
require_once __DIR__ . '/apis/config.php';
waptrix_page_init();

$isSearch = isset($_GET['search']);
$q = ($isSearch && isset($_GET['q']) && is_string($_GET['q'])) ? trim(waptrix_cut($_GET['q'], 100)) : '';

// empty search -> back to the home page
if ($isSearch && $q === '') {
    header('Location: ' . $basePath, true, 303);
    exit;
}

if ($isSearch) {
    $pageTitle = 'Search: ' . $q;
    $robots = 'noindex, follow';
} else {
    $pageTitle = WAPTRIX_SITE_NAME;
    $canonicalUrl = waptrix_abs_url('');
    $pageSchema = [
        '@context' => 'https://schema.org',
        '@type'    => 'WebSite',
        'name'     => WAPTRIX_SITE_NAME,
        'url'      => $canonicalUrl,
        'description' => WAPTRIX_SITE_DESCRIPTION,
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => ['@type' => 'EntryPoint', 'urlTemplate' => waptrix_abs_url('search') . '?q={search_term_string}'],
            'query-input' => 'required name=search_term_string',
        ],
    ];
}
require __DIR__ . '/components/header.php';
?>
<main id="main" data-page="home" data-q="<?= waptrix_e($q) ?>">
  <div class="hero">
    <h1>Find the right freelance service, <span>right away</span></h1>
    <p class="sub">Hire talented freelancers for logos, websites, videos and more. Order in a tap on WhatsApp.</p>
    <form class="search" action="<?= waptrix_e($basePath) ?>search" method="get" role="search">
      <input type="text" name="q" id="searchInput" value="<?= waptrix_e($q) ?>" maxlength="100" placeholder="Try logo design" aria-label="Search services" enterkeyhint="search" autocomplete="off">
      <button type="submit" class="btn">Search</button>
    </form>
  </div>
  <!-- Category cards: one row under the hero image (only the original categories; filled by bin/index.js) -->
  <div class="cats-wrap"><div class="chips" id="chips" role="group" aria-label="Categories"></div></div>
  <h2 class="sec" id="secTitle"><?= $isSearch ? 'Search “' . waptrix_e($q) . '”' : 'Popular gigs' ?></h2>
  <div class="grid" id="feed" aria-live="polite"><div class="loader" role="status"><span class="spinner" aria-hidden="true"></span><b>Please wait&hellip;</b><span>Loading gigs for you</span></div></div>
  <div class="pager" id="pager"></div>
</main>
<?php require __DIR__ . '/components/footer.php'; ?>