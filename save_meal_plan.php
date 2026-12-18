<?php
// Save a meal to the plan. Works for normal form posts (redirects back)
// and for fetch() calls from the calendar (returns JSON).
require_once __DIR__ . '/includes/functions.php';
require_login();

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $message, bool $json, string $back): void
{
    if ($json) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $ok, 'message' => $message]);
        exit;
    }
    flash($ok ? 'success' : 'danger', $message);
    redirect($back);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('meal_plan.php');
}
check_csrf();

$userId   = current_user_id();
$recipeId = (int) ($_POST['recipe_id'] ?? 0);
$mealType = $_POST['meal_type'] ?? '';
$mealDate = $_POST['meal_date'] ?? '';
$note     = mb_substr(trim($_POST['note'] ?? ''), 0, 255);
$back     = ($_POST['back'] ?? '') === 'recipe' ? 'recipe.php?id=' . $recipeId : 'meal_plan.php';

$date = DateTime::createFromFormat('Y-m-d', $mealDate);
if (!in_array($mealType, ['Breakfast', 'Lunch', 'Dinner'], true) || !$date || $date->format('Y-m-d') !== $mealDate) {
    respond(false, 'Please choose a valid date and meal type.', $wantsJson, $back);
}

$stmt = $conn->prepare('SELECT title FROM recipes WHERE id = ?');
$stmt->bind_param('i', $recipeId);
$stmt->execute();
$recipe = $stmt->get_result()->fetch_assoc();
if (!$recipe) {
    respond(false, 'That recipe no longer exists.', $wantsJson, $back);
}

$stmt = $conn->prepare('INSERT INTO meal_plan (user_id, recipe_id, meal_type, meal_date, note) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('iisss', $userId, $recipeId, $mealType, $mealDate, $note);
$stmt->execute();

respond($stmt->affected_rows > 0, $recipe['title'] . ' added for ' . $mealType . ' on ' . $date->format('j M Y') . '.', $wantsJson, 'meal_plan.php?date=' . $mealDate);
