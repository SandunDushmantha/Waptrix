<?php
// edit.php - edit one of YOUR OWN gigs (URL: /Waptrix/edit/k7m2x9qp4a - the .htaccess sends it here as edit.php?id=k7m2x9qp4a).
// Not signed in: sent to the sign in page and back. Somebody else's gig: a "not allowed" page (the server checks it again when saving).
require_once __DIR__ . '/apis/config.php';
waptrix_page_init();

$pid = (isset($_GET['id']) && waptrix_valid_public_id($_GET['id'])) ? $_GET['id'] : '';

if (!$isLoggedIn) {
    $back = $pid !== '' ? 'edit/' . $pid : 'my-gigs';
    header('Location: ' . $basePath . 'sign-in?redirect=' . rawurlencode($basePath . $back));
    exit;
}

$gig = false;
if ($pid !== '') {
    $stmt = $pdo->prepare('SELECT public_id, user_id, title, category_id, description, images, packages FROM services WHERE public_id = :p LIMIT 1');
    $stmt->execute([':p' => $pid]);
    $gig = $stmt->fetch();
}

$robots = 'noindex, nofollow';
$state = 'ok';
if (!$gig) {
    $state = 'missing';
    http_response_code(404);
    $pageTitle = 'Gig not found';
} elseif ((int) $gig['user_id'] !== (int) $me['id']) {
    $state = 'denied';
    http_response_code(403);
    $pageTitle = 'Not allowed';
} else {
    $pageTitle = 'Edit your gig';
    $pageDescription = 'Edit your gig on ' . WAPTRIX_SITE_NAME . '.';

    // normal categories + the ones this user added
    $catStmt = $pdo->prepare('SELECT id, name, user_id FROM category WHERE user_id IS NULL OR user_id = :u ORDER BY name ASC');
    $catStmt->execute([':u' => (int) $me['id']]);
    $categories = $catStmt->fetchAll();
    $sellerStmt = $pdo->prepare('SELECT name, mobile FROM `user` WHERE id = :id LIMIT 1');
    $sellerStmt->execute([':id' => (int) $me['id']]);
    $seller = $sellerStmt->fetch() ?: ['name' => '', 'mobile' => ''];

    $images = waptrix_decode_images($gig['images']);
    $editGig = [
        'id'          => $gig['public_id'],
        'title'       => $gig['title'],
        'category_id' => (int) $gig['category_id'],
        'description' => $gig['description'],
        'packages'    => waptrix_decode_packages($gig['packages']),
    ];
}
require __DIR__ . '/components/header.php';
?>
<?php if ($state === 'ok'): ?>
<main id="main" class="gwrap" data-page="create" data-mode="edit" data-gig-id="<?= waptrix_e($gig['public_id']) ?>"
      data-max-images="<?= (int) WAPTRIX_MAX_IMAGES ?>" data-images="<?= waptrix_e(json_encode($images, JSON_UNESCAPED_SLASHES)) ?>">
  <?php require __DIR__ . '/components/gig-form.php'; ?>
</main>
<?php else: ?>
<main id="main" class="wrap">
  <div class="state">
    <h2><?= $state === 'missing' ? 'Gig not found' : 'You can only edit your own gigs' ?></h2>
    <p><?= $state === 'missing' ? 'This gig may have been removed or the link is wrong.' : 'This gig belongs to another person, so you cannot edit or delete it.' ?></p>
    <p><a class="btn" href="<?= waptrix_e($basePath . 'my-gigs') ?>">Go to my gigs</a></p>
  </div>
</main>
<?php endif; ?>
<?php require __DIR__ . '/components/footer.php'; ?>