<?php
/* =====================================================================
   apis/config.php - Waptrix shared config
   1. Database connection settings  (edit the 4 lines below)
   2. Site constants
   3. JSON response helpers, images / packages arrays (stored as JSON)
   4. Page helpers (paths, urls, sign in session, page init)
   ===================================================================== */

if (defined('WAPTRIX_CONFIG_LOADED')) {
    return;
}
define('WAPTRIX_CONFIG_LOADED', true);

/* ---------------------------------------------------------------------
   1. DATABASE CONNECTION  (XAMPP defaults)
   --------------------------------------------------------------------- */
$db_host = 'sql302.infinityfree.com';
$db_name = 'if0_43225243_waptrix';   // the database created by schema.sql
$db_user = 'if0_43225243';
$db_pass = 'pM95WXXZanffw';             // XAMPP: empty password


$dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
 
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
 
function waptrix_connect()
{
    return new PDO($GLOBALS['dsn'], $GLOBALS['db_user'], $GLOBALS['db_pass'], $GLOBALS['options']);
}
 
/* ---------------------------------------------------------------------
   2. SITE CONSTANTS
   --------------------------------------------------------------------- */
const WAPTRIX_SITE_NAME        = 'Waptrix';
const WAPTRIX_SITE_WORDMARK    = WAPTRIX_SITE_NAME . '.';
const WAPTRIX_SITE_TAGLINE     = 'Find the right freelance service, right away';
const WAPTRIX_SITE_DESCRIPTION = 'Hire talented freelancers for logos, websites, videos and more. Order in a tap on WhatsApp.';
const WAPTRIX_SITE_LANG        = 'en';
const WAPTRIX_SITE_LOGO        = 'favicon.svg';
const WAPTRIX_SITE_URL         = '';   // optional fixed public URL, e.g. 'https://example.com/Waptrix/'. Empty = detect automatically.
const WAPTRIX_CURRENCY         = 'LKR';
 
/* ---- creating a gig ---- */
const WAPTRIX_MAX_TITLE         = 100;
const WAPTRIX_MAX_DESCRIPTION   = 3000;
const WAPTRIX_MAX_IMAGES        = 10;
const WAPTRIX_MAX_IMAGE_BYTES   = 5242880;   // 5 MB per image (the browser already makes them smaller)
const WAPTRIX_MAX_POST_BYTES    = 41943040;  // 40 MB for the whole form (keep below upload_max_filesize / post_max_size)
const WAPTRIX_MAX_FEATURES      = 6;
const WAPTRIX_MAX_GIGS_PER_HOUR = 5;
const WAPTRIX_PUBLIC_ID_LENGTH  = 10;     // length of the public id of a gig (the part after /gig/ in the address)
const WAPTRIX_MAX_CATEGORY_NAME = 40;     // characters, for a category a user adds with the "+" button
const WAPTRIX_MAX_CUSTOM_CATEGORIES = 15; // how many categories one user can add
const WAPTRIX_UPLOAD_DIR        = 'upload/services';   // image folder, relative to the project root
const WAPTRIX_PACKAGE_NAMES     = ['Basic', 'Standard', 'Advanced', 'Premier', 'Ultimate'];
 
/* ---- sign in (email + one time code) ---- */
// TEMPORARY DEMO CODE: while apis/account-api.php is in demo mode, every e-mail signs in with this code.
// Anyone who knows it can sign in as any e-mail address, so switch the demo mode off before the site goes public.
const WAPTRIX_DEMO_CODE = '000000';
const WAPTRIX_DEBUG                = false;   // true = show the real mail error in the sign in page (only while setting up)
const WAPTRIX_OTP_SECRET           = 'e9cfd3142ca17ec4e9a9a98b86ad610ebe9d44d3a8baeb15';
const WAPTRIX_OTP_LENGTH           = 6;
const WAPTRIX_OTP_EXPIRY_MINUTES   = 10;
const WAPTRIX_OTP_MAX_ATTEMPTS     = 5;       // wrong tries allowed for one code
const WAPTRIX_OTP_COOLDOWN_SECONDS = 60;      // wait before a new code can be requested
const WAPTRIX_OTP_MAX_PER_HOUR     = 5;       // codes per email per hour
const WAPTRIX_OTP_MAX_PER_IP_HOUR  = 20;      // codes per IP address per hour
const WAPTRIX_SESSION_NAME         = 'waptrix_sid';
const WAPTRIX_SESSION_SECONDS      = 2592000; // stay signed in for 30 days
 
