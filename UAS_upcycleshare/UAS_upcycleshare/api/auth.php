<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$body = json_decode(file_get_contents('php://input'), true);
$db = getDB();

// REGISTER
if ($method === 'POST' && $action === 'register') {
    $name = $body['name'] ?? '';
    $email = $body['email'] ?? '';
    $password = $body['password'] ?? '';
    $location = $body['location'] ?? '';

    if (!$name || !$email || !$password) {
        jsonResponse(['error' => 'Nama, email, dan password wajib diisi'], 400);
    }

    $check = $db->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        jsonResponse(['error' => 'Email sudah digunakan'], 409);
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (name, email, password, location) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $hashed, $location);

    if ($stmt->execute()) {
        jsonResponse(['message' => 'Registrasi berhasil'], 201);
    } else {
        jsonResponse(['error' => 'Registrasi gagal'], 500);
    }
}

// LOGIN
if ($method === 'POST' && $action === 'login') {
    $email = $body['email'] ?? '';
    $password = $body['password'] ?? '';

    if (!$email || !$password) {
        jsonResponse(['error' => 'Email dan password wajib diisi'], 400);
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['error' => 'Email atau password salah'], 401);
    }

    // Generate token
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+7 days'));

    $update = $db->prepare("UPDATE users SET token = ?, token_expires_at = ? WHERE id = ?");
    $update->bind_param("ssi", $token, $expires, $user['id']);
    $update->execute();

    jsonResponse([
        'message' => 'Login berhasil',
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'location' => $user['location']
        ]
    ]);
}

// LOGOUT
if ($method === 'POST' && $action === 'logout') {
    require_once __DIR__ . '/../middleware/auth_middleware.php';
    $user = authenticate();

    $stmt = $db->prepare("UPDATE users SET token = NULL, token_expires_at = NULL WHERE id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();

    jsonResponse(['message' => 'Logout berhasil']);
}

jsonResponse(['error' => 'Endpoint tidak ditemukan'], 404);
?>