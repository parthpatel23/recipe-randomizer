<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$userId = current_user_id();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare('SELECT * FROM recipes WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$recipe = $stmt->get_result()->fetch_assoc();

if (!$recipe) {
    http_response_code(404);
    $pageTitle = 'Recipe not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-warning">That recipe doesn’t exist. <a href="find_recipe.php">Back to Find Recipe</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Ingredients, marking which ones are already in the user's pantry
$stmt = $conn->prepare(
    'SELECT i.name, i.category, ri.quantity,
            EXISTS(SELECT 1 FROM pantry p WHERE p.user_id = ? AND p.ingredient_id = i.id) AS in_pantry
     FROM recipe_ingredients ri JOIN ingredients i ON i.id = ri.ingredient_id
     WHERE ri.recipe_id = ? ORDER BY in_pantry DESC, i.name'
);
$stmt->bind_param('ii', $userId, $id);
$stmt->execute();
$ingredients = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$have = count(array_filter($ingredients, fn($i) => $i['in_pantry']));

$pageTitle = $recipe['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
  <div>
    <a class="small text-decoration-none" href="find_recipe.php"><i class="bi bi-arrow-left"></i> Back to recipes</a>
    <h1 class="h2 fw-semibold mb-0 mt-1"><?= e($recipe['title']) ?>
      <?= $recipe['vegetarian'] ? '<span class="badge bg-success fs-6 align-middle">Veg</span>' : '<span class="badge bg-danger fs-6 align-middle">Non-Veg</span>' ?>
    </h1>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h6 text-uppercase text-muted">Description</h2>
        <p class="mb-0"><?= e($recipe['description'] ?: '—') ?></p>
      </div>
    </div>
    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6 text-uppercase text-muted">Instructions</h2>
        <div class="instructions"><?= nl2br(e($recipe['instructions'])) ?></div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm mb-4">
      <div class="card-header fw-semibold d-flex justify-content-between">
        <span>Ingredients</span>
        <span class="badge <?= $have === count($ingredients) ? 'bg-success' : 'bg-secondary' ?>"><?= $have ?>/<?= count($ingredients) ?> in pantry</span>
      </div>
      <ul class="list-group list-group-flush">
        <?php foreach ($ingredients as $ing): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span>
              <?= $ing['in_pantry'] ? '<i class="bi bi-check-circle-fill text-success" aria-label="In pantry"></i>' : '<i class="bi bi-circle text-muted" aria-label="Not in pantry"></i>' ?>
              <?= e($ing['name']) ?>
            </span>
            <span class="text-muted small"><?= e($ing['quantity']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="card shadow-sm">
      <div class="card-header fw-semibold"><i class="bi bi-calendar-plus"></i> Add to Meal Plan</div>
      <div class="card-body">
        <form method="post" action="save_meal_plan.php">
          <?= csrf_field() ?>
          <input type="hidden" name="recipe_id" value="<?= (int) $recipe['id'] ?>">
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small" for="meal_date">Date</label>
              <input class="form-control" type="date" id="meal_date" name="meal_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label small" for="meal_type">Meal</label>
              <select class="form-select" id="meal_type" name="meal_type">
                <option>Breakfast</option><option selected>Lunch</option><option>Dinner</option>
              </select>
            </div>
          </div>
          <label class="form-label small" for="note">Note (optional)</label>
          <input class="form-control mb-3" id="note" name="note" maxlength="255" placeholder="e.g., Make extra for tomorrow">
          <button class="btn btn-warning w-100" type="submit">Add to Meal Plan</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
