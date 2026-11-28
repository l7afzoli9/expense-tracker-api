<?php
require_once '../includes/db.php';
require_once '../includes/auth_guard.php';

header('Content-Type: application/json');

$user_id = (int) $_SESSION['user_id'];
$month   = (int) ($_GET['month'] ?? date('m'));
$year    = (int) ($_GET['year']  ?? date('Y'));

$sql = 'SELECT
            c.id AS category_id,
            c.name AS category,
            c.color,
            c.icon,
            IFNULL(e.total_expenses, 0) AS expenses,
            IFNULL(b.amount, 0) AS budgets
        FROM categories AS c
        LEFT JOIN (
            SELECT category_id, SUM(amount) AS total_expenses
            FROM expenses
            WHERE user_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?
            GROUP BY category_id
        ) AS e ON c.id = e.category_id
        LEFT JOIN budgets AS b
            ON c.id = b.category_id
            AND b.user_id = ?
            AND b.month = ?
            AND b.year = ?
        WHERE c.user_id IS NULL OR c.user_id = ?
        ORDER BY expenses DESC, c.name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute([
    $user_id,
    $month,
    $year,
    $user_id,
    $month,
    $year,
    $user_id,
]);

echo json_encode($stmt->fetchAll() ?: []);
