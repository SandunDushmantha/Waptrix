<?php
/* =====================================================================
   apis/posts-api.php - creating a gig (POST, multipart/form-data, JSON answer)
   Only a signed in person (e-mail + code) can publish a gig.

   POST ?action=add_category     field: name           adds a category for the signed in user (shown only to that user)
   POST ?action=delete_category  field: id             deletes one of the user's own categories (its gigs move to "Other")
   POST ?action=upload_image     field: file           uploads ONE image exactly as it is (original quality, never resized or compressed).
                                 The image waits in upload/services/tmp until the gig is saved. Answer: path + token.
   POST ?action=create_post
        fields: name, mobile, title, category_id, description,
                packages (JSON text, 5 items), images (JSON list of the {p, t} answers of upload_image, 1 to 10)
   POST ?action=update_post      edit YOUR OWN gig. Same fields as create_post plus
                                 id (public id of the gig) and image_order (JSON list in the order the images must be shown:
                                 an old image path as text, or the {p, t} answer of upload_image for a new image)
   POST ?action=delete_post      field: id (public id)   deletes YOUR OWN gig and its image files
   ===================================================================== */

include_once __DIR__ . '/config.php';

waptrix_json_headers();

$action = $_GET['action'] ?? '';

try {
    $pdo = waptrix_connect();
} catch (PDOException $e) {
    waptrix_server_error($e);
}

function pp_text($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
}

// The signed in user (or a 401 answer).
function pp_user(PDO $pdo, $message)
{
    if (empty($_COOKIE[WAPTRIX_SESSION_NAME])) {
        waptrix_fail(401, $message);
    }
    waptrix_start_session();
    $user = waptrix_current_user($pdo);
    if (!$user) {
        waptrix_fail(401, $message);
    }
    return $user;
}

// Sri Lankan mobile numbers only. Accepted: +94 77 123 4567, 94771234567, 0094771234567, 077 123 4567 (070 - 078).
// Returns the number in the form 94771234567, or '' when it is not a Sri Lankan mobile number.
function pp_lk_mobile($raw)
{
    $s = preg_replace('/[\s\-().]+/', '', (string) $raw);
    if (preg_match('/^(?:\+94|0094|94|0)(7[0-8]\d{7})$/', $s, $m)) {
        return '94' . $m[1];
    }
    return '';
}

// Reads and checks the text fields that create_post and update_post share. Stops with a JSON error when something is wrong.
function pp_read_gig_fields(PDO $pdo, $userId)
{
    $name = waptrix_clean_line(pp_text('name'));
    if (waptrix_len($name) < 2 || waptrix_len($name) > 50 || !waptrix_valid_name($name)) {
        waptrix_fail(422, 'Please enter your name (letters only, up to 50 characters).');
    }
    $rawMobile = trim(pp_text('mobile'));
    if ($rawMobile === '') {
        waptrix_fail(422, 'Please enter your mobile number.');
    }
    $mobile = pp_lk_mobile($rawMobile);
    if ($mobile === '') {
        waptrix_fail(422, 'Invalid mobile number. Use a Sri Lankan mobile number that starts with +94 or 07 (070 to 078), for example +94 77 123 4567 or 077 123 4567.');
    }
    $title = waptrix_clean_line(pp_text('title'));
    if ($title === '') {
        waptrix_fail(422, 'Please enter a title.');
    }
    if (waptrix_len($title) > WAPTRIX_MAX_TITLE) {
        waptrix_fail(422, 'The title can be at most ' . WAPTRIX_MAX_TITLE . ' characters.');
    }
    $categoryId = (int) pp_text('category_id');
    // a normal category, or one this user added
    $cat = $pdo->prepare('SELECT COUNT(*) FROM category WHERE id = :id AND (user_id IS NULL OR user_id = :u)');
    $cat->execute([':id' => $categoryId, ':u' => $userId]);
    if ($categoryId <= 0 || !(int) $cat->fetchColumn()) {
        waptrix_fail(422, 'Please select a category.');
    }
    $description = waptrix_clean_text(pp_text('description'));
    if ($description === '') {
        waptrix_fail(422, 'Please write something in the description.');
    }
    if (waptrix_len($description) > WAPTRIX_MAX_DESCRIPTION) {
        waptrix_fail(422, 'The description is too long (max ' . WAPTRIX_MAX_DESCRIPTION . ' characters).');
    }
    $packages = waptrix_build_packages(pp_text('packages'));
    if (is_string($packages)) {
        waptrix_fail(422, $packages);
    }
    return ['name' => $name, 'mobile' => $mobile, 'title' => $title, 'category_id' => $categoryId,
            'description' => $description, 'packages' => $packages];
}

