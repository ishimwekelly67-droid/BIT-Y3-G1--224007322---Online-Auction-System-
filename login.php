<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('/index.php');
}
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT user_id, username, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash'], $user['is_active']);
        $_SESSION['user'] = $user;
        set_flash('success', 'Welcome back, ' . $user['username'] . '.');
        redirect(match ($user['role']) {
            'admin' => '/admin/dashboard.php',
            'seller' => '/seller/dashboard.php',
            default => '/bidder/dashboard.php',
        });
    }
    $error = 'Email or password is incorrect.';
}
$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout">
    <div class="auth-aside"><span class="eyebrow">Welcome back</span><h1>Your next great find is one bid away.</h1><p>Sign in to manage your auctions, follow bids and discover new listings.</p></div>
    <div class="panel auth-panel">
        <h2>Sign in</h2><p class="muted">Use your registered email and password.</p>
        <?php if ($error): ?><div class="form-errors"><p><?= e($error) ?></p></div><?php endif; ?>
        <form method="post" class="form-stack">
            <?= csrf_field() ?>
            <label>Email address<input type="email" name="email" required autocomplete="email" value="<?= e($email) ?>"></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="button button-block" type="submit">Sign in</button>
        </form>
        <p class="auth-switch">New to BidSquare? <a href="<?= e(BASE_URL) ?>/register.php">Create an account</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
