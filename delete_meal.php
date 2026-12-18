<?php
// Remove a planned meal (only the owner's own meals).
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('meal_plan.php');
}
check_csrf();

$id = (int) ($_POST['meal_id'] ?? 0);
$userId = current_user_id();
$stmt = $conn->prepare('DELETE FROM meal_plan WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $id, $userId);
$stmt->execute();

if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => $stmt->affected_rows > 0]);
    exit;
}
flash('info', 'Meal removed from your plan.');
redirect('meal_plan.php');
