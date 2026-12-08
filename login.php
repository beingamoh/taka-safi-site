<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
if (current_user()) redirect('index.php');

$error = ''; $contact = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $contact = strtolower(trim($_POST['contact'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $_SESSION['fails'] = array_filter($_SESSION['fails'] ?? [], fn($t) => $t > time() - 600);

    if (count($_SESSION['fails']) >= 5) {
        $error = 'Too many failed attempts. Wait 10 minutes and try again.';
    } else {
        $st = db()->prepare('SELECT user_id, password_hash, role FROM users WHERE contact = ?');
        $st->execute([$contact]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['user_id'];
            unset($_SESSION['fails']);
            redirect($u['role'] === 'admin' ? 'admin/index.php' : 'my-reports.php');
        }
        $_SESSION['fails'][] = time();
        $error = 'The email/phone or password is not correct.';
    }
}
render_header('Sign in', 'login');
?>
<div class="narrow">
<h1>Sign in</h1>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label for="contact">Email or phone number</label>
  <input id="contact" name="contact" value="<?= e($contact) ?>" autocomplete="username" required>
  <label for="password">Password</label>
  <input id="password" type="password" name="password" autocomplete="current-password" required>
  <button class="btn">Sign in</button>
  <p class="hint">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</form>
</div>
<?php render_footer();
