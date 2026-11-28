<?php
require_once '../includes/db.php';
require_once '../includes/auth_guard.php';

header('Content-Type: application/json');

$user_id = (int) $_SESSION['user_id'];
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT id, name, email, currency, created_at FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
        exit;
    }

    echo json_encode($user);
    exit;
}

if ($method === 'PUT') {
    $data     = json_decode(file_get_contents('php://input'), true) ?? [];
    $name     = trim($data['name'] ?? '');
    $currency = strtoupper(trim($data['currency'] ?? 'USD'));
    $password = trim($data['password'] ?? '');

    if ($name === '' || strlen($currency) !== 3) {
        http_response_code(400);
        echo json_encode(['error' => 'Valid name and 3-letter currency code are required']);
        exit;
    }

    if ($password !== '') {
        if (strlen($password) < 8) {
            http_response_code(400);
            echo json_encode(['error' => 'New password must be at least 8 characters']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET name = ?, currency = ?, password = ? WHERE id = ?');
        $stmt->execute([$name, $currency, $hash, $user_id]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, currency = ? WHERE id = ?');
        $stmt->execute([$name, $currency, $user_id]);
    }

    $_SESSION['user_name'] = $name;
    echo json_encode(['msg' => 'Profile updated']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method Not Allowed']);
