<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth_middleware.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();
$id = $_GET['id'] ?? null;

// GET ALL / GET ONE
if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare("
            SELECT i.*, c.name as category_name, c.icon as category_icon, u.name as seller_name
            FROM items i
            JOIN categories c ON i.category_id = c.id
            JOIN users u ON i.user_id = u.id
            WHERE i.id = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        if (!$item) jsonResponse(['error' => 'Item tidak ditemukan'], 404);
        jsonResponse($item);
    }

    $filter = $_GET['filter'] ?? 'all';
    $category = $_GET['category'] ?? null;
    $search = $_GET['search'] ?? null;

    $sql = "SELECT i.*, c.name as category_name, c.icon as category_icon, u.name as seller_name
            FROM items i
            JOIN categories c ON i.category_id = c.id
            JOIN users u ON i.user_id = u.id
            WHERE 1=1";
    $params = [];
    $types = "";

    if ($filter === 'popular') { $sql .= " AND i.is_popular = 1"; }
    if ($category) {
        $sql .= " AND i.category_id = ?";
        $params[] = $category; $types .= "i";
    }
    if ($search) {
        $sql .= " AND (i.title LIKE ? OR i.description LIKE ?)";
        $s = "%$search%";
        $params[] = $s; $params[] = $s; $types .= "ss";
    }
    $sql .= " ORDER BY i.created_at DESC";

    $stmt = $db->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    jsonResponse($items);
}

// CREATE
if ($method === 'POST') {
    $user = authenticate();
    $body = json_decode(file_get_contents('php://input'), true);

    $title = $body['title'] ?? '';
    $description = $body['description'] ?? '';
    $price = $body['price'] ?? 0;
    $category_id = $body['category_id'] ?? 1;
    $image_url = $body['image_url'] ?? '';
    $distance_km = $body['distance_km'] ?? 0;

    if (!$title || !$price) jsonResponse(['error' => 'Judul dan harga wajib diisi'], 400);

    $stmt = $db->prepare("INSERT INTO items (user_id, category_id, title, description, price, image_url, distance_km) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissdsd", $user['id'], $category_id, $title, $description, $price, $image_url, $distance_km);

    if ($stmt->execute()) {
        jsonResponse(['message' => 'Item berhasil dibuat', 'id' => $db->insert_id], 201);
    } else {
        jsonResponse(['error' => 'Gagal membuat item'], 500);
    }
}

// UPDATE
if ($method === 'PUT') {
    $user = authenticate();
    if (!$id) jsonResponse(['error' => 'ID item diperlukan'], 400);
    $body = json_decode(file_get_contents('php://input'), true);

    // Cek ownership
    $check = $db->prepare("SELECT user_id FROM items WHERE id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $item = $check->get_result()->fetch_assoc();
    if (!$item || ($item['user_id'] != $user['id'] && $user['role'] !== 'admin')) {
        jsonResponse(['error' => 'Tidak punya akses'], 403);
    }

    $title = $body['title'] ?? '';
    $description = $body['description'] ?? '';
    $price = $body['price'] ?? 0;
    $category_id = $body['category_id'] ?? 1;
    $status = $body['status'] ?? 'available';
    $image_url = $body['image_url'] ?? '';

    $stmt = $db->prepare("UPDATE items SET title=?, description=?, price=?, category_id=?, status=?, image_url=? WHERE id=?");
    $stmt->bind_param("ssdissi", $title, $description, $price, $category_id, $status, $image_url, $id);

    if ($stmt->execute()) {
        jsonResponse(['message' => 'Item berhasil diperbarui']);
    } else {
        jsonResponse(['error' => 'Gagal memperbarui item'], 500);
    }
}

// DELETE
if ($method === 'DELETE') {
    $user = authenticate();
    if (!$id) jsonResponse(['error' => 'ID item diperlukan'], 400);

    $check = $db->prepare("SELECT user_id FROM items WHERE id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $item = $check->get_result()->fetch_assoc();
    if (!$item || ($item['user_id'] != $user['id'] && $user['role'] !== 'admin')) {
        jsonResponse(['error' => 'Tidak punya akses'], 403);
    }

    $stmt = $db->prepare("DELETE FROM items WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        jsonResponse(['message' => 'Item berhasil dihapus']);
    } else {
        jsonResponse(['error' => 'Gagal menghapus item'], 500);
    }
}

jsonResponse(['error' => 'Method tidak diizinkan'], 405);
?>