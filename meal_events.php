<?php
// JSON feed of the user's planned meals for the calendar.
require_once __DIR__ . '/includes/functions.php';
require_login();
$userId = current_user_id();

$start = substr($_GET['start'] ?? '1970-01-01', 0, 10);
$end   = substr($_GET['end'] ?? '2999-12-31', 0, 10);

$stmt = $conn->prepare(
    "SELECT m.id, m.meal_type, m.meal_date, m.note, r.id AS recipe_id, r.title
     FROM meal_plan m JOIN recipes r ON r.id = m.recipe_id
     WHERE m.user_id = ? AND m.meal_date >= ? AND m.meal_date < ?
     ORDER BY m.meal_date, FIELD(m.meal_type, 'Breakfast', 'Lunch', 'Dinner')"
);
$stmt->bind_param('iss', $userId, $start, $end);
$stmt->execute();

$colors = ['Breakfast' => '#f59e0b', 'Lunch' => '#10b981', 'Dinner' => '#6366f1'];
$order  = ['Breakfast' => 1, 'Lunch' => 2, 'Dinner' => 3];
$events = [];
foreach ($stmt->get_result() as $row) {
    $events[] = [
        'id'    => $row['id'],
        'title' => $row['meal_type'] . ' – ' . $row['title'],
        'start' => $row['meal_date'],
        'allDay' => true,
        'color' => $colors[$row['meal_type']],
        'extendedProps' => [
            'order'    => $order[$row['meal_type']],
            'mealType' => $row['meal_type'],
            'recipe'   => $row['title'],
            'recipeId' => (int) $row['recipe_id'],
            'note'     => $row['note'],
        ],
    ];
}

header('Content-Type: application/json');
echo json_encode($events);
