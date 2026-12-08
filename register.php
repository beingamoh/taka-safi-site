<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
if (current_user()) redirect('index.php');

$errors = []; $name = ''; $contact = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $contact = strtolower(trim($_POST['contact'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) $errors['name'] = 'Enter your full name (up to 100 characters).';
    $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL);
    $isPhone = preg_match('/^(\+?254|0)[17]\d{8}$/', $contact);
    if (!$isEmail && !$isPhone) $errors['contact'] = 'Enter a valid email or a Kenyan phone number such as 0712345678.';
    if (strlen($pass) < 8) $errors['password'] = 'Use at least 8 characters.';
    if ($pass !== $pass2) $errors['password2'] = 'The two passwords do not match.';

    if (!$errors) {
        $chk = db()->prepare('SELECT 1 FROM users WHERE contact = ?'); $chk->execute([$contact]);
        if ($chk->fetch()) {
            $errors['contact'] = 'An account with this email or phone already exists. Try signing in.';
        } else {
            $ins = db()->prepare('INSERT INTO users (name, contact, password_hash, role, created_at) VALUES (?, ?, ?, "resident", ?)');
            $ins->execute([$name, $contact, password_hash($pass, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            flash('ok', 'Your account is ready. You can now report waste.');
            redirect('report.php');
        }
    }
}
render_header('Create account', 'register');
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
?>
<div class="narrow">
<h1>Create your account</h1>
<form method="post" novalidate class="form">
  <?= csrf_field() ?>
  <label for="name">Full name</label>
  <input id="name" name="name" value="<?= e($name) ?>" autocomplete="name" required>
  <?= $err('name') ?>
  <label for="contact">Email or phone number</label>
  <input id="contact" name="contact" value="<?= e($contact) ?>" autocomplete="username" required>
  <?= $err('contact') ?>
  <label for="password">Password</label>
  <input id="password" type="password" name="password" autocomplete="new-password" required>
  <?= $err('password') ?>
  <label for="password2">Confirm password</label>
  <input id="password2" type="password" name="password2" autocomplete="new-password" required>
  <?= $err('password2') ?>
  <button class="btn">Create account</button>
  <p class="hint">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
</form>
</div>
<?php render_footer();
