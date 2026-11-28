<?php
require_once '../includes/db.php';
require_once '../includes/auth_guard.php';

$user_id = (int) $_SESSION['user_id'];

$sql = 'SELECT e.expense_date, c.name, e.amount, e.note
        FROM expenses AS e
        INNER JOIN categories AS c ON e.category_id = c.id
        WHERE e.user_id = ?
        ORDER BY e.expense_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$data = $stmt->fetchAll();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="expenses.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Date', 'Category', 'Amount', 'Note']);
foreach ($data as $e) {
    fputcsv($output, $e);
}
fclose($output);
