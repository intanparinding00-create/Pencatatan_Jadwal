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

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $cat = $stmt->get_result()->fetch_assoc();
        jsonResponse($cat ?: ['error' => 'Tidak ditemukan'], $cat ? 200 : 404);
    }
    $result = $db->query("SELECT * FROM categories ORDER BY name");
    jsonResponse($result->fetch_all(MYSQLI_ASSOC));
}

if ($method === 'POST') {
    $user = authenticate();
    if ($user['role'] !== 'admin') jsonResponse(['error' => 'Hanya admin'], 403);
    $body = json_decode(file_get_contents('php://input'), true);
    $name = $body['name'] ?? '';
    $icon = $body['icon'] ?? '';
    $color = $body['color'] ?? '#8B5CF6';
    if (!$name) jsonResponse(['error' => 'Nama kategori wajib'], 400);
    $stmt = $db->prepare("INSERT INTO categories (name, icon, color) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $icon, $color);
    if ($stmt->execute()) jsonResponse(['message' => 'Kategori ditambahkan', 'id' => $db->insert_id], 201);
    jsonResponse(['error' => 'Gagal'], 500);
}

if ($method === 'PUT') {
    $user = authenticate();
    if ($user['role'] !== 'admin') jsonResponse(['error' => 'Hanya admin'], 403);
    if (!$id) jsonResponse(['error' => 'ID diperlukan'], 400);
    $body = json_decode(file_get_contents('php://input'), true);
    $name = $body['name'] ?? '';
    $icon = $body['icon'] ?? '';
    $color = $body['color'] ?? '#8B5CF6';
    $stmt = $db->prepare("UPDATE categories SET name=?, icon=?, color=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $icon, $color, $id);
    if ($stmt->execute()) jsonResponse(['message' => 'Kategori diperbarui']);
    jsonResponse(['error' => 'Gagal'], 500);
}

if ($method === 'DELETE') {
    $user = authenticate();
    if ($user['role'] !== 'admin') jsonResponse(['error' => 'Hanya admin'], 403);
    if (!$id) jsonResponse(['error' => 'ID diperlukan'], 400);
    $stmt = $db->prepare("DELETE FROM categories WHERE id=?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) jsonResponse(['message' => 'Kategori dihapus']);
    jsonResponse(['error' => 'Gagal'], 500);
}

jsonResponse(['error' => 'Method tidak diizinkan'], 405);
?>