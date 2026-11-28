<?php
require_once '../includes/db.php';
require_once '../includes/auth_guard.php';

header('Content-Type: application/json');

$user_id = (int) $_SESSION['user_id'];
$method  = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->prepare(
            'SELECT id, user_id, name, color, icon
             FROM categories
             WHERE user_id IS NULL OR user_id = ?
             ORDER BY user_id IS NOT NULL, name ASC'
        );
        $stmt->execute([$user_id]);
        echo json_encode($stmt->fetchAll() ?: []);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Category name is required']);
            exit;
        }

        $color = trim($data['color'] ?? '#2563eb');
        $icon  = trim($data['icon'] ?? 'tag');

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO categories (user_id, name, color, icon) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$user_id, $name, $color, $icon]);
            http_response_code(201);
            echo json_encode(['msg' => 'Category created', 'id' => (int) $pdo->lastInsertId()]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                http_response_code(409);
                echo json_encode(['error' => 'Category already exists']);
                exit;
            }
            throw $e;
        }
        break;

    case 'DELETE':
        $category_id = isset($_GET['category_id']) ? (int) $_GET['category_id'] : null;
        if (!$category_id) {
            http_response_code(400);
            echo json_encode(['error' => 'category_id is required']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ? AND user_id = ?');
        $stmt->execute([$category_id, $user_id]);

        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Custom category not found']);
            exit;
        }

        echo json_encode(['msg' => 'Category deleted']);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}
