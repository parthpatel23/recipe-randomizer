<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('SELECT id, username, password FROM users WHERE username = ? OR email = ?');
    $stmt->bind_param('ss', $login, $login);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        redirect('index.php');
    }
    $error = 'Incorrect username/email or password.';
}

$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="text-center mb-2 display-6">🍳</div>
  <h1 class="text-center fw-semibold mb-1">Welcome Back</h1>
  <p class="text-center text-muted mb-4">Log in to see what you can cook today.</p>
  <div class="card auth-card">
    <div class="card-body p-4">
      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="login">Username or Email</label>
          <input class="form-control" id="login" name="login" value="<?= e($login) ?>" required autocomplete="username">
        </div>
        <div class="mb-4">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-gradient w-100" type="submit">Login</button>
      </form>
      <p class="text-center mt-3 mb-0">New here? <a href="register.php">Create an account</a></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
