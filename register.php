<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$username = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || mb_strlen($username) > 100) {
        $errors[] = 'Please enter a username (up to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $errors[] = 'That username or email is already registered.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $username, $email, $hash);
        $stmt->execute();
        $userId = (int) $stmt->insert_id;

        $stmt = $conn->prepare("INSERT INTO dietary_preferences (user_id, preference) VALUES (?, 'both')");
        $stmt->bind_param('i', $userId);
        $stmt->execute();

        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        flash('success', 'Welcome to Recipe Randomizer! Start by adding what you have in your pantry.');
        redirect('index.php');
    }
}

$pageTitle = 'Create Account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <h1 class="text-center fw-semibold mb-1">Create Account</h1>
  <p class="text-center text-muted mb-4">Join Recipe Randomizer to manage your pantry and discover recipes!</p>
  <div class="card auth-card">
    <div class="card-body p-4">
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2"><?= e($err) ?></div>
      <?php endforeach; ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="username">Username</label>
          <input class="form-control" id="username" name="username" value="<?= e($username) ?>" required maxlength="100" autocomplete="username">
        </div>
        <div class="mb-3">
          <label class="form-label" for="email">Email</label>
          <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>" required autocomplete="email">
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="mb-4">
          <label class="form-label" for="confirm_password">Confirm Password</label>
          <input class="form-control" id="confirm_password" name="confirm_password" type="password" required minlength="8" autocomplete="new-password">
        </div>
        <button class="btn btn-gradient w-100" type="submit">Register</button>
      </form>
      <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Login here</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