// Finds a gig by its public id and makes sure it belongs to this user. 404 = no such gig, 403 = somebody else's gig.
function pp_own_gig(PDO $pdo, $publicId, $userId)
{
    if (!waptrix_valid_public_id($publicId)) {
        waptrix_fail(404, 'Gig not found.');
    }
    $st = $pdo->prepare('SELECT id, public_id, user_id, images FROM services WHERE public_id = :p LIMIT 1');
    $st->execute([':p' => $publicId]);
    $gig = $st->fetch();
    if (!$gig) {
        waptrix_fail(404, 'Gig not found.');
    }
    if ((int) $gig['user_id'] !== (int) $userId) {
        waptrix_fail(403, 'You can only edit or delete your own gigs.');
    }
    return $gig;
}

// ---- images: every image is uploaded on its own and saved exactly as it was sent (no resizing, no compression) ----
const PP_MAX_IMAGE_BYTES = 15728640;            // 15 MB per image (the PHP limits of the host can be smaller - see pp_image_limit)
const PP_STAGE_DIR = 'upload/services/tmp';     // uploaded images wait here until the gig is saved

function pp_ini_bytes($v)
{
    $v = trim((string) $v);
    if ($v === '') {
        return 0;
    }
    $n = (float) $v;
    $u = strtolower(substr($v, -1));
    if ($u === 'g') {
        $n *= 1073741824;
    } elseif ($u === 'm') {
        $n *= 1048576;
    } elseif ($u === 'k') {
        $n *= 1024;
    }
    return (int) $n;
}

// The biggest image the server accepts: our limit, or the PHP limits of the host when they are smaller.
function pp_image_limit()
{
    $limit = PP_MAX_IMAGE_BYTES;
    foreach (['upload_max_filesize', 'post_max_size'] as $key) {
        $b = pp_ini_bytes(ini_get($key));
        if ($b > 0) {
            $limit = min($limit, $b);
        }
    }
    return $limit;
}

function pp_mb($bytes)
{
    return rtrim(rtrim(number_format($bytes / 1048576, 1, '.', ''), '0'), '.');
}

function pp_root()
{
    list($root) = waptrix_detect_paths();
    return rtrim($root, '/');
}

// Proof that an image in the staging folder was uploaded by this user (so nobody can use somebody else's file).
function pp_stage_token($userId, $rel)
{
    return hash_hmac('sha256', (int) $userId . '|' . $rel, WAPTRIX_OTP_SECRET);
}

// Moves uploaded (staged) images into upload/services and returns their final paths in the same order.
// $items = list of ['p' => path, 't' => token] (the answers of upload_image). Stops with an error when one is not valid.
function pp_take_staged($items, $userId)
{
    $root = pp_root();
    $moved = [];
    foreach ((array) $items as $it) {
        $p = is_array($it) ? (string) ($it['p'] ?? '') : '';
        $t = is_array($it) ? (string) ($it['t'] ?? '') : '';
        $okName = preg_match('~^' . preg_quote(PP_STAGE_DIR, '~') . '/u' . (int) $userId . '-[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\.(jpg|png|gif|webp)$~', $p) === 1;
        if (!$okName || !hash_equals(pp_stage_token($userId, $p), $t) || !is_file($root . '/' . $p)) {
            foreach ($moved as $m) {
                waptrix_delete_upload($m);
            }
            waptrix_fail(422, 'An image was not uploaded correctly. Please remove it and add it again.');
        }
        $dest = WAPTRIX_UPLOAD_DIR . '/' . basename($p);
        if (!@rename($root . '/' . $p, $root . '/' . $dest)) {
            foreach ($moved as $m) {
                waptrix_delete_upload($m);
            }
            waptrix_fail(500, 'An image could not be saved. Check the folder permissions of ' . WAPTRIX_UPLOAD_DIR . '.');
        }
        $moved[] = $dest;
    }
    return $moved;
}

