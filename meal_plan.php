<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$recipes = $conn->query('SELECT id, title FROM recipes ORDER BY title')->fetch_all(MYSQLI_ASSOC);
$initialDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');

$pageTitle = 'Meal Plan';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
  <h1 class="h2 fw-semibold mb-0">Meal Plan Calendar</h1>
  <a class="btn btn-outline-primary" href="export_meal_plan.php" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i> Export Meal Plan as PDF</a>
</div>

<div class="row g-4">
  <div class="col-lg-4 order-lg-2">
    <div class="card shadow-sm">
      <div class="card-header fw-semibold"><i class="bi bi-calendar-plus"></i> Plan a Meal</div>
      <div class="card-body">
        <form id="meal-form" method="post" action="save_meal_plan.php">
          <?= csrf_field() ?>
          <div class="mb-2">
            <label class="form-label small" for="recipe_id">Recipe</label>
            <select class="form-select" id="recipe_id" name="recipe_id" required>
              <?php foreach ($recipes as $r): ?>
                <option value="<?= (int) $r['id'] ?>"><?= e($r['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small" for="meal_date">Date</label>
              <input class="form-control" type="date" id="meal_date" name="meal_date" value="<?= e($initialDate) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label small" for="meal_type">Meal</label>
              <select class="form-select" id="meal_type" name="meal_type">
                <option>Breakfast</option><option selected>Lunch</option><option>Dinner</option>
              </select>
            </div>
          </div>
          <label class="form-label small" for="note">Note (optional)</label>
          <input class="form-control mb-3" id="note" name="note" maxlength="255">
          <button class="btn btn-warning w-100" type="submit">Add to Calendar</button>
        </form>
        <p class="small text-muted mt-3 mb-0">Tip: click a day on the calendar to pick that date, or click a meal to see or remove it.</p>
        <div class="d-flex gap-3 small mt-3">
          <span><span class="legend" style="background:#f59e0b"></span> Breakfast</span>
          <span><span class="legend" style="background:#10b981"></span> Lunch</span>
          <span><span class="legend" style="background:#6366f1"></span> Dinner</span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-8 order-lg-1">
    <div class="card shadow-sm">
      <div class="card-body">
        <div id="calendar"></div>
      </div>
    </div>
  </div>
</div>

<!-- Meal details -->
<div class="modal fade" id="mealModal" tabindex="-1" aria-labelledby="mealModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5" id="mealModalTitle">Meal</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-1"><strong id="mealModalRecipe"></strong></p>
        <p class="text-muted small mb-1" id="mealModalDate"></p>
        <p class="mb-0" id="mealModalNote"></p>
      </div>
      <div class="modal-footer">
        <a class="btn btn-outline-secondary" id="mealModalView" href="#">View Recipe</a>
        <button type="button" class="btn btn-danger" id="mealModalDelete">Remove</button>
      </div>
    </div>
  </div>
</div>
<?php
$csrf = json_encode(csrf_token());
$initial = json_encode($initialDate);
$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var csrf = {$csrf};
  var modal = new bootstrap.Modal(document.getElementById('mealModal'));
  var current = null;

  var calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
    initialView: 'dayGridMonth',
    initialDate: {$initial},
    height: 'auto',
    headerToolbar: { left: 'title', right: 'today prev,next' },
    events: 'meal_events.php',
    eventOrder: 'order',
    dateClick: function (info) {
      document.getElementById('meal_date').value = info.dateStr;
      document.getElementById('recipe_id').focus();
    },
    eventClick: function (info) {
      current = info.event;
      var p = info.event.extendedProps;
      document.getElementById('mealModalTitle').textContent = p.mealType;
      document.getElementById('mealModalRecipe').textContent = p.recipe;
      document.getElementById('mealModalDate').textContent = info.event.start.toDateString();
      document.getElementById('mealModalNote').textContent = p.note ? 'Note: ' + p.note : '';
      document.getElementById('mealModalView').href = 'recipe.php?id=' + p.recipeId;
      modal.show();
    }
  });
  calendar.render();

  // Add without reloading the page
  document.getElementById('meal-form').addEventListener('submit', function (e) {
    e.preventDefault();
    fetch('save_meal_plan.php', { method: 'POST', body: new FormData(this), headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        showToast(res.message, res.success);
        if (res.success) {
          calendar.gotoDate(document.getElementById('meal_date').value);
          calendar.refetchEvents();
          document.getElementById('note').value = '';
        }
      })
      .catch(function () { showToast('Could not save. Please try again.', false); });
  });

  document.getElementById('mealModalDelete').addEventListener('click', function () {
    if (!current) return;
    var body = new FormData();
    body.append('csrf', csrf);
    body.append('meal_id', current.id);
    fetch('delete_meal.php', { method: 'POST', body: body, headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.success) { current.remove(); modal.hide(); showToast('Meal removed.', true); }
      });
  });

  function showToast(message, ok) {
    var el = document.createElement('div');
    el.className = 'alert alert-' + (ok ? 'success' : 'danger') + ' toast-alert shadow';
    el.setAttribute('role', 'status');
    el.textContent = message;
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 3000);
  }
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
