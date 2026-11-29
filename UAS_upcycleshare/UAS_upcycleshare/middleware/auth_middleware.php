<?php
require_once __DIR__ . '/../config/database.php';

function authenticate() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';

    if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
        jsonResponse(['error' => 'Token tidak ditemukan'], 401);
    }

    $token = substr($authHeader, 7);
    $db = getDB();

    $stmt = $db->prepare("SELECT * FROM users WHERE token = ? AND token_expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        jsonResponse(['error' => 'Token tidak valid atau sudah expired'], 401);
    }

    return $user;
}
?>