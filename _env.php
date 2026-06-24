<?php
require_once __DIR__ . '/_http.php';
require_once __DIR__ . '/_session.php';
require_once __DIR__ . '/_db.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

// Normalize by stripping leading "/api"
$apiPath = preg_replace('#^/api#', '', $path);
if ($apiPath === null) $apiPath = $path;

// Helpers
function path_segments(string $p): array {
    $p = trim($p, '/');
    return $p === '' ? [] : explode('/', $p);
}

function require_fields(array $body, array $fields): void {
    foreach ($fields as $f) {
        if (!array_key_exists($f, $body)) error_response("Missing field: {$f}", 400);
    }
}

function require_admin(): void {
    $uid = session_user_id();
    if ($uid === null) {
        error_response('Not authenticated', 401);
    }
    $pdo = db();
    $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    if (!$row || (string)$row['role'] !== 'admin') {
        error_response('Forbidden', 403);
    }
}

// -------- AUTH --------
if (preg_match('#^/auth/register$#', $apiPath)) {
    if ($method !== 'POST') error_response('Method not allowed', 405);
    $body = read_json_body();
    require_fields($body, ['email', 'password']);

    $email = trim((string)$body['email']);
    $password = (string)$body['password'];
    $role = isset($body['role']) ? (string)$body['role'] : 'user';
    if ($role !== 'admin' && $role !== 'user') $role = 'user';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) error_response('Invalid email', 400);
    if ($password === '') error_response('Invalid password', 400);

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) error_response('Email already exists', 400);

    $ins = $pdo->prepare('INSERT INTO users (email, password, role, created_at) VALUES (?, ?, ?, NOW())');
    $ins->execute([$email, $password, $role]);
    $id = (int)$pdo->lastInsertId();

    auth_login_session($id);

    json_response(['id' => (string)$id, 'email' => $email, 'role' => $role]);
}

if (preg_match('#^/auth/login$#', $apiPath)) {
    if ($method !== 'POST') error_response('Method not allowed', 405);
    $body = read_json_body();
    require_fields($body, ['email', 'password']);

    $email = trim((string)$body['email']);
    $password = (string)$body['password'];
    if ($email === '' || $password === '') error_response('Invalid credentials', 401);

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, email, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || (string)$user['password'] !== $password) error_response('Invalid credentials', 401);

    auth_login_session((int)$user['id']);

    json_response(['id' => (string)$user['id'], 'email' => $user['email'], 'role' => $user['role']]);
}

if (preg_match('#^/auth/logout$#', $apiPath)) {
    if ($method !== 'POST') error_response('Method not allowed', 405);
    auth_logout_session();
    json_response(['message' => 'Logged out']);
}

// -------- PRODUCTS --------
if (preg_match('#^/products$#', $apiPath)) {
    $pdo = db();

    if ($method === 'GET') {
        $category = isset($_GET['category']) ? (string)$_GET['category'] : null;
        if ($category !== null && $category !== '' && !in_array($category, ['men', 'women', 'kids'], true)) {
            // Keep behavior permissive: unknown category returns empty array.
            json_response([]);
        }
        if ($category) {
            $stmt = $pdo->prepare('SELECT id, name, price, category, image FROM products WHERE category = ? ORDER BY id DESC');
            $stmt->execute([$category]);
        } else {
            $stmt = $pdo->query('SELECT id, name, price, category, image FROM products ORDER BY id DESC');
        }
        $rows = $stmt->fetchAll();
        $out = array_map(function ($r) {
            $r['id'] = (string)$r['id'];
            $r['price'] = (float)$r['price'];
            return $r;
        }, $rows ?: []);
        json_response($out);
    }

    if ($method === 'POST') {
        require_admin();
        $body = read_json_body();
        require_fields($body, ['name', 'price', 'category']);

        $name = trim((string)$body['name']);
        $price = (float)$body['price'];
        $category = (string)$body['category'];
        $image = isset($body['image']) && trim((string)$body['image']) !== ''
            ? (string)$body['image']
            : 'https://via.placeholder.com/300x250/D4A017/FFFFFF?text=Product';

        if ($name === '') error_response('Invalid name', 400);
        if (!in_array($category, ['men', 'women', 'kids'], true)) error_response('Invalid category', 400);

        $ins = $pdo->prepare('INSERT INTO products (name, price, category, image, created_at) VALUES (?, ?, ?, ?, NOW())');
        $ins->execute([$name, $price, $category, $image]);
        $id = (int)$pdo->lastInsertId();

        json_response(['id' => (string)$id, 'name' => $name, 'price' => $price, 'category' => $category, 'image' => $image]);
    }

    error_response('Method not allowed', 405);
}

if (preg_match('#^/products/(\d+)$#', $apiPath, $m)) {
    $id = (int)$m[1];
    $pdo = db();

    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT id, name, price, category, image FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) error_response('Product not found', 404);
        $row['id'] = (string)$row['id'];
        $row['price'] = (float)$row['price'];
        json_response($row);
    }

    if ($method === 'PUT') {
        require_admin();
        $body = read_json_body();
        require_fields($body, ['name', 'price', 'category']);

        $name = trim((string)$body['name']);
        $price = (float)$body['price'];
        $category = (string)$body['category'];

        if ($name === '') error_response('Invalid name', 400);
        if (!in_array($category, ['men', 'women', 'kids'], true)) error_response('Invalid category', 400);

        $stmt = $pdo->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
        if (!$existing) error_response('Product not found', 404);

        $image = isset($body['image']) && trim((string)$body['image']) !== ''
            ? trim((string)$body['image'])
            : (string)$existing['image'];

        $upd = $pdo->prepare('UPDATE products SET name = ?, price = ?, category = ?, image = ? WHERE id = ?');
        $upd->execute([$name, $price, $category, $image, $id]);

        json_response([
            'id' => (string)$id,
            'name' => $name,
            'price' => $price,
            'category' => $category,
            'image' => $image,
            'message' => 'Updated',
        ]);
    }

    if ($method === 'DELETE') {
        require_admin();
        $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $del->execute([$id]);
        if ($del->rowCount() === 0) error_response('Product not found', 404);
        json_response(['message' => 'Deleted']);
    }

    error_response('Method not allowed', 405);
}

