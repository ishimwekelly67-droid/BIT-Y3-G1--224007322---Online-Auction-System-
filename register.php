<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('/index.php');
}
$errors = [];
$username = '';
$email = '';
$role = 'bidder';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $role = (string) ($_POST['role'] ?? 'bidder');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($username) < 3 || mb_strlen($username) > 60) {
        $errors[] = 'Username must be between 3 and 60 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!in_array($role, ['seller', 'bidder'], true)) {
        $errors[] = 'Choose a valid account type.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The passwords do not match.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['user_id' => (int) db()->lastInsertId(), 'username' => $username, 'email' => $email, 'role' => $role];
            set_flash('success', 'Your account is ready. Welcome to BidSquare!');
            redirect($role === 'seller' ? '/seller/dashboard.php' : '/bidder/dashboard.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'That username or email is already registered.';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout">
    <div class="auth-aside"><span class="eyebrow">Join the community</span><h1>Good finds go to the highest bidder.</h1><p>Create an account to list something special or compete for items you love.</p></div>
    <div class="panel auth-panel">
        <h2>Create your account</h2><p class="muted">Get started in less than a minute.</p>
        <?php if ($errors): ?><div class="form-errors"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_field() ?>
            <label>Username<input name="username" required minlength="3" maxlength="60" autocomplete="username" value="<?= e($username) ?>"></label>
            <label>Email address<input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= e($email) ?>"></label>
            <label>Account type<select name="role"><option value="bidder" <?= $role === 'bidder' ? 'selected' : '' ?>>Bidder</option><option value="seller" <?= $role === 'seller' ? 'selected' : '' ?>>Seller</option></select></label>
            <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Confirm password<input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></label>
            <button class="button button-block" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="<?= e(BASE_URL) ?>/login.php">Sign in</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