/* ---------------------------------------------------------------------
   3. JSON RESPONSES + ARRAYS
   --------------------------------------------------------------------- */
function waptrix_json_headers()
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Content-Type-Options: nosniff');
    }
}
 
function waptrix_respond($code, array $payload)
{
    waptrix_json_headers();
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
 
function waptrix_ok(array $data = [], $message = '', $code = 200)
{
    $payload = ['status' => 'success', 'data' => $data];
    if ($message !== '') {
        $payload['message'] = $message;
    }
    waptrix_respond($code, $payload);
}
 
function waptrix_fail($code, $message, array $extra = [])
{
    waptrix_respond($code, array_merge(['status' => 'error', 'message' => $message], $extra));
}
 
function waptrix_server_error($e)
{
    error_log('[waptrix] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    waptrix_fail(500, 'Something went wrong on our side. Please try again.');
}
 
function waptrix_require_method($method)
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        header('Allow: ' . $method);
        waptrix_fail(405, 'Method not allowed.');
    }
}
 
function waptrix_decode_images($raw)
{
    if (empty($raw)) {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return array_values(array_filter($decoded, 'is_string'));
    }
    return [];
}
 
function waptrix_decode_packages($raw)
{
    if (empty($raw)) {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        return [];
    }
    $out = [];
    foreach ($decoded as $p) {
        if (!is_array($p) || empty($p['name']) || !isset($p['price']) || !is_numeric($p['price'])) {
            continue;
        }
        $features = [];
        if (isset($p['features']) && is_array($p['features'])) {
            $features = array_values(array_filter(array_map('trim', array_filter($p['features'], 'is_string')), 'strlen'));
        }
        $out[] = [
            'name'     => (string) $p['name'],
            'key'      => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $p['name'])), '-'),
            'price'    => (float) $p['price'],
            'delivery' => isset($p['delivery']) ? (string) $p['delivery'] : '',
            'features' => $features,
        ];
    }
    return $out;
}
 
function waptrix_min_price(array $packages)
{
    return $packages ? min(array_column($packages, 'price')) : null;
}
 
function waptrix_money($amount)
{
    return 'Rs. ' . number_format((float) $amount, 2);
}
 
/* ---------- services (gigs) ---------- */
function waptrix_service_select_sql()
{
    return 'SELECT s.id, s.public_id, s.title, s.category_id, s.description, s.created_at, s.images, s.packages,
                   c.name AS category, u.name AS seller_name
            FROM services s
            JOIN category c ON c.id = s.category_id
            JOIN `user` u ON u.id = s.user_id';
}
 
// Public id of a gig: 10 lowercase letters / numbers, for example k7m2x9qp4a. This (not the database id) is shown in the address.
function waptrix_valid_public_id($value)
{
    return is_string($value) && preg_match('/^[a-z0-9]{' . WAPTRIX_PUBLIC_ID_LENGTH . '}$/', $value) === 1;
}
 
// A new random public id that no gig uses yet.
function waptrix_new_public_id(PDO $pdo)
{
    $alphabet = '23456789abcdefghjkmnpqrstuvwxyz';   // no 0 o 1 l i, so it is easy to read and type
    $max = strlen($alphabet) - 1;
    $check = $pdo->prepare('SELECT 1 FROM services WHERE public_id = :p LIMIT 1');
    for ($try = 0; $try < 20; $try++) {
        $id = '';
        for ($i = 0; $i < WAPTRIX_PUBLIC_ID_LENGTH; $i++) {
            $id .= $alphabet[random_int(0, $max)];
        }
        $check->execute([':p' => $id]);
        if (!$check->fetchColumn()) {
            return $id;
        }
    }
    throw new RuntimeException('Could not create a public id.');
}
 
// Finds a gig by its public id (returns the row, or false).
function waptrix_find_service(PDO $pdo, $publicId)
{
    if (!waptrix_valid_public_id($publicId)) {
        return false;
    }
    $stmt = $pdo->prepare(waptrix_service_select_sql() . ' WHERE s.public_id = :p LIMIT 1');
    $stmt->execute([':p' => $publicId]);
    return $stmt->fetch();
}
 
