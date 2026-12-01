<?php
// create.php - create a gig (URL: /Waptrix/create). Only for signed in people:
// anyone else is sent to the sign in page and comes back here after signing in.
require_once __DIR__ . '/apis/config.php';
waptrix_page_init();

if (!$isLoggedIn) {
    header('Location: ' . $basePath . 'sign-in?redirect=' . rawurlencode($basePath . 'create'));
    exit;
}

// normal categories + the ones this user added with the "+" button
$catStmt = $pdo->prepare('SELECT id, name, user_id FROM category WHERE user_id IS NULL OR user_id = :u ORDER BY name ASC');
$catStmt->execute([':u' => (int) $me['id']]);
$categories = $catStmt->fetchAll();
$stmt = $pdo->prepare('SELECT name, mobile FROM `user` WHERE id = :id LIMIT 1');
$stmt->execute([':id' => (int) $me['id']]);
$seller = $stmt->fetch() ?: ['name' => '', 'mobile' => ''];

$pageTitle = 'Create a gig';
$pageDescription = 'Publish your service on ' . WAPTRIX_SITE_NAME . '.';
$robots = 'noindex, nofollow';
require __DIR__ . '/components/header.php';
?>
<main id="main" class="gwrap" data-page="create" data-max-images="<?= (int) WAPTRIX_MAX_IMAGES ?>">
  <?php require __DIR__ . '/components/gig-form.php'; ?>
</main>
<?php require __DIR__ . '/components/footer.php'; ?>