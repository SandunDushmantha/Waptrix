<?php
// gig.php - gig page (URL: /Waptrix/gig/k7m2x9qp4a - the .htaccess sends it here as gig.php?id=k7m2x9qp4a). The data is loaded by bin/index.js from apis/services-api.php.
require_once __DIR__ . '/apis/config.php';
waptrix_page_init();

$gigPid = (isset($_GET['id']) && waptrix_valid_public_id($_GET['id'])) ? $_GET['id'] : '';   // public id
$gig = $gigPid !== '' ? waptrix_find_service($pdo, $gigPid) : false;

if ($gig) {
    $images   = waptrix_decode_images($gig['images']);
    $packages = waptrix_decode_packages($gig['packages']);
    $prices   = array_column($packages, 'price');

    $pageTitle       = $gig['title'];
    $pageDescription = waptrix_excerpt($gig['description'], 160);
    $pageImage       = $images[0] ?? '';
    $pageImageAlt    = $gig['title'];
    $canonicalUrl    = waptrix_abs_url('gig/' . $gig['public_id']);
    $pageSchema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Service',
        'name'        => $gig['title'],
        'description' => $pageDescription,
        'category'    => $gig['category'],
        'url'         => $canonicalUrl,
        'image'       => array_map('waptrix_abs_url', $images),
        'provider'    => ['@type' => 'Person', 'name' => $gig['seller_name']],
    ];
    if ($prices) {
        $pageSchema['offers'] = [
            '@type'         => 'AggregateOffer',
            'priceCurrency' => WAPTRIX_CURRENCY,
            'lowPrice'      => min($prices),
            'highPrice'     => max($prices),
            'offerCount'    => count($prices),
        ];
    }
} else {
    http_response_code(404);
    $pageTitle = 'Gig not found';
    $robots = 'noindex, nofollow';
}
require __DIR__ . '/components/header.php';
?>
<main id="main" class="wrap" data-page="gig" data-id="<?= $gig ? waptrix_e($gig['public_id']) : '' ?>">
  <?php
  // Only the person who created this gig sees the Edit / Delete buttons (the server checks it again on every change).
  $isOwner = false;
  if ($gig && !empty($isLoggedIn)) {
      $ownerStmt = $pdo->prepare('SELECT user_id FROM services WHERE public_id = :p LIMIT 1');
      $ownerStmt->execute([':p' => $gig['public_id']]);
      $isOwner = (int) $ownerStmt->fetchColumn() === (int) $me['id'];
  }
  ?>
  <?php if ($isOwner): ?>
  <div class="owner-bar" role="region" aria-label="Your gig">
    <span class="owner-bar__t">This is your gig</span>
    <a class="btn btn--ghost btn--sm" href="<?= waptrix_e($basePath . 'edit/' . $gig['public_id']) ?>">Edit gig</a>
    <button class="btn btn--danger btn--sm" type="button" data-delete-gig="<?= waptrix_e($gig['public_id']) ?>" data-title="<?= waptrix_e($gig['title']) ?>" data-after="my-gigs">Delete gig</button>
  </div>
  <?php endif; ?>
  <div id="gigRoot" aria-live="polite">
    <?php if ($gig): ?>
    <noscript>
      <article>
        <h1><?= waptrix_e($gig['title']) ?></h1>
        <p><?= waptrix_e($gig['seller_name']) ?> &middot; <?= waptrix_e($gig['category']) ?></p>
        <?php foreach ($images as $i => $img): ?>
        <div class="big" data-label="Image not available"><img src="<?= waptrix_e($basePath . $img) ?>" data-path="<?= waptrix_e($img) ?>" alt="<?= waptrix_e($gig['title'] . ' (image ' . ($i + 1) . ' of ' . count($images) . ')') ?>"></div>
        <?php endforeach; ?>
        <h2>About this gig</h2>
        <p class="about"><?= nl2br(waptrix_e($gig['description'])) ?></p>
        <h2>Packages</h2>
        <?php foreach ($packages as $p): ?>
        <p><b><?= waptrix_e($p['name']) ?></b> - <?= waptrix_e(waptrix_money($p['price'])) ?> - <?= waptrix_e($p['delivery']) ?><br><?= waptrix_e(implode(', ', $p['features'])) ?></p>
        <?php endforeach; ?>
      </article>
    </noscript>
    <?php endif; ?>
    <div class="state"><p>Loading…</p></div>
  </div>
  <div class="related" id="relatedWrap" hidden>
    <h2>Related gigs</h2>
    <div class="grid" id="related"></div>
  </div>
</main>
<?php require __DIR__ . '/components/footer.php'; ?>