function waptrix_shape_card(array $row)
{
    $images = waptrix_decode_images($row['images'] ?? null);
    return [
        'id'          => $row['public_id'],   // public id (the database id is never sent to the browser)
        'title'       => $row['title'],
        'category'    => $row['category'],
        'seller_name' => $row['seller_name'],
        'thumb'       => $images[0] ?? null,
        'from_price'  => waptrix_min_price(waptrix_decode_packages($row['packages'] ?? null)),
        'created_at'  => $row['created_at'],
    ];
}
 
function waptrix_shape_full(array $row)
{
    $card = waptrix_shape_card($row);
    $card['description'] = $row['description'];
    $card['category_id'] = (int) $row['category_id'];
    $card['images']      = waptrix_decode_images($row['images'] ?? null);
    $card['packages']    = waptrix_decode_packages($row['packages'] ?? null);
    return $card;
}
 
/* ---------------------------------------------------------------------
   4. PAGE HELPERS
   --------------------------------------------------------------------- */
function waptrix_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
 
function waptrix_cut($text, $length)
{
    return function_exists('mb_substr') ? mb_substr($text, 0, $length) : substr($text, 0, $length);
}
 
function waptrix_excerpt($text, $length = 160)
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
    if (strlen($text) <= $length) {
        return $text;
    }
    return rtrim(waptrix_cut($text, $length - 1), " \t.,;:-") . '…';
}
 
function waptrix_detect_paths()
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $projectRoot = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $basePath = '/';
 
    // Method 1 (most reliable, works on XAMPP and shared hosting): compare the script URL with the script file
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptFile = str_replace('\\', '/', (string) realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    if ($scriptName !== '' && $scriptFile !== '' && $projectRoot !== '' && strpos($scriptFile, $projectRoot . '/') === 0) {
        $rel = substr($scriptFile, strlen($projectRoot) + 1);       // e.g. "account/sign-in.php" or "gig.php"
        $len = strlen($rel);
        if ($len > 0 && substr($scriptName, -$len) === $rel) {
            $base = substr($scriptName, 0, strlen($scriptName) - $len);   // e.g. "/Waptrix/" or "/"
            $basePath = '/' . trim($base, '/') . '/';
            $basePath = $basePath === '//' ? '/' : $basePath;
            return $cache = [$projectRoot, $basePath];
        }
    }
 
    // Method 2 (fallback): compare the project folder with the document root
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($projectRoot !== '' && $docRoot !== '' && stripos($projectRoot, $docRoot) === 0) {
        $rel = trim(substr($projectRoot, strlen($docRoot)), '/');
        $basePath = $rel === '' ? '/' : '/' . $rel . '/';
    }
    return $cache = [$projectRoot, $basePath];
}
 
function waptrix_origin()
{
    if (WAPTRIX_SITE_URL !== '') {
        $p = parse_url(WAPTRIX_SITE_URL);
        if (!empty($p['scheme']) && !empty($p['host'])) {
            return $p['scheme'] . '://' . $p['host'] . (!empty($p['port']) ? ':' . $p['port'] : '');
        }
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $host = (string) ($_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost'));
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host);
    return ($https ? 'https' : 'http') . '://' . $host;
}
 
function waptrix_abs_url($path = '')
{
    list(, $basePath) = waptrix_detect_paths();
    $path = (string) $path;
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    if (WAPTRIX_SITE_URL !== '') {
        return rtrim(WAPTRIX_SITE_URL, '/') . '/' . ltrim($path, '/');
    }
    return waptrix_origin() . $basePath . ltrim($path, '/');
}
 
function waptrix_asset($path)
{
    global $basePath;
    $full = __DIR__ . '/../' . $path;
    $v = is_file($full) ? filemtime($full) : time();
    return waptrix_e($basePath . $path . '?v=' . $v);
}
 
/* ---------- sign in helpers ---------- */
function waptrix_is_https()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}
 
function waptrix_start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    list(, $bp) = waptrix_detect_paths();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) WAPTRIX_SESSION_SECONDS);
    session_name(WAPTRIX_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => WAPTRIX_SESSION_SECONDS,
        'path'     => $bp,
        'secure'   => waptrix_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
 
// Returns ['id' => .., 'name' => .., 'email' => ..] (a row of the `user` table) of the signed in person, or null.
function waptrix_current_user(PDO $pdo)
{
    $row = null;
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT id, name, email FROM `user` WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);
        $row = $stmt->fetch() ?: null;
    }
    session_write_close();
    return $row;
}
 
