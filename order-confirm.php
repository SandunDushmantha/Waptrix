<?php

require_once __DIR__ . '/apis/config.php';
waptrix_page_init();

$orderGig = (isset($_GET['id']) && waptrix_valid_public_id($_GET['id'])) ? $_GET['id'] : '';   // public id
$orderPackage = (isset($_GET['package']) && is_string($_GET['package']) && preg_match('/^[A-Za-z0-9-]{1,30}$/', $_GET['package']))
    ? strtolower($_GET['package']) : '';

$pageTitle = 'Confirm your order';
$robots = 'noindex, nofollow';
require __DIR__ . '/components/header.php';
?>
<main id="main" class="wrap" data-page="order" data-id="<?= waptrix_e($orderGig) ?>" data-package="<?= waptrix_e($orderPackage) ?>">
  <h1>Confirm your order</h1>
  <div class="big" id="orderImg" style="margin-top:14px"></div>   <!-- 16:9 frame: see "16:9 image frames -->
  <div class="two" id="orderBoxes" aria-live="polite"><div class="state"><p>Loading…</p></div></div>
  <div class="moreg mo" id="moreWrap" hidden>
    <h2>More gigs you may like</h2>
    <div class="grid" id="moreGigs"></div>
  </div>
  <a class="btn cta" id="waBtn" href="#" hidden>Continue to WhatsApp</a>
</main>
<?php require __DIR__ . '/components/footer.php'; ?>