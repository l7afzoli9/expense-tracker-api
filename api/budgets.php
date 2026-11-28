<?php
require_once '../includes/db.php';
require_once '../includes/auth_guard.php';

header('Content-Type: application/json');

$user_id = (int) $_SESSION['user_id'];
$method  = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getBudgets($pdo, $user_id);
        break;
    case 'POST':
        postBudget($pdo, $user_id);
        break;
    case 'PUT':
        putBudget($pdo, $user_id);
        break;
    case 'DELETE':
        deleteBudget($pdo, $user_id);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}

function getBudgets(PDO $pdo, int $user_id): void
{
    $month = (int) ($_GET['month'] ?? date('m'));
    $year  = (int) ($_GET['year']  ?? date('Y'));

    $sql = 'SELECT b.id, b.category_id, b.amount, b.month, b.year,
                   c.name AS category_name, c.color AS category_color, c.icon AS category_icon
            FROM budgets b
            INNER JOIN categories c ON b.category_id = c.id
            WHERE b.user_id = ? AND b.month = ? AND b.year = ?';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $month, $year]);
    echo json_encode($stmt->fetchAll() ?: []);
}

function postBudget(PDO $pdo, int $user_id): void
{
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    if (empty($data['category_id']) || !isset($data['amount']) || (float) $data['amount'] <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Valid category_id and amount are required']);
        return;
    }

    $month = (int) ($data['month'] ?? date('m'));
    $year  = (int) ($data['year']  ?? date('Y'));

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO budgets (user_id, category_id, amount, month, year)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user_id,
            (int) $data['category_id'],
            (float) $data['amount'],
            $month,
            $year,
        ]);

        http_response_code(201);
        echo json_encode(['msg' => 'Budget Added', 'id' => (int) $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['error' => 'A budget already exists for this category and month']);
            return;
        }
        throw $e;
    }
}

function putBudget(PDO $pdo, int $user_id): void
{
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    if (empty($data['id']) || empty($data['category_id']) || !isset($data['amount']) || (float) $data['amount'] <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'id, category_id, and valid amount are required']);
        return;
    }

    $check = $pdo->prepare('SELECT id FROM budgets WHERE id = ? AND user_id = ?');
    $check->execute([(int) $data['id'], $user_id]);
    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Budget not found']);
        return;
    }

    $stmt = $pdo->prepare(
        'UPDATE budgets
         SET category_id = ?, amount = ?, month = ?, year = ?
         WHERE id = ? AND user_id = ?'
    );
    $stmt->execute([
        (int) $data['category_id'],
        (float) $data['amount'],
        (int) ($data['month'] ?? date('m')),
        (int) ($data['year']  ?? date('Y')),
        (int) $data['id'],
        $user_id,
    ]);

    echo json_encode(['msg' => 'Budget updated']);
}

function deleteBudget(PDO $pdo, int $user_id): void
{
    $budget_id = isset($_GET['budget_id']) ? (int) $_GET['budget_id'] : null;

    if (!$budget_id) {
        http_response_code(400);
        echo json_encode(['error' => 'budget_id is required']);
        return;
    }

    $stmt = $pdo->prepare('DELETE FROM budgets WHERE id = ? AND user_id = ?');
    $stmt->execute([$budget_id, $user_id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Budget not found']);
        return;
    }

    echo json_encode(['msg' => 'Budget Deleted']);
}