// Only allow redirects to a path inside this site (blocks open redirects).
function waptrix_safe_redirect($value)
{
    global $basePath;
    $value = is_string($value) ? trim($value) : '';
    if ($value === ''
        || strpos($value, $basePath) !== 0
        || preg_match('/[\\\x00-\x1F\x7F]/', $value)
        || strpos($value, '//') === 0) {
        return $basePath;
    }
    return $value;
}
 
function waptrix_client_ip()
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}
 
function waptrix_json_input()
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}
 
// POST requests must come from this site (blocks cross-site form posts).
function waptrix_check_origin()
{
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
        waptrix_fail(403, 'Request blocked.');
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $host = parse_url($origin, PHP_URL_HOST);
        $port = parse_url($origin, PHP_URL_PORT);
        $o = $host . ($port ? ':' . $port : '');
        if (strcasecmp($o, (string) ($_SERVER['HTTP_HOST'] ?? '')) !== 0) {
            waptrix_fail(403, 'Request blocked.');
        }
    }
}
 
// Every page calls this first: finds the base path (/Waptrix/), connects to the database
// and loads the signed in person ($me / $isLoggedIn) when there is a sign in cookie.
function waptrix_page_init()
{
    global $pdo, $basePath, $projectRoot, $me, $isLoggedIn;
 
    if (defined('WAPTRIX_INIT')) {
        return;
    }
    define('WAPTRIX_INIT', true);
 
    list($projectRoot, $basePath) = waptrix_detect_paths();
 
    try {
        $pdo = waptrix_connect();
    } catch (PDOException $e) {
        error_log('[waptrix] DB connection failed: ' . $e->getMessage());
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Waptrix is temporarily unavailable. Please try again in a moment.';
        exit;
    }
 
    $me = null;
    if (!empty($_COOKIE[WAPTRIX_SESSION_NAME])) {
        try {
            waptrix_start_session();
            $me = waptrix_current_user($pdo);
        } catch (Throwable $e) {
            error_log('[waptrix] session: ' . $e->getMessage());
            $me = null;
        }
    }
    $isLoggedIn = $me !== null;
}
 
/* ---------------------------------------------------------------------
   5. CREATE-A-GIG HELPERS (used by apis/posts-api.php)
   --------------------------------------------------------------------- */
function waptrix_len($text)
{
    return function_exists('mb_strlen') ? mb_strlen((string) $text, 'UTF-8') : strlen((string) $text);
}
 
// One line of text: no control characters, single spaces.
function waptrix_clean_line($text)
{
    $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $text);
    return trim(preg_replace('/\s+/u', ' ', (string) $text));
}
 
// Many lines of text: keeps line breaks, removes control characters.
function waptrix_clean_text($text)
{
    $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
    $text = preg_replace('/[^\P{C}\n]+/u', '', $text);
    $text = preg_replace("/\n{3,}/", "\n\n", (string) $text);
    return trim((string) $text);
}
 
function waptrix_valid_name($name)
{
    return (bool) preg_match('/^[\p{L}\p{M}][\p{L}\p{M} .\'\-]*$/u', (string) $name);
}
 
// WhatsApp number -> digits only with country code. 0771234567 is treated as a Sri Lankan number (94771234567).
function waptrix_normalize_mobile($raw)
{
    $digits = preg_replace('/\D+/', '', (string) $raw);
    if (strpos($digits, '00') === 0) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) === 10 && $digits[0] === '0') {
        $digits = '94' . substr($digits, 1);
    }
    return (strlen($digits) >= 9 && strlen($digits) <= 15) ? $digits : '';
}
 
function waptrix_guard_post_size()
{
    $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($len > WAPTRIX_MAX_POST_BYTES || (empty($_POST) && empty($_FILES) && $len > 0)) {
        waptrix_fail(413, 'The upload is too big. Use fewer or smaller images.');
    }
}
 
// Reads the "packages" JSON sent by the form and returns the clean array, or an error message (string).
function waptrix_build_packages($json)
{
    $in = json_decode((string) $json, true);
    $names = WAPTRIX_PACKAGE_NAMES;
    if (!is_array($in) || count($in) !== count($names)) {
        return 'Please fill all ' . count($names) . ' packages.';
    }
    $out = [];
    foreach ($names as $i => $name) {
        $p = $in[$i] ?? null;
        if (!is_array($p)) {
            return "Please fill the $name package.";
        }
        $price = $p['price'] ?? null;
        if (!is_numeric($price) || (float) $price <= 0 || (float) $price > 100000000) {
            return "Please enter a valid price for the $name package.";
        }
        $days = $p['days'] ?? null;
        if (!is_numeric($days) || (int) $days < 1 || (int) $days > 90) {
            return "Please enter the delivery days (1 to 90) for the $name package.";
        }
        $features = [];
        $rawFeatures = $p['features'] ?? [];
        if (is_string($rawFeatures)) {
            $rawFeatures = preg_split('/\R/u', $rawFeatures);
        }
        foreach ((array) $rawFeatures as $f) {
            $f = waptrix_clean_line(is_string($f) ? $f : '');
            if ($f !== '') {
                $features[] = waptrix_cut($f, 80);
            }
        }
        if (!$features) {
            return "Please add at least one feature to the $name package.";
        }
        if (count($features) > WAPTRIX_MAX_FEATURES) {
            return "The $name package can have at most " . WAPTRIX_MAX_FEATURES . ' features.';
        }
        $d = (int) $days;
        $out[] = [
            'name'     => $name,
            'price'    => round((float) $price, 2),
            'delivery' => $d . ($d === 1 ? ' Day' : ' Days'),
            'features' => $features,
        ];
    }
    return $out;
}
 
// Turns the uploaded $_FILES['image'] into an array of file names inside upload/services.
// Returns the relative paths ["upload/services/xxx.jpg", ...] (this array is saved as JSON in services.images).
// Throws RuntimeException with a message for the user when something is wrong.
function waptrix_store_gig_images(array $files)
{
    if (empty($files['image']) || !is_array($files['image']['name'] ?? null)) {
        return [];
    }
    $f = $files['image'];
    $count = count($f['name']);
    $items = [];
    for ($i = 0; $i < $count; $i++) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $items[] = ['tmp' => $f['tmp_name'][$i], 'err' => $f['error'][$i], 'size' => (int) $f['size'][$i]];
    }
    if (!$items) {
        return [];
    }
    if (count($items) > WAPTRIX_MAX_IMAGES) {
        throw new RuntimeException('You can upload at most ' . WAPTRIX_MAX_IMAGES . ' images.');
    }
 
    list($root) = waptrix_detect_paths();
    $dir = rtrim($root, '/') . '/' . WAPTRIX_UPLOAD_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new RuntimeException('The image folder (' . WAPTRIX_UPLOAD_DIR . ') could not be created. Check the folder permissions.');
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('The image folder (' . WAPTRIX_UPLOAD_DIR . ') is not writable. Set its permission to 755 or 775.');
    }
 
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $saved = [];
    try {
        foreach ($items as $it) {
            if ($it['err'] === UPLOAD_ERR_INI_SIZE || $it['err'] === UPLOAD_ERR_FORM_SIZE) {
                throw new RuntimeException('One of the images is too big. Please use smaller images.');
            }
            if ($it['err'] !== UPLOAD_ERR_OK || !is_uploaded_file($it['tmp'])) {
                throw new RuntimeException('An image could not be uploaded. Please try again.');
            }
            if ($it['size'] <= 0 || $it['size'] > WAPTRIX_MAX_IMAGE_BYTES) {
                throw new RuntimeException('Each image must be smaller than ' . (int) (WAPTRIX_MAX_IMAGE_BYTES / 1048576) . ' MB.');
            }
            $info = @getimagesize($it['tmp']);
            $mime = $info['mime'] ?? '';
            if (!$info || !isset($allowed[$mime])) {
                throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
            }
            $name = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
            if (!move_uploaded_file($it['tmp'], $dir . '/' . $name)) {
                throw new RuntimeException('An image could not be saved. Check the folder permissions of ' . WAPTRIX_UPLOAD_DIR . '.');
            }
            @chmod($dir . '/' . $name, 0644);
            $saved[] = WAPTRIX_UPLOAD_DIR . '/' . $name;
        }
    } catch (RuntimeException $e) {
        foreach ($saved as $p) {
            waptrix_delete_upload($p);
        }
        throw $e;
    }
    return $saved;
}
 
// Deletes one uploaded image (only inside the upload folder).
function waptrix_delete_upload($relPath)
{
    $relPath = (string) $relPath;
    if (strpos($relPath, WAPTRIX_UPLOAD_DIR . '/') !== 0 || strpos($relPath, '..') !== false) {
        return;
    }
    list($root) = waptrix_detect_paths();
    $full = rtrim($root, '/') . '/' . $relPath;
    if (is_file($full)) {
        @unlink($full);
    }
}
 