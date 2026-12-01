<?php
// components/gig-form.php - the "create a gig" form (create.php) and the "edit your gig" form (edit.php).
// Needs: $categories (id, name, user_id) and $seller (name, mobile).
// Optional: $editGig = [id, title, category_id, description, packages[]] - when it is set the form is filled in for editing.
// The behaviour is in bin/index.js (create section).
$editGig = $editGig ?? null;
$isEdit = is_array($editGig);
// small helpers for filling the 5 package cards when editing
$pkField = function ($i, $key) use ($editGig) {
    $p = $editGig['packages'][$i] ?? null;
    if (!is_array($p)) {
        return '';
    }
    if ($key === 'price') {
        return rtrim(rtrim(number_format((float) $p['price'], 2, '.', ''), '0'), '.');
    }
    if ($key === 'days') {
        return (string) (int) $p['delivery'];
    }
    return implode("\n", (array) ($p['features'] ?? []));
};
?>
<?php
// biggest image the server accepts (15 MB, or the PHP limits of the host when they are smaller) - shown to the user and checked in bin/index.js
$maxImageMb = 15.0;
foreach (['upload_max_filesize', 'post_max_size'] as $iniKey) {
    $iniVal = trim((string) ini_get($iniKey));
    if ($iniVal === '') {
        continue;
    }
    $iniNum = (float) $iniVal;
    $iniUnit = strtolower(substr($iniVal, -1));
    $iniMb = $iniUnit === 'g' ? $iniNum * 1024 : ($iniUnit === 'k' ? $iniNum / 1024 : ($iniUnit === 'm' ? $iniNum : $iniNum / 1048576));
    if ($iniMb > 0) {
        $maxImageMb = min($maxImageMb, $iniMb);
    }
}
$maxImageMb = floor($maxImageMb * 10) / 10;
?>
<form class="gform" id="gigForm" data-max-image-mb="<?= waptrix_e($maxImageMb) ?>" novalidate>
  <h1><?= $isEdit ? 'Edit your gig' : 'Create a gig' ?></h1>
  <p class="gform__lead"><?= $isEdit ? 'Change anything you like and press Save changes. Only you can edit this gig.' : 'Tell buyers what you offer. They will contact you on WhatsApp.' ?></p>

  <section class="gsec">
    <h2>About you</h2>
    <div class="a-field">
      <label for="sellerName">Your name</label>
      <input class="a-input" id="sellerName" name="name" type="text" maxlength="50" autocomplete="name" required value="<?= waptrix_e($seller['name'] ?? '') ?>">
    </div>
    <div class="a-field">
      <label for="sellerMobile">Mobile number (WhatsApp)</label>
      <input class="a-input" id="sellerMobile" name="mobile" type="tel" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="077 123 4567" required value="<?= waptrix_e($seller['mobile'] ?? '') ?>">
      <span class="f-hint">A Sri Lankan mobile number that starts with +94 or 07 (070 - 078), for example +94 77 123 4567 or 077 123 4567. Orders are sent to this number on WhatsApp.</span>
    </div>
  </section>

  <section class="gsec">
    <h2>Your gig</h2>
    <div class="a-field">
      <label for="gigTitle">Title</label>
      <input class="a-input" id="gigTitle" name="title" type="text" maxlength="<?= (int) WAPTRIX_MAX_TITLE ?>" placeholder="I will design a modern logo" required value="<?= waptrix_e($editGig['title'] ?? '') ?>">
    </div>
    <div class="a-field">
      <label for="gigCategory">Category</label>
      <div class="cat-row">
        <select class="a-input" id="gigCategory" name="category_id" required>
          <option value="" disabled<?= $isEdit ? '' : ' selected' ?>>Select a category</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>"<?= !empty($c['user_id']) ? ' data-own="1"' : '' ?><?= ($isEdit && (int) $editGig['category_id'] === (int) $c['id']) ? ' selected' : '' ?>><?= waptrix_e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="cat-add" id="addCatBtn" aria-label="Add a category" title="Add a category">
          <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7z"/></svg>
        </button>
      </div>
      <span class="f-hint">Cannot find your category? Press + to add it.</span>
    </div>
    <div class="a-field">
      <label for="gigDescription">Description</label>
      <textarea class="a-input" id="gigDescription" name="description" rows="6" maxlength="<?= (int) WAPTRIX_MAX_DESCRIPTION ?>" required><?= waptrix_e($editGig['description'] ?? '') ?></textarea>
    </div>
  </section>

  <section class="gsec">
    <h2 id="imagesLabel">Images</h2>
    <div class="upload-box" id="uploadBox" role="button" tabindex="0" aria-labelledby="imagesLabel uploadText">
      <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.8"/><path d="m21 16-5-5-8 8"/></svg>
      <span id="uploadText">Upload images</span>
    </div>
    <input type="file" id="fileInput" accept="image/jpeg,image/png,image/gif,image/webp" multiple hidden>
    <div class="thumbs" id="thumbs" aria-live="polite"></div>
    <span class="f-hint">1 to <?= (int) WAPTRIX_MAX_IMAGES ?> images (JPG, PNG, WEBP, GIF), best in 16:9. Each image can be up to <?= waptrix_e($maxImageMb) ?> MB and is uploaded exactly as it is, in full quality (nothing is resized or compressed). The first image is the cover.</span>
  </section>

  <section class="gsec">
    <h2>Packages</h2>
    <p class="f-hint" style="margin:0 0 12px">Fill all <?= count(WAPTRIX_PACKAGE_NAMES) ?> packages. Write one feature on each line (up to <?= (int) WAPTRIX_MAX_FEATURES ?>).</p>
    <div class="pk-form">
      <?php foreach (WAPTRIX_PACKAGE_NAMES as $i => $pname): ?>
        <div class="pk-card" data-index="<?= $i ?>">
          <h3><?= waptrix_e($pname) ?></h3>
          <div class="a-field">
            <label for="price<?= $i ?>">Price (Rs.)</label>
            <input class="a-input" id="price<?= $i ?>" name="price<?= $i ?>" type="number" min="1" step="0.01" inputmode="decimal" required value="<?= waptrix_e($pkField($i, 'price')) ?>">
          </div>
          <div class="a-field">
            <label for="days<?= $i ?>">Delivery (days)</label>
            <input class="a-input" id="days<?= $i ?>" name="days<?= $i ?>" type="number" min="1" max="90" step="1" inputmode="numeric" required value="<?= waptrix_e($pkField($i, 'days')) ?>">
          </div>
          <div class="a-field">
            <label for="features<?= $i ?>">Features</label>
            <textarea class="a-input" id="features<?= $i ?>" name="features<?= $i ?>" rows="4" placeholder="1 concept&#10;1 revision&#10;PNG file" required><?= waptrix_e($pkField($i, 'features')) ?></textarea>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <p class="a-status" id="formStatus" role="status" aria-live="polite"></p>
  <div class="gform__actions">
    <?php if ($isEdit): ?>
    <button class="btn btn--danger" type="button" id="deleteGigBtn" data-delete-gig="<?= waptrix_e($editGig['id']) ?>" data-title="<?= waptrix_e($editGig['title']) ?>">Delete gig</button>
    <?php endif; ?>
    <a class="btn btn--ghost" href="<?= waptrix_e($basePath . ($isEdit ? 'my-gigs' : '')) ?>">Cancel</a>
    <button class="btn" type="submit" id="publishBtn"><?= $isEdit ? 'Save changes' : 'Publish' ?></button>
  </div>
</form>

<!-- "Add a category" pop up (opened with the + button next to the category list) -->
<div class="modal" id="catModal" hidden>
  <div class="modal__box" role="dialog" aria-modal="true" aria-labelledby="catModalTitle">
    <div class="modal__head">
      <h2 id="catModalTitle">Add a category</h2>
      <button type="button" class="modal__x" data-close-cat aria-label="Close">&times;</button>
    </div>
    <p class="f-hint">Cannot find your category in the list? Add it here. Only you can see and use the categories you add, and you can delete them at any time.</p>
    <div class="cat-new">
      <input class="a-input" id="catName" type="text" maxlength="<?= (int) WAPTRIX_MAX_CATEGORY_NAME ?>" placeholder="For example: Voice Over" autocomplete="off">
      <button type="button" class="btn" id="catAddBtn">Add</button>
    </div>
    <div class="a-status" id="catStatus" role="status" aria-live="polite"></div>
    <h3 class="modal__sub">Your categories</h3>
    <ul class="cat-list" id="catList"></ul>
    <div class="modal__foot"><button type="button" class="btn btn--ghost" data-close-cat>Done</button></div>
  </div>
</div>