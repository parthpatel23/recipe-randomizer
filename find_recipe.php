<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$userId = current_user_id();

$prefLabels = ['both' => 'Both (Veg & Non-Veg)', 'veg' => 'Vegetarian only', 'nonveg' => 'Non-Vegetarian only'];
$preference = get_preference($conn, $userId);

/** SQL condition for a dietary preference (safe: fixed strings only). */
function diet_sql(string $pref): string
{
    return $pref === 'veg' ? ' AND r.vegetarian = 1' : ($pref === 'nonveg' ? ' AND r.vegetarian = 0' : '');
}

$random = null;
$randomNote = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $newPref = $_POST['preference'] ?? 'both';
    if (isset($prefLabels[$newPref])) {
        $preference = $newPref;
        $stmt = $conn->prepare(
            'INSERT INTO dietary_preferences (user_id, preference) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE preference = VALUES(preference)'
        );
        $stmt->bind_param('is', $userId, $preference);
        $stmt->execute();
    }

    // Random Recipe Algorithm: pick a random recipe that uses something from the pantry
    $stmt = $conn->prepare(
        'SELECT r.id, r.title, r.description, r.vegetarian, COUNT(*) AS matches
         FROM recipes r
         JOIN recipe_ingredients ri ON r.id = ri.recipe_id
         WHERE ri.ingredient_id IN (SELECT ingredient_id FROM pantry WHERE user_id = ?)'
         . diet_sql($preference) . '
         GROUP BY r.id, r.title, r.description, r.vegetarian
         HAVING matches > 0
         ORDER BY RAND()
         LIMIT 1'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $random = $stmt->get_result()->fetch_assoc();

    if ($random) {
        $randomNote = 'Uses ' . $random['matches'] . ' ingredient' . ($random['matches'] == 1 ? '' : 's') . ' from your pantry.';
    } else {
        // Nothing matches the pantry: fall back to any recipe for this preference
        $random = $conn->query('SELECT r.id, r.title, r.description, r.vegetarian FROM recipes r WHERE 1=1' . diet_sql($preference) . ' ORDER BY RAND() LIMIT 1')->fetch_assoc();
        $randomNote = 'Nothing in your pantry matches yet, so here’s a random pick.';
    }
}

// Keyword search across title, description and ingredient names
$search = trim($_GET['search'] ?? '');
$results = [];
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $conn->prepare(
        'SELECT DISTINCT r.id, r.title, r.description, r.vegetarian
         FROM recipes r
         LEFT JOIN recipe_ingredients ri ON ri.recipe_id = r.id
         LEFT JOIN ingredients i ON i.id = ri.ingredient_id
         WHERE (r.title LIKE ? OR r.description LIKE ? OR i.name LIKE ?)' . diet_sql($preference) . '
         ORDER BY r.title'
    );
    $stmt->bind_param('sss', $like, $like, $like);
} else {
    // "View all matches": every recipe that uses something from the pantry
    $stmt = $conn->prepare(
        'SELECT r.id, r.title, r.description, r.vegetarian, COUNT(*) AS matches
         FROM recipes r JOIN recipe_ingredients ri ON r.id = ri.recipe_id
         WHERE ri.ingredient_id IN (SELECT ingredient_id FROM pantry WHERE user_id = ?)' . diet_sql($preference) . '
         GROUP BY r.id, r.title, r.description, r.vegetarian ORDER BY matches DESC, r.title'
    );
    $stmt->bind_param('i', $userId);
}
$stmt->execute();
$results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

function veg_badge($veg): string
{
    return $veg ? '<span class="badge bg-success">Veg</span>' : '<span class="badge bg-danger">Non-Veg</span>';
}

$pageTitle = 'Find a Recipe';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h2 fw-semibold mb-4">Find a Recipe</h1>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <form method="get" class="d-flex gap-2" role="search">
          <label class="visually-hidden" for="search">Search recipes</label>
          <input class="form-control" id="search" name="search" value="<?= e($search) ?>" placeholder="Search by recipe or ingredient, e.g. Rice">
          <button class="btn btn-purple px-4" type="submit">Search</button>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white fw-semibold">
        <?= $search !== '' ? 'Search Results for “' . e($search) . '”' : 'Recipes You Can Make From Your Pantry' ?>
        <span class="badge bg-light text-dark ms-1"><?= count($results) ?></span>
      </div>
      <div class="card-body">
        <?php if (!$results): ?>
          <p class="text-muted mb-0">
            <?= $search !== '' ? 'No recipes found. Try another word.' : 'No matches yet — add ingredients to your pantry or search above.' ?>
          </p>
        <?php endif; ?>
        <?php foreach ($results as $r): ?>
          <div class="recipe-item">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h2 class="h5 mb-0"><?= e($r['title']) ?></h2> <?= veg_badge($r['vegetarian']) ?>
              <?php if (isset($r['matches'])): ?>
                <span class="badge text-bg-light border"><?= (int) $r['matches'] ?> in pantry</span>
              <?php endif; ?>
            </div>
            <p class="text-muted small my-2"><?= e($r['description']) ?></p>
            <a class="btn btn-sm btn-purple" href="recipe.php?id=<?= (int) $r['id'] ?>">View Details</a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm random-card">
      <div class="card-body text-center p-4">
        <div class="display-5 mb-2">🎲</div>
        <h2 class="h4 fw-semibold">Can’t decide?</h2>
        <p class="text-muted">Let Recipe Randomizer pick something you can cook with what’s in your pantry.</p>
        <form method="post">
          <?= csrf_field() ?>
          <label class="form-label fw-medium" for="preference">Dietary Preference:</label>
          <select class="form-select mb-3" id="preference" name="preference">
            <?php foreach ($prefLabels as $val => $label): ?>
              <option value="<?= e($val) ?>" <?= $val === $preference ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-gradient-green btn-lg w-100" type="submit"><i class="bi bi-shuffle"></i> Find Random Recipe</button>
        </form>

        <?php if ($random): ?>
          <div class="random-result mt-4 text-start" aria-live="polite">
            <small class="text-uppercase text-muted fw-semibold">Today you could cook</small>
            <div class="d-flex align-items-center gap-2 flex-wrap mt-1">
              <h3 class="h4 mb-0"><?= e($random['title']) ?></h3> <?= veg_badge($random['vegetarian']) ?>
            </div>
            <p class="small text-muted my-2"><?= e($random['description']) ?></p>
            <p class="small mb-3"><i class="bi bi-info-circle"></i> <?= e($randomNote) ?></p>
            <a class="btn btn-purple w-100" href="recipe.php?id=<?= (int) $random['id'] ?>">View Recipe</a>
          </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
          <div class="alert alert-warning mt-4 mb-0">No recipes match that preference yet. Try adding one!</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
