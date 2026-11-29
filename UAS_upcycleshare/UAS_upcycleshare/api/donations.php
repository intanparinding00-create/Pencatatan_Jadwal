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
$user = authenticate();
$id = $_GET['id'] ?? null;

if ($method === 'GET') {
    $stmt = $db->prepare("
        SELECT d.*, i.title as item_title, i.image_url, i.price
        FROM donations d
        JOIN items i ON d.item_id = i.id
        WHERE d.user_id = ?
        ORDER BY d.created_at DESC
    ");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    jsonResponse($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $item_id = $body['item_id'] ?? 0;
    $quantity = $body['quantity'] ?? 1;
    $amount = $body['amount'] ?? 0;
    if (!$item_id) jsonResponse(['error' => 'item_id wajib'], 400);
    $stmt = $db->prepare("INSERT INTO donations (user_id, item_id, quantity, amount) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiid", $user['id'], $item_id, $quantity, $amount);
    if ($stmt->execute()) jsonResponse(['message' => 'Donasi berhasil', 'id' => $db->insert_id], 201);
    jsonResponse(['error' => 'Gagal'], 500);
}

if ($method === 'PUT') {
    if (!$id) jsonResponse(['error' => 'ID diperlukan'], 400);
    $body = json_decode(file_get_contents('php://input'), true);
    $status = $body['status'] ?? 'pending';
    $stmt = $db->prepare("UPDATE donations SET status=? WHERE id=? AND user_id=?");
    $stmt->bind_param("sii", $status, $id, $user['id']);
    if ($stmt->execute()) jsonResponse(['message' => 'Status donasi diperbarui']);
    jsonResponse(['error' => 'Gagal'], 500);
}

if ($method === 'DELETE') {
    if (!$id) jsonResponse(['error' => 'ID diperlukan'], 400);
    $stmt = $db->prepare("DELETE FROM donations WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $user['id']);
    if ($stmt->execute()) jsonResponse(['message' => 'Donasi dihapus']);
    jsonResponse(['error' => 'Gagal'], 500);
}

jsonResponse(['error' => 'Method tidak diizinkan'], 405);
?>