// -------- CART --------
if (preg_match('#^/cart/(\d+)$#', $apiPath, $m)) {
    $userId = (int)$m[1];
    require_session_user($userId);
    $pdo = db();

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT ci.product_id, ci.quantity, p.name, p.price, p.image
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.user_id = ?
             ORDER BY ci.updated_at DESC'
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        if (!$rows) json_response(['items' => [], 'total' => 0, 'user_id' => (string)$userId]);

        $items = [];
        $total = 0.0;
        foreach ($rows as $r) {
            $pid = (string)$r['product_id'];
            $qty = (int)$r['quantity'];
            $price = (float)$r['price'];
            $items[] = [
                'product_id' => $pid,
                'quantity' => $qty,
                'product' => [
                    'id' => $pid,
                    'name' => $r['name'],
                    'price' => $price,
                    'image' => $r['image'] ?? '',
                ],
            ];
            $total += $price * $qty;
        }
        json_response(['items' => $items, 'total' => $total, 'user_id' => (string)$userId]);
    }

    if ($method === 'DELETE') {
        // clear cart
        $pdo->prepare('DELETE FROM carts WHERE user_id = ?')->execute([$userId]);
        json_response(['message' => '🛒 Cart cleared']);
    }

    error_response('Method not allowed', 405);
}

if (preg_match('#^/cart$#', $apiPath)) {
    if ($method !== 'POST') error_response('Method not allowed', 405);
    $body = read_json_body();
    require_fields($body, ['user_id', 'items']);
    $userId = (int)$body['user_id'];
    require_session_user($userId);
    $items = is_array($body['items']) ? $body['items'] : [];

    $pdo = db();
    // ensure cart exists
    $pdo->prepare('INSERT INTO carts (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id')->execute([$userId]);

    $up = $pdo->prepare(
        'INSERT INTO cart_items (user_id, product_id, quantity)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity), updated_at = NOW()'
    );

    foreach ($items as $it) {
        if (!is_array($it)) continue;
        if (!isset($it['product_id'])) continue;
        $pid = (int)$it['product_id'];
        $qty = isset($it['quantity']) ? (int)$it['quantity'] : 1;
        if ($pid <= 0) continue;
        if ($qty <= 0) $qty = 1;
        $up->execute([$userId, $pid, $qty]);
    }

    json_response(['message' => '✅ Added to cart']);
}

if (preg_match('#^/cart/(\d+)/(\d+)$#', $apiPath, $m)) {
    $userId = (int)$m[1];
    $productId = (int)$m[2];
    require_session_user($userId);
    $pdo = db();

    if ($method === 'DELETE') {
        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?')->execute([$userId, $productId]);
        json_response(['message' => '🗑️ Removed']);
    }

    if ($method === 'PUT') {
        $body = read_json_body();
        $qty = isset($body['quantity']) ? (int)$body['quantity'] : 1;
        if ($qty < 1) $qty = 1;
        $pdo->prepare(
            'UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?'
        )->execute([$qty, $userId, $productId]);
        json_response(['message' => '🔄 Updated']);
    }

    error_response('Method not allowed', 405);
}

// -------- ORDERS (checkout) --------
if (preg_match('#^/orders$#', $apiPath)) {
    if ($method !== 'POST') error_response('Method not allowed', 405);
    $body = read_json_body();
    require_fields($body, ['user_id']);
    $userId = (int)$body['user_id'];
    if ($userId <= 0) error_response('Invalid user_id', 400);
    require_session_user($userId);

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT ci.product_id, ci.quantity, p.price
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = ?'
    );
    $stmt->execute([$userId]);
    $lines = $stmt->fetchAll();
    if (!$lines) error_response('Cart is empty', 400);

    $total = 0.0;
    foreach ($lines as $row) {
        $total += (float)$row['price'] * (int)$row['quantity'];
    }

    $pdo->beginTransaction();
    try {
        $insOrder = $pdo->prepare('INSERT INTO orders (user_id, total, created_at) VALUES (?, ?, NOW())');
        $insOrder->execute([$userId, $total]);
        $orderId = (int)$pdo->lastInsertId();

        $insLine = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
        );
        foreach ($lines as $row) {
            $insLine->execute([
                $orderId,
                (int)$row['product_id'],
                (int)$row['quantity'],
                (float)$row['price'],
            ]);
        }

        $pdo->prepare('DELETE FROM carts WHERE user_id = ?')->execute([$userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_response('Order failed: ' . $e->getMessage(), 500);
    }

    json_response([
        'order_id' => (string)$orderId,
        'user_id' => (string)$userId,
        'total' => $total,
        'message' => 'Order confirmed',
    ]);
}

// Default
if ($apiPath === '' || $apiPath === '/') {
    json_response(['message' => '🚀 FashionHub API Working!']);
}

error_response('Not found', 404);