try {
    waptrix_require_method('POST');
    waptrix_check_origin();

    switch ($action) {

        case 'create_post':
            // 1) must be signed in
            if (empty($_COOKIE[WAPTRIX_SESSION_NAME])) {
                waptrix_fail(401, 'Please sign in to publish a gig.');
            }
            waptrix_start_session();
            $user = waptrix_current_user($pdo);
            if (!$user) {
                waptrix_fail(401, 'Please sign in to publish a gig.');
            }
            $userId = (int) $user['id'];
            waptrix_guard_post_size();

            // 2) validate the text fields (name, Sri Lankan mobile, title, category, description, packages)
            $f = pp_read_gig_fields($pdo, $userId);
            $name = $f['name']; $mobile = $f['mobile']; $title = $f['title'];
            $categoryId = $f['category_id']; $description = $f['description']; $packages = $f['packages'];

            // 3) not too many gigs in one hour
            $recent = $pdo->prepare('SELECT COUNT(*) FROM services WHERE user_id = :u AND created_at > (NOW() - INTERVAL 1 HOUR)');
            $recent->execute([':u' => $userId]);
            if ((int) $recent->fetchColumn() >= WAPTRIX_MAX_GIGS_PER_HOUR) {
                waptrix_fail(429, 'You are publishing too quickly. Please try again later.');
            }

            // 4) images (at least one). Each image was uploaded on its own with upload_image (original quality).
            $staged = json_decode(pp_text('images'), true);
            if (is_array($staged) && $staged) {
                if (count($staged) > WAPTRIX_MAX_IMAGES) {
                    waptrix_fail(422, 'You can upload at most ' . WAPTRIX_MAX_IMAGES . ' images.');
                }
                $paths = pp_take_staged($staged, $userId);
            } else {
                try {                                   // older way: the files are sent together with the form
                    $paths = waptrix_store_gig_images($_FILES);
                } catch (RuntimeException $e) {
                    waptrix_fail(422, $e->getMessage());
                }
            }
            if (!$paths) {
                waptrix_fail(422, 'Please add at least one image.');
            }

            // 5) save: seller details + the gig
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE `user` SET name = :n, mobile = :m WHERE id = :id')
                    ->execute([':n' => $name, ':m' => $mobile, ':id' => $userId]);
                $publicId = waptrix_new_public_id($pdo);   // the id shown in the address: /gig/k7m2x9qp4a
                $pdo->prepare(
                    'INSERT INTO services (public_id, title, category_id, description, user_id, images, packages)
                     VALUES (:pid, :t, :c, :d, :u, :i, :p)'
                )->execute([
                    ':pid' => $publicId,
                    ':t' => $title,
                    ':c' => $categoryId,
                    ':d' => $description,
                    ':u' => $userId,
                    ':i' => json_encode($paths, JSON_UNESCAPED_SLASHES),
                    ':p' => json_encode($packages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($paths as $p) {
                    waptrix_delete_upload($p);
                }
                throw $e;
            }
            waptrix_ok(['id' => $publicId, 'url' => waptrix_abs_url('gig/' . $publicId)], 'Your gig is published.', 201);
            break;

        case 'upload_image':
            // ONE image per request, saved exactly as it was sent (original quality). It waits in upload/services/tmp until the gig is saved.
            $user = pp_user($pdo, 'Please sign in to upload images.');
            $userId = (int) $user['id'];
            $limit = pp_image_limit();
            $tooBig = 'This image is too big. The server accepts images up to ' . pp_mb($limit) . ' MB each.';
            if (empty($_FILES['file']) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                waptrix_fail(413, $tooBig);            // PHP dropped the whole upload because it is over the limit of the host
            }
            $file = $_FILES['file'] ?? null;
            if (!is_array($file) || is_array($file['name'] ?? null)) {
                waptrix_fail(422, 'No image was received. Please choose an image.');
            }
            if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                waptrix_fail(413, $tooBig);
            }
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                waptrix_fail(422, 'The image could not be uploaded. Please try again.');
            }
            if ((int) $file['size'] <= 0 || (int) $file['size'] > $limit) {
                waptrix_fail(413, $tooBig);
            }
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            $info = @getimagesize($file['tmp_name']);
            if (!$info || !isset($types[$info['mime'] ?? ''])) {
                waptrix_fail(422, 'Only JPG, PNG, WEBP or GIF images are allowed.');
            }
            if ($info[0] > 20000 || $info[1] > 20000) {
                waptrix_fail(422, 'This image is too large (more than 20000 pixels wide or high).');
            }
            $dir = pp_root() . '/' . PP_STAGE_DIR;
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
                waptrix_fail(500, 'The image folder could not be created. Check the folder permissions of ' . WAPTRIX_UPLOAD_DIR . '.');
            }
            if (!is_writable($dir)) {
                waptrix_fail(500, 'The image folder is not writable. Set the permission of ' . WAPTRIX_UPLOAD_DIR . ' to 755 or 775.');
            }
            // clean up: waiting images that were never used (older than 24 hours); at most 40 waiting images per user
            $waiting = 0;
            foreach ((array) glob($dir . '/u*-*') as $old) {
                if (!is_file($old)) {
                    continue;
                }
                if (filemtime($old) < time() - 86400) {
                    @unlink($old);
                } elseif (strpos(basename($old), 'u' . $userId . '-') === 0) {
                    $waiting++;
                }
            }
            if ($waiting >= 40) {
                waptrix_fail(429, 'Too many images are waiting. Publish your gig or try again later.');
            }
            $name = 'u' . $userId . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $types[$info['mime']];
            if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
                waptrix_fail(500, 'The image could not be saved. Check the folder permissions of ' . WAPTRIX_UPLOAD_DIR . '.');
            }
            @chmod($dir . '/' . $name, 0644);
            $rel = PP_STAGE_DIR . '/' . $name;
            waptrix_ok(['path' => $rel, 'token' => pp_stage_token($userId, $rel), 'size' => (int) $file['size'], 'width' => (int) $info[0], 'height' => (int) $info[1]], 'Image uploaded.', 201);
            break;

        case 'update_post':
            // edit one of YOUR OWN gigs
            $user = pp_user($pdo, 'Please sign in to edit your gig.');
            $userId = (int) $user['id'];
            waptrix_guard_post_size();
            $gig = pp_own_gig($pdo, pp_text('id'), $userId);
            $f = pp_read_gig_fields($pdo, $userId);

            // images: the final list is built from image_order (old image paths + the answers of upload_image for new images)
            $oldImages = waptrix_decode_images($gig['images']);
            $order = json_decode(pp_text('image_order'), true);
            if (!is_array($order)) {
                $order = [];
            }
            $stagedItems = array_values(array_filter($order, 'is_array'));
            $wanted = count($stagedItems) + count(array_filter($order, 'is_string'));
            if ($wanted > WAPTRIX_MAX_IMAGES) {
                waptrix_fail(422, 'You can upload at most ' . WAPTRIX_MAX_IMAGES . ' images.');
            }
            $newPaths = pp_take_staged($stagedItems, $userId);                         // new images, in the same order
            $final = [];
            $si = 0;
            foreach ($order as $tok) {
                if (is_array($tok)) {                                                  // a newly uploaded image
                    $final[] = $newPaths[$si++];
                } elseif (is_string($tok) && in_array($tok, $oldImages, true) && !in_array($tok, $final, true)) {   // an old image that is kept
                    $final[] = $tok;
                }
            }
            if (!$final) {
                foreach ($newPaths as $np) {
                    waptrix_delete_upload($np);
                }
                waptrix_fail(422, 'Please add at least one image.');
            }

            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE `user` SET name = :n, mobile = :m WHERE id = :id')
                    ->execute([':n' => $f['name'], ':m' => $f['mobile'], ':id' => $userId]);
                $pdo->prepare(
                    'UPDATE services SET title = :t, category_id = :c, description = :d, images = :i, packages = :p
                     WHERE id = :id AND user_id = :u'
                )->execute([
                    ':t' => $f['title'],
                    ':c' => $f['category_id'],
                    ':d' => $f['description'],
                    ':i' => json_encode($final, JSON_UNESCAPED_SLASHES),
                    ':p' => json_encode($f['packages'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ':id' => (int) $gig['id'],
                    ':u' => $userId,
                ]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($newPaths as $np) {
                    waptrix_delete_upload($np);
                }
                throw $e;
            }
            foreach (array_diff($oldImages, $final) as $gone) {                         // images the user removed
                waptrix_delete_upload($gone);
            }
            waptrix_ok(['id' => $gig['public_id'], 'url' => waptrix_abs_url('gig/' . $gig['public_id'])], 'Your gig was updated.');
            break;

        case 'delete_post':
            // delete one of YOUR OWN gigs
            $user = pp_user($pdo, 'Please sign in to delete your gig.');
            $userId = (int) $user['id'];
            $gig = pp_own_gig($pdo, pp_text('id'), $userId);
            $del = $pdo->prepare('DELETE FROM services WHERE id = :id AND user_id = :u');
            $del->execute([':id' => (int) $gig['id'], ':u' => $userId]);
            if ($del->rowCount() < 1) {
                waptrix_fail(404, 'Gig not found.');
            }
            foreach (waptrix_decode_images($gig['images']) as $img) {                   // remove its image files too
                waptrix_delete_upload($img);
            }
            waptrix_ok(['id' => $gig['public_id']], 'Your gig was deleted.');
            break;

        case 'add_category':
            $user = pp_user($pdo, 'Please sign in to add a category.');
            $userId = (int) $user['id'];
            $catName = waptrix_clean_line(pp_text('name'));
            if (waptrix_len($catName) < 2 || waptrix_len($catName) > WAPTRIX_MAX_CATEGORY_NAME
                || !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} &\-.,\'\/()+]*$/u', $catName)) {
                waptrix_fail(422, 'Enter a category name of 2 to ' . WAPTRIX_MAX_CATEGORY_NAME . ' characters (letters and numbers).');
            }
            // already in the list (a normal one, or one of yours)? then just use it
            $find = $pdo->prepare('SELECT id, name, user_id FROM category WHERE name = :n AND (user_id IS NULL OR user_id = :u) LIMIT 1');
            $find->execute([':n' => $catName, ':u' => $userId]);
            $row = $find->fetch();
            if ($row) {
                waptrix_ok(['id' => (int) $row['id'], 'name' => $row['name'], 'own' => $row['user_id'] !== null, 'existing' => true],
                    'That category is already in the list.');
            }
            $count = $pdo->prepare('SELECT COUNT(*) FROM category WHERE user_id = :u');
            $count->execute([':u' => $userId]);
            if ((int) $count->fetchColumn() >= WAPTRIX_MAX_CUSTOM_CATEGORIES) {
                waptrix_fail(422, 'You can add up to ' . WAPTRIX_MAX_CUSTOM_CATEGORIES . ' categories. Delete one you do not need first.');
            }
            try {
                $ins = $pdo->prepare('INSERT INTO category (name, user_id) VALUES (:n, :u)');
                $ins->execute([':n' => $catName, ':u' => $userId]);
                $newId = (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $find->execute([':n' => $catName, ':u' => $userId]);   // added at the same moment: use that one
                $row = $find->fetch();
                if (!$row) {
                    throw $e;
                }
                waptrix_ok(['id' => (int) $row['id'], 'name' => $row['name'], 'own' => $row['user_id'] !== null, 'existing' => true],
                    'That category is already in the list.');
            }
            waptrix_ok(['id' => $newId, 'name' => $catName, 'own' => true, 'existing' => false], 'Category added.', 201);
            break;

        case 'delete_category':
            $user = pp_user($pdo, 'Please sign in to delete a category.');
            $userId = (int) $user['id'];
            $catId = (int) pp_text('id');
            $own = $pdo->prepare('SELECT id, name FROM category WHERE id = :id AND user_id = :u LIMIT 1');
            $own->execute([':id' => $catId, ':u' => $userId]);
            if (!$own->fetch()) {
                waptrix_fail(404, 'You can only delete categories that you added.');
            }
            $pdo->beginTransaction();
            try {
                // gigs in this category move to the normal "Other" category (created when missing)
                $oth = $pdo->query("SELECT id FROM category WHERE name = 'Other' AND user_id IS NULL ORDER BY id LIMIT 1");
                $otherId = (int) $oth->fetchColumn();
                if ($otherId <= 0) {
                    $pdo->exec("INSERT INTO category (name, user_id) VALUES ('Other', NULL)");
                    $otherId = (int) $pdo->lastInsertId();
                }
                $mv = $pdo->prepare('UPDATE services SET category_id = :o WHERE category_id = :id');
                $mv->execute([':o' => $otherId, ':id' => $catId]);
                $moved = $mv->rowCount();
                $del = $pdo->prepare('DELETE FROM category WHERE id = :id AND user_id = :u');
                $del->execute([':id' => $catId, ':u' => $userId]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            waptrix_ok(['id' => $catId, 'moved' => (int) $moved, 'other' => ['id' => $otherId, 'name' => 'Other']], 'Category deleted.');
            break;

        default:
            waptrix_fail(400, 'Invalid action.');
    }
} catch (Throwable $e) {
    waptrix_server_error($e);
}