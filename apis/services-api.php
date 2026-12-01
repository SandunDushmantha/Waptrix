<?php
/* =====================================================================
   apis/services-api.php - Waptrix API (all actions are GET requests)

   ?action=get_categories
   ?action=get_services   &limit=8 &offset=0 &category_id=1 &q=logo
   ?action=get_service    &id=k7m2x9qp4a   (the public id of the gig)
   ?action=get_related    &id=1 &limit=4
   ?action=get_order      &id=1 &package=premier
   ===================================================================== */

include_once __DIR__ . '/config.php';

waptrix_json_headers();

$action = $_GET['action'] ?? '';

try {
    $pdo = waptrix_connect();
} catch (PDOException $e) {
    waptrix_server_error($e);
}

function sv_int($value, $default, $min, $max)
{
    if (!is_numeric($value)) {
        return $default;
    }
    return max($min, min($max, (int) $value));
}

try {
    waptrix_require_method('GET');

    switch ($action) {

        case 'get_categories':
            $rows = $pdo->query(
                'SELECT c.id, c.name, (SELECT COUNT(*) FROM services s WHERE s.category_id = c.id) AS service_count
                 FROM category c WHERE c.user_id IS NULL AND c.name <> \'Other\' ORDER BY c.name ASC'
            )->fetchAll();
            waptrix_ok(['categories' => array_map(function ($r) {
                return ['id' => (int) $r['id'], 'name' => $r['name'], 'service_count' => (int) $r['service_count']];
            }, $rows)]);
            break;

        case 'get_services':
            $limit  = sv_int($_GET['limit'] ?? null, 8, 1, 30);
            $offset = sv_int($_GET['offset'] ?? null, 0, 0, 100000);
            $where  = ['1=1'];
            $params = [];

            $catId = sv_int($_GET['category_id'] ?? null, 0, 0, 1000000);
            if ($catId > 0) {
                $where[] = 's.category_id = :cat';
                $params[':cat'] = $catId;
            }
            $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
            if ($q !== '') {
                $q = waptrix_cut($q, 100);
                $like = '%' . addcslashes($q, '\\%_') . '%';
                $where[] = '(s.title LIKE :q1 OR s.description LIKE :q2 OR c.name LIKE :q3 OR u.name LIKE :q4)';
                foreach (['q1', 'q2', 'q3', 'q4'] as $k) {
                    $params[':' . $k] = $like;
                }
            }
            $whereSql = implode(' AND ', $where);

            $count = $pdo->prepare(
                'SELECT COUNT(*) FROM services s JOIN category c ON c.id = s.category_id JOIN `user` u ON u.id = s.user_id WHERE ' . $whereSql
            );
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $stmt = $pdo->prepare(
                waptrix_service_select_sql() . ' WHERE ' . $whereSql .
                ' ORDER BY s.created_at DESC, s.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
            );
            $stmt->execute($params);
            waptrix_ok([
                'services' => array_map('waptrix_shape_card', $stmt->fetchAll()),
                'total'    => $total,
                'has_more' => ($offset + $limit) < $total,
                'query'    => $q,
            ]);
            break;

        case 'get_service':
            $row = waptrix_find_service($pdo, $_GET['id'] ?? '');
            if (!$row) {
                waptrix_fail(404, 'Gig not found.');
            }
            waptrix_ok(['service' => waptrix_shape_full($row)]);
            break;

        case 'get_related':
            $limit = sv_int($_GET['limit'] ?? null, 4, 1, 12);
            $cur = waptrix_find_service($pdo, $_GET['id'] ?? '');
            if (!$cur) {
                waptrix_ok(['services' => []]);
            }
            $stmt = $pdo->prepare(
                waptrix_service_select_sql() . ' WHERE s.id <> :cur
                 ORDER BY (s.category_id = :cat) DESC, s.created_at DESC, s.id DESC LIMIT ' . $limit
            );
            $stmt->execute([':cur' => $cur['id'], ':cat' => $cur['category_id']]);
            waptrix_ok(['services' => array_map('waptrix_shape_card', $stmt->fetchAll())]);
            break;

        case 'get_order':
            $pid = $_GET['id'] ?? '';
            $stmt = $pdo->prepare(
                'SELECT s.id, s.public_id, s.title, s.images, s.packages, u.name AS seller_name, u.mobile AS seller_mobile
                 FROM services s JOIN `user` u ON u.id = s.user_id WHERE s.public_id = :p LIMIT 1'
            );
            $stmt->execute([':p' => is_string($pid) ? $pid : '']);
            $row = waptrix_valid_public_id($pid) ? $stmt->fetch() : false;
            if (!$row) {
                waptrix_fail(404, 'Gig not found.');
            }
            $packages = waptrix_decode_packages($row['packages']);
            if (!$packages) {
                waptrix_fail(404, 'This gig has no packages yet.');
            }
            $key = is_string($_GET['package'] ?? null) ? strtolower(trim($_GET['package'])) : '';
            $chosen = null;
            foreach ($packages as $p) {
                if ($key === '' || $p['key'] === $key) {
                    $chosen = $p;
                    break;
                }
            }
            if (!$chosen) {
                waptrix_fail(422, 'Please choose a valid package.');
            }
            $digits = preg_replace('/\D+/', '', (string) $row['seller_mobile']);
            if (strlen($digits) < 8) {
                waptrix_fail(409, 'The seller has no WhatsApp number yet.');
            }
            // Reference number for the message (not saved: there is no orders table yet)
            $ref = strtoupper(bin2hex(random_bytes(3)));
            $message = "Hi {$row['seller_name']}! I would like to order:\n"
                . "Gig: {$row['title']}\n"
                . "Package: {$chosen['name']}\n"
                . 'Price: ' . waptrix_money($chosen['price']) . "\n"
                . "Order ID: #{$ref}";
            $images = waptrix_decode_images($row['images']);
            waptrix_ok(['order' => [
                'service'     => ['id' => $row['public_id'], 'title' => $row['title'], 'image' => $images[0] ?? null],
                'package'     => $chosen,
                'seller_name' => $row['seller_name'],
                'reference'   => $ref,
                'message'     => $message,
                'wa_link'     => 'https://wa.me/' . $digits . '?text=' . rawurlencode($message),
            ]]);
            break;

        default:
            waptrix_fail(400, 'Invalid action.');
    }
} catch (Throwable $e) {
    waptrix_server_error($e);
}