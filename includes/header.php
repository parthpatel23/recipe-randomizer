<?php
/** @var string $pageTitle */
$pageTitle = $pageTitle ?? 'Recipe Randomizer';
$extraHead = $extraHead ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · Recipe Randomizer</title>
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
  <?= $extraHead ?>
</head>
<body>
<?php if (is_logged_in()): ?>
<nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm mb-4">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="index.php"><span class="brand-dot">🍳</span> Recipe Randomizer</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <?php $here = basename($_SERVER['SCRIPT_NAME']); ?>
      <ul class="navbar-nav ms-auto gap-md-1">
        <li class="nav-item"><a class="nav-link <?= $here === 'index.php' ? 'active' : '' ?>" href="index.php"><i class="bi bi-basket"></i> Pantry</a></li>
        <li class="nav-item"><a class="nav-link <?= in_array($here, ['find_recipe.php', 'recipe.php'], true) ? 'active' : '' ?>" href="find_recipe.php"><i class="bi bi-search"></i> Find Recipe</a></li>
        <li class="nav-item"><a class="nav-link <?= $here === 'add_recipe.php' ? 'active' : '' ?>" href="add_recipe.php"><i class="bi bi-plus-circle"></i> Add Recipe</a></li>
        <li class="nav-item"><a class="nav-link <?= $here === 'meal_plan.php' ? 'active' : '' ?>" href="meal_plan.php"><i class="bi bi-calendar3"></i> Meal Plan</a></li>
        <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</nav>
<?php endif; ?>
<main class="container pb-5">
<?= show_flash() ?>
