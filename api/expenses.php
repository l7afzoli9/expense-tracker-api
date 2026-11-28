<?php
require_once '../includes/db.php';
require_once '../includes/auth_guard.php';

header('Content-Type: application/json');

$user_id = (int) $_SESSION['user_id'];
$method  = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getExpenses($pdo, $user_id);
        break;
    case 'POST':
        postExpense($pdo, $user_id);
        break;
    case 'PUT':
        putExpense($pdo, $user_id);
        break;
    case 'DELETE':
        deleteExpense($pdo, $user_id);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}

function getExpenses(PDO $pdo, int $user_id): void
{
    if (isset($_GET['expense_id'])) {
        $stmt = $pdo->prepare(
            'SELECT e.id, e.amount, e.note, e.expense_date, e.category_id,
                    c.name AS category, c.color AS category_color, c.icon AS category_icon
             FROM expenses e
             INNER JOIN categories c ON e.category_id = c.id
             WHERE e.id = ? AND e.user_id = ?'
        );
        $stmt->execute([(int) $_GET['expense_id'], $user_id]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['error' => 'Expense not found']);
            return;
        }
        echo json_encode($row);
        return;
    }

    $month = (int) ($_GET['month'] ?? date('m'));
    $year  = (int) ($_GET['year']  ?? date('Y'));

    $sql = 'SELECT e.id, e.amount, e.note, e.expense_date, e.category_id,
                   c.name AS category, c.color AS category_color, c.icon AS category_icon
            FROM expenses AS e
            INNER JOIN categories AS c ON e.category_id = c.id
            WHERE e.user_id = ? AND MONTH(e.expense_date) = ? AND YEAR(e.expense_date) = ?
            ORDER BY e.expense_date DESC, e.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $month, $year]);
    echo json_encode($stmt->fetchAll() ?: []);
}

function postExpense(PDO $pdo, int $user_id): void
{
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    if (!isset($data['amount']) || (float) $data['amount'] <= 0 || empty($data['category_id']) || empty($data['date'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Valid amount, category_id, and date are required']);
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO expenses (user_id, category_id, amount, note, expense_date)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $user_id,
        (int) $data['category_id'],
        (float) $data['amount'],
        trim($data['note'] ?? ''),
        $data['date'],
    ]);

    http_response_code(201);
    echo json_encode(['msg' => 'Expense Added', 'id' => (int) $pdo->lastInsertId()]);
}

function putExpense(PDO $pdo, int $user_id): void
{
    $expense_id = isset($_GET['expense_id']) ? (int) $_GET['expense_id'] : null;
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    if (!$expense_id) {
        http_response_code(400);
        echo json_encode(['error' => 'expense_id is required']);
        return;
    }

    if (!isset($data['amount']) || (float) $data['amount'] <= 0 || empty($data['category_id']) || empty($data['date'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Valid amount, category_id, and date are required']);
        return;
    }

    $check = $pdo->prepare('SELECT id FROM expenses WHERE id = ? AND user_id = ?');
    $check->execute([$expense_id, $user_id]);
    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Expense not found']);
        return;
    }

    $stmt = $pdo->prepare(
        'UPDATE expenses
         SET amount = ?, note = ?, category_id = ?, expense_date = ?
         WHERE id = ? AND user_id = ?'
    );
    $stmt->execute([
        (float) $data['amount'],
        trim($data['note'] ?? ''),
        (int) $data['category_id'],
        $data['date'],
        $expense_id,
        $user_id,
    ]);

    echo json_encode(['msg' => 'Expense updated']);
}

function deleteExpense(PDO $pdo, int $user_id): void
{
    $expense_id = isset($_GET['expense_id']) ? (int) $_GET['expense_id'] : null;

    if (!$expense_id) {
        http_response_code(400);
        echo json_encode(['error' => 'expense_id is required']);
        return;
    }

    $stmt = $pdo->prepare('DELETE FROM expenses WHERE id = ? AND user_id = ?');
    $stmt->execute([$expense_id, $user_id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Expense not found']);
        return;
    }

    echo json_encode(['msg' => 'Expense Deleted']);
}
