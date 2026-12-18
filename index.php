<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name   = trim($_POST['ingredient'] ?? '');
        $amount = trim($_POST['amount'] ?? '');
        if ($name === '' || mb_strlen($name) > 100 || mb_strlen($amount) > 100) {
            flash('danger', 'Please enter an ingredient name (and an amount up to 100 characters).');
        } else {
            $ingId = ingredient_id($conn, $name, $_POST['category'] ?? 'Other');
            // Add new, or update the amount if it's already in the pantry
            $stmt = $conn->prepare(
                'INSERT INTO pantry (user_id, ingredient_id, amount) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE amount = VALUES(amount), added_at = CURRENT_TIMESTAMP'
            );
            $stmt->bind_param('iis', $userId, $ingId, $amount);
            $stmt->execute();
            flash('success', $stmt->affected_rows === 1 ? 'Added to your pantry.' : 'Pantry amount updated.');
        }
    } elseif ($action === 'remove') {
        $id = (int) ($_POST['pantry_id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM pantry WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $id, $userId);
        $stmt->execute();
        flash('info', 'Removed from your pantry.');
    }
    redirect('index.php');
}

// Pantry list
$stmt = $conn->prepare(
    'SELECT p.id, i.name, i.category, p.amount, p.added_at
     FROM pantry p JOIN ingredients i ON i.id = p.ingredient_id
     WHERE p.user_id = ? ORDER BY i.name'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$pantry = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Recipes ranked by how many of their ingredients are in the pantry
$stmt = $conn->prepare(
    'SELECT * FROM (
        SELECT r.id, r.title, r.vegetarian, COUNT(ri.id) AS total,
               SUM(ri.ingredient_id IN (SELECT ingredient_id FROM pantry WHERE user_id = ?)) AS have
        FROM recipes r JOIN recipe_ingredients ri ON ri.recipe_id = r.id
        GROUP BY r.id, r.title, r.vegetarian
     ) AS ranked
     WHERE have > 0
     ORDER BY have / total DESC, have DESC, title LIMIT 4'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$suggestions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$allIngredients = $conn->query('SELECT name FROM ingredients ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$categories = ['Vegetables', 'Grains', 'Spices', 'Meat', 'Dairy', 'Other'];

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
  <h1 class="h2 fw-semibold mb-0">Welcome, <?= e($_SESSION['username']) ?>!</h1>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-sm btn-purple" href="find_recipe.php"><i class="bi bi-search"></i> Find Recipe</a>
    <a class="btn btn-sm btn-success" href="add_recipe.php"><i class="bi bi-plus-circle"></i> Add Recipe</a>
    <a class="btn btn-sm btn-warning" href="meal_plan.php"><i class="bi bi-calendar3"></i> Meal Plan</a>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white fw-semibold">Add Ingredient to Pantry</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <div class="mb-3">
            <label class="form-label" for="ingredient">Ingredient Name</label>
            <input class="form-control" id="ingredient" name="ingredient" list="ingredient-list" placeholder="e.g., Tomato" required maxlength="100">
            <datalist id="ingredient-list">
              <?php foreach ($allIngredients as $ing): ?>
                <option value="<?= e($ing['name']) ?>">
              <?php endforeach; ?>
            </datalist>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-7">
              <label class="form-label" for="amount">Amount</label>
              <input class="form-control" id="amount" name="amount" placeholder="e.g., 2 pcs" maxlength="100">
            </div>
            <div class="col-5">
              <label class="form-label" for="category">Category</label>
              <select class="form-select" id="category" name="category">
                <?php foreach ($categories as $c): ?>
                  <option><?= e($c) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-text mb-3">Adding an ingredient that's already in your pantry updates its amount.</div>
          <button class="btn btn-gradient-green w-100" type="submit">Add Ingredient</button>
        </form>
      </div>
    </div>

    <div class="card shadow-sm mt-4">
      <div class="card-header fw-semibold"><i class="bi bi-lightning-charge text-warning"></i> You can almost cook…</div>
      <ul class="list-group list-group-flush">
        <?php if (!$suggestions): ?>
          <li class="list-group-item text-muted">Add a few ingredients to see suggestions.</li>
        <?php endif; ?>
        <?php foreach ($suggestions as $s): $pct = (int) round($s['have'] / $s['total'] * 100); ?>
          <li class="list-group-item">
            <div class="d-flex justify-content-between align-items-center">
              <a class="fw-medium text-decoration-none" href="recipe.php?id=<?= (int) $s['id'] ?>"><?= e($s['title']) ?></a>
              <small class="text-muted"><?= (int) $s['have'] ?>/<?= (int) $s['total'] ?> ingredients</small>
            </div>
            <div class="progress mt-2" style="height:6px" role="progressbar" aria-label="<?= e($s['title']) ?> ingredients in pantry" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
              <div class="progress-bar <?= $pct === 100 ? 'bg-success' : '' ?>" style="width:<?= $pct ?>%"></div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white fw-semibold d-flex justify-content-between">
        <span>Your Pantry</span><span class="badge bg-light text-dark"><?= count($pantry) ?> items</span>
      </div>
      <div class="card-body">
        <?php if (!$pantry): ?>
          <p class="text-muted mb-0">Your pantry is empty. Add what you have in your kitchen to get recipe ideas.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
              <thead><tr><th>Ingredient</th><th>Amount</th><th class="d-none d-sm-table-cell">Added At</th><th>Action</th></tr></thead>
              <tbody>
              <?php foreach ($pantry as $p): ?>
                <tr>
                  <td><?= e($p['name']) ?> <small class="text-muted d-block"><?= e($p['category']) ?></small></td>
                  <td><?= e($p['amount']) ?></td>
                  <td class="d-none d-sm-table-cell"><small><?= e($p['added_at']) ?></small></td>
                  <td>
                    <form method="post" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="pantry_id" value="<?= (int) $p['id'] ?>">
                      <button class="btn btn-sm btn-danger" type="submit" aria-label="Remove <?= e($p['name']) ?>">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
