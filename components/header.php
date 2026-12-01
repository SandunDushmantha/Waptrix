<?php
// components/header.php - shared <head> + navbar.
// The SEO tags come from components/seo-setting.html.
// Before including: require apis/config.php, call waptrix_page_init(), and set $pageTitle
// (optional: $pageDescription, $robots, $canonicalUrl, $pageImage, $pageImageAlt, $ogType, $pageSchema).
global $basePath, $me, $isLoggedIn;

$pageTitle       = $pageTitle ?? WAPTRIX_SITE_NAME;
$isSiteTitle     = ($pageTitle === WAPTRIX_SITE_NAME);
$fullTitle       = $isSiteTitle ? WAPTRIX_SITE_NAME . ' | ' . WAPTRIX_SITE_TAGLINE : $pageTitle . ' | ' . WAPTRIX_SITE_NAME;
$ogTitle         = $isSiteTitle ? $fullTitle : $pageTitle;
$metaDescription = !empty($pageDescription) ? $pageDescription : WAPTRIX_SITE_DESCRIPTION;
$robots          = $robots ?? 'index, follow, max-image-preview:large';
$ogType          = $ogType ?? 'website';
$canonical       = !empty($canonicalUrl) ? $canonicalUrl : waptrix_origin() . strtok($_SERVER['REQUEST_URI'], '?');
$shareImage      = !empty($pageImage) ? waptrix_abs_url($pageImage) : '';

$ogImageTags = $shareImage !== ''
    ? '<meta property="og:image" content="' . waptrix_e($shareImage) . '">' . "\n"
      . '<meta property="og:image:alt" content="' . waptrix_e($pageImageAlt ?? $ogTitle) . '">'
    : '';
$twitterImageTag = $shareImage !== '' ? '<meta name="twitter:image" content="' . waptrix_e($shareImage) . '">' : '';
$schemaTag = !empty($pageSchema)
    ? '<script type="application/ld+json">' . "\n"
      . json_encode($pageSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "\n</script>"
    : '';

$seoFile = __DIR__ . '/seo-setting.html';
$seoHtml = is_file($seoFile) ? (string) file_get_contents($seoFile) : '<title>' . waptrix_e($fullTitle) . '</title>';
$seoHtml = preg_replace('/^\s*<!--.*?-->\s*/s', '', $seoHtml, 1); // drop the explanation comment at the top of the file
$seoHtml = strtr($seoHtml, [
    '{{TITLE}}'             => waptrix_e($fullTitle),
    '{{DESCRIPTION}}'       => waptrix_e($metaDescription),
    '{{ROBOTS}}'            => waptrix_e($robots),
    '{{CANONICAL}}'         => waptrix_e($canonical),
    '{{FAVICON}}'           => waptrix_e($basePath . WAPTRIX_SITE_LOGO),
    '{{SITE_NAME}}'         => waptrix_e(WAPTRIX_SITE_NAME),
    '{{OG_TITLE}}'          => waptrix_e($ogTitle),
    '{{OG_TYPE}}'           => waptrix_e($ogType),
    '{{OG_IMAGE_TAGS}}'     => $ogImageTags,
    '{{TWITTER_CARD}}'      => $shareImage !== '' ? 'summary_large_image' : 'summary',
    '{{TWITTER_IMAGE_TAG}}' => $twitterImageTag,
    '{{SCHEMA}}'            => $schemaTag,
]);

$meLabel = !empty($me) ? ((isset($me['name']) && trim((string) $me['name']) !== '') ? trim($me['name']) : $me['email']) : '';

// Sign In link -> /sign-in (comes back to the same page after signing in)
$here = strtok($_SERVER['REQUEST_URI'], '?');
$signInUrl = $basePath . 'sign-in';
if ($here !== $basePath && strpos($here, $basePath . 'sign-in') !== 0) {
    $signInUrl .= '?redirect=' . rawurlencode($here);
}
$createUrl = $basePath . 'create';
?>
<!DOCTYPE html>
<html lang="<?= waptrix_e(WAPTRIX_SITE_LANG) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= $seoHtml ?>

<script>document.documentElement.className += ' wx-js';</script>   <!-- JavaScript is on: pictures fade in when fully loaded (see bin/gigs.css) -->
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#0F172A">
<!-- Fonts: Poppins (headings) and Roboto (text) from Google Fonts. If they cannot load, the browser/system font is used (see font-family in bin/theme.css). -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&amp;family=Roboto:wght@400;500;700&amp;display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= waptrix_asset('bin/theme.css') ?>">
<link rel="stylesheet" href="<?= waptrix_asset('bin/index.css') ?>">
<link rel="stylesheet" href="<?= waptrix_asset('bin/gigs.css') ?>">   <!-- my gigs, edit, pop ups (confirm / success) -->
<script>
  window.WAPTRIX = <?= json_encode(['siteName' => WAPTRIX_SITE_NAME, 'base' => $basePath, 'loggedIn' => !empty($isLoggedIn)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
</script>
</head>
<body>
<div class="nav">
  <a class="logo" href="<?= waptrix_e($basePath) ?>" aria-label="<?= waptrix_e(WAPTRIX_SITE_NAME) ?> home"><?= waptrix_e(WAPTRIX_SITE_NAME) ?><span>.</span></a>
  <?php if (!empty($isLoggedIn)): ?>
  <a class="btn add-gig" href="<?= waptrix_e($createUrl) ?>" aria-label="Create a gig">
    <svg class="add-gig__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7z"/></svg>
    <span>Create gig</span>
  </a>
  <div class="acct">
    <button class="avatar" type="button" id="acctBtn" aria-haspopup="true" aria-expanded="false" aria-controls="acctMenu" aria-label="Account menu"><?= waptrix_e(strtoupper(waptrix_cut($meLabel, 1))) ?></button>
    <div class="amenu" id="acctMenu" hidden>
      <?php if (isset($me['name']) && trim((string) $me['name']) !== ''): ?><div class="amenu__email"><b><?= waptrix_e($me['name']) ?></b></div><?php endif; ?>
      <div class="amenu__email"><?= waptrix_e($me['email']) ?></div>
      <a class="amenu__link" href="<?= waptrix_e($basePath) ?>my-gigs">My gigs</a>
      <button type="button" id="logoutBtn">Sign out</button>
    </div>
  </div>
  <?php else: ?>
  <a class="btn seller" href="<?= waptrix_e($signInUrl) ?>">Sign In</a>
  <?php endif; ?>
</div>