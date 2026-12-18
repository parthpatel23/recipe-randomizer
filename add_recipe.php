<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$userId = current_user_id();

$errors = [];
$old = ['title' => '', 'description' => '', 'instructions' => '', 'vegetarian' => false, 'ing' => [], 'qty' => [], 'new_name' => [], 'new_qty' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old['title']        = trim($_POST['title'] ?? '');
    $old['description']  = trim($_POST['description'] ?? '');
    $old['instructions'] = trim($_POST['instructions'] ?? '');
    $old['vegetarian']   = isset($_POST['vegetarian']);
    $old['ing']          = array_map('intval', (array) ($_POST['ing'] ?? []));
    $old['qty']          = (array) ($_POST['qty'] ?? []);
    $old['new_name']     = (array) ($_POST['new_name'] ?? []);
    $old['new_qty']      = (array) ($_POST['new_qty'] ?? []);

    if ($old['title'] === '' || mb_strlen($old['title']) > 150) {
        $errors[] = 'Recipe title is required (up to 150 characters).';
    }
    if ($old['instructions'] === '') {
        $errors[] = 'Instructions are required.';
    }

    // Collect chosen ingredients: [ingredient_id => quantity]
    $ingredients = [];
    foreach ($old['ing'] as $ingId) {
        $ingredients[$ingId] = mb_substr(trim((string) ($old['qty'][$ingId] ?? '')), 0, 100);
    }
    $newOnes = [];
    foreach ($old['new_name'] as $k => $name) {
        $name = trim((string) $name);
        if ($name !== '') {
            $newOnes[] = [mb_substr($name, 0, 100), mb_substr(trim((string) ($old['new_qty'][$k] ?? '')), 0, 100)];
        }
    }
    if (!$ingredients && !$newOnes) {
        $errors[] = 'Select at least one ingredient.';
    }

    if (!$errors) {
        $conn->begin_transaction();
        try {
            foreach ($newOnes as [$name, $qty]) {
                $ingredients[ingredient_id($conn, $name)] = $qty;
            }

            // Insert recipe
            $veg = $old['vegetarian'] ? 1 : 0;
            $stmt = $conn->prepare('INSERT INTO recipes (title, description, instructions, vegetarian, created_by) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssii', $old['title'], $old['description'], $old['instructions'], $veg, $userId);
            $stmt->execute();
            $recipeId = (int) $stmt->insert_id;

            // Insert linked ingredients
            $q = $conn->prepare('INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity) VALUES (?, ?, ?)');
            foreach ($ingredients as $ingId => $qty) {
                $q->bind_param('iis', $recipeId, $ingId, $qty);
                $q->execute();
            }
            $conn->commit();
            flash('success', 'Recipe added!');
            redirect('recipe.php?id=' . $recipeId);
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $errors[] = 'Could not save the recipe. Please check the ingredients and try again.';
        }
    }
}

// Ingredients grouped by category for the checklist
$grouped = [];
foreach ($conn->query('SELECT id, name, category FROM ingredients ORDER BY category, name') as $row) {
    $grouped[$row['category']][] = $row;
}

$pageTitle = 'Add New Recipe';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h2 fw-semibold mb-4">Add New Recipe</h1>

<div class="card shadow-sm">
  <div class="card-body p-4">
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="title">Recipe Title *</label>
        <input class="form-control" id="title" name="title" value="<?= e($old['title']) ?>" placeholder="e.g., Spicy Veg Curry" required maxlength="150">
      </div>
      <div class="mb-3">
        <label class="form-label" for="description">Description (Optional)</label>
        <textarea class="form-control" id="description" name="description" rows="2" placeholder="Brief description"><?= e($old['description']) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label" for="instructions">Instructions *</label>
        <textarea class="form-control" id="instructions" name="instructions" rows="5" placeholder="Step-by-step cooking instructions" required><?= e($old['instructions']) ?></textarea>
      </div>
      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" role="switch" id="vegetarian" name="vegetarian" <?= $old['vegetarian'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="vegetarian">Vegetarian</label>
      </div>

      <h2 class="h6 fw-semibold">Select Ingredients *</h2>
      <p class="small text-muted">Tick each ingredient and enter how much is needed.</p>
      <div class="row g-3 mb-4">
        <?php foreach ($grouped as $category => $items): ?>
          <div class="col-md-6 col-xl-4">
            <fieldset class="ingredient-group h-100">
              <legend class="h6"><?= e($category) ?></legend>
              <?php foreach ($items as $it): $checked = in_array((int) $it['id'], $old['ing'], true); ?>
                <div class="d-flex align-items-center gap-2 mb-2">
                  <input class="form-check-input mt-0 ing-check" type="checkbox" name="ing[]" value="<?= (int) $it['id'] ?>" id="ing<?= (int) $it['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                  <label class="form-check-label flex-grow-1" for="ing<?= (int) $it['id'] ?>"><?= e($it['name']) ?></label>
                  <input class="form-control form-control-sm qty-input" name="qty[<?= (int) $it['id'] ?>]" value="<?= e($old['qty'][$it['id']] ?? '') ?>" placeholder="Quantity" aria-label="Quantity of <?= e($it['name']) ?>" maxlength="100">
                </div>
              <?php endforeach; ?>
            </fieldset>
          </div>
        <?php endforeach; ?>
      </div>

      <h2 class="h6 fw-semibold">Ingredient not in the list?</h2>
      <div class="row g-2 mb-4">
        <?php for ($k = 0; $k < 3; $k++): ?>
          <div class="col-md-4 d-flex gap-2">
            <input class="form-control" name="new_name[]" value="<?= e($old['new_name'][$k] ?? '') ?>" placeholder="New ingredient" aria-label="New ingredient <?= $k + 1 ?>" maxlength="100">
            <input class="form-control" name="new_qty[]" value="<?= e($old['new_qty'][$k] ?? '') ?>" placeholder="Qty" aria-label="Quantity for new ingredient <?= $k + 1 ?>" style="max-width:110px" maxlength="100">
          </div>
        <?php endfor; ?>
      </div>

      <button class="btn btn-gradient px-5" type="submit">Save Recipe</button>
    </form>
  </div>
</div>
<?php
$extraScripts = <<<'JS'
<script>
// Ticking happens automatically when you type a quantity
document.querySelectorAll('.qty-input').forEach(function (input) {
  input.addEventListener('input', function () {
    var box = input.parentElement.querySelector('.ing-check');
    if (input.value.trim() !== '') box.checked = true;
  });
});
</script>
JS;
require __DIR__ . '/includes/footer.php';
?>
