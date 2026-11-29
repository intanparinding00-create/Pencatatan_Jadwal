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

// GET Profile
if ($method === 'GET') {
    $stmt = $db->prepare("SELECT id, name, email, location, avatar, role, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    jsonResponse($stmt->get_result()->fetch_assoc());
}

// UPDATE Profile
if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true);
    $name = $body['name'] ?? $user['name'];
    $location = $body['location'] ?? $user['location'];
    $avatar = $body['avatar'] ?? $user['avatar'];

    $stmt = $db->prepare("UPDATE users SET name=?, location=?, avatar=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $location, $avatar, $user['id']);
    if ($stmt->execute()) jsonResponse(['message' => 'Profil diperbarui']);
    jsonResponse(['error' => 'Gagal'], 500);
}

// DELETE Account
if ($method === 'DELETE') {
    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $user['id']);
    if ($stmt->execute()) jsonResponse(['message' => 'Akun berhasil dihapus']);
    jsonResponse(['error' => 'Gagal'], 500);
}

jsonResponse(['error' => 'Method tidak diizinkan'], 405);
?>