<?php
// my-gigs.php - the gigs of the signed in person, with Edit and Delete buttons (URL: /Waptrix/my-gigs).
// Only the gigs this person created are listed, so nobody can edit or delete somebody else's gig from here.
require_once __DIR__ . '/apis/config.php';
waptrix_page_init();

if (!$isLoggedIn) {
    header('Location: ' . $basePath . 'sign-in?redirect=' . rawurlencode($basePath . 'my-gigs'));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT s.public_id, s.title, s.images, s.packages, s.created_at, c.name AS category
     FROM services s JOIN category c ON c.id = s.category_id
     WHERE s.user_id = :u ORDER BY s.id DESC'
);
$stmt->execute([':u' => (int) $me['id']]);
$rows = $stmt->fetchAll();

$pageTitle = 'My gigs';
$pageDescription = 'The gigs you created on ' . WAPTRIX_SITE_NAME . '.';
$robots = 'noindex, nofollow';
require __DIR__ . '/components/header.php';
?>
<main id="main" class="mg" data-page="mygigs">
  <div class="mg__head">
    <div>
      <h1>My gigs</h1>
      <p class="mg__lead">The gigs you created. You can edit or delete only your own gigs.</p>
    </div>
    <a class="btn" href="<?= waptrix_e($basePath . 'create') ?>">+ Create gig</a>
  </div>

  <?php if (!$rows): ?>
    <div class="state">
      <h2>You have not created any gigs yet</h2>
      <p>Create your first gig and buyers can contact you on WhatsApp.</p>
      <p><a class="btn" href="<?= waptrix_e($basePath . 'create') ?>">Create a gig</a></p>
    </div>
  <?php else: ?>
    <p class="mg__count"><?= count($rows) ?> gig<?= count($rows) === 1 ? '' : 's' ?></p>
    <div class="mg__grid">
      <?php foreach ($rows as $r):
          $imgs = waptrix_decode_images($r['images']);
          $prices = array_column(waptrix_decode_packages($r['packages']), 'price');
          ?>
        <article class="mg-card" data-gig-card>
          <a class="mg-card__img<?= $imgs ? '' : ' is-empty' ?>" data-label="No image" href="<?= waptrix_e($basePath . 'gig/' . $r['public_id']) ?>" aria-label="Open <?= waptrix_e($r['title']) ?>">
            <?php if ($imgs): ?><img src="<?= waptrix_e($basePath . $imgs[0]) ?>" data-path="<?= waptrix_e($imgs[0]) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
          </a>
          <div class="mg-card__body">
            <div class="mg-card__meta"><?= waptrix_e($r['category']) ?> &middot; <?= waptrix_e(date('j M Y', strtotime($r['created_at']))) ?></div>
            <h2 class="mg-card__t"><a href="<?= waptrix_e($basePath . 'gig/' . $r['public_id']) ?>"><?= waptrix_e($r['title']) ?></a></h2>
            <div class="mg-card__price"><?= $prices ? 'From ' . waptrix_e(waptrix_money(min($prices))) : 'No price' ?></div>
          </div>
          <div class="mg-card__actions">
            <a class="btn btn--ghost btn--sm" href="<?= waptrix_e($basePath . 'gig/' . $r['public_id']) ?>">View</a>
            <a class="btn btn--sm" href="<?= waptrix_e($basePath . 'edit/' . $r['public_id']) ?>">Edit</a>
            <button class="btn btn--danger btn--sm" type="button" data-delete-gig="<?= waptrix_e($r['public_id']) ?>" data-title="<?= waptrix_e($r['title']) ?>">Delete</button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/components/footer.php'; ?>