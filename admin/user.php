<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$admin = require_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$editing = $id !== null && $id !== false;
$user = null;
if ($editing) {
    $lookup = db()->prepare('SELECT user_id, username, email, role FROM users WHERE user_id = ?');
    $lookup->execute([$id]);
    $user = $lookup->fetch();
    if (!$user) {
        http_response_code(404);
        exit('Account not found.');
    }
}

$errors = [];
$username = $user['username'] ?? '';
$email = $user['email'] ?? '';
$role = $user['role'] ?? 'bidder';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $role = (string) ($_POST['role'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (mb_strlen($username) < 3 || mb_strlen($username) > 60) {
        $errors[] = 'Name must be between 3 and 60 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!in_array($role, ['admin', 'seller', 'bidder'], true)) {
        $errors[] = 'Choose a valid account role.';
    }
    if (!$editing && strlen($password) < 8) {
        $errors[] = 'A password of at least 8 characters is required for a new account.';
    } elseif ($editing && $password !== '' && strlen($password) < 8) {
        $errors[] = 'A new password must be at least 8 characters.';
    }

    if (!$errors) {
        try {
            if ($editing) {
                if ($password !== '') {
                    $save = db()->prepare('UPDATE users SET username = ?, email = ?, role = ?, password_hash = ? WHERE user_id = ?');
                    $save->execute([$username, $email, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    $save = db()->prepare('UPDATE users SET username = ?, email = ?, role = ? WHERE user_id = ?');
                    $save->execute([$username, $email, $role, $id]);
                }
                set_flash('success', 'Account details updated.');
            } else {
                $save = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $save->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                set_flash('success', 'Account created.');
            }
            redirect('/admin/dashboard.php?tab=users');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'That email or username is already in use.';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = $editing ? 'Edit account' : 'Add account';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading"><span class="eyebrow">Account management</span><h1><?= $editing ? 'Edit account' : 'Create an account' ?></h1><p class="muted">Update account details and access role.</p></section>
<div class="panel form-panel">
    <?php if ($errors): ?><div class="form-errors"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Name<input name="username" required minlength="3" maxlength="60" value="<?= e($username) ?>"></label>
        <label>Email address<input type="email" name="email" required maxlength="190" value="<?= e($email) ?>"></label>
        <label>Role<select name="role" required><option value="bidder" <?= $role === 'bidder' ? 'selected' : '' ?>>Bidder</option><option value="seller" <?= $role === 'seller' ? 'selected' : '' ?>>Seller</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option></select></label>
        <label><?= $editing ? 'New password (leave blank to keep current password)' : 'Password' ?><input type="password" name="password" <?= $editing ? '' : 'required' ?> minlength="8" autocomplete="new-password"></label>
        <div class="form-actions"><a class="button button-quiet" href="<?= e(BASE_URL) ?>/admin/dashboard.php?tab=users">Cancel</a><button type="submit" class="button"><?= $editing ? 'Save changes' : 'Create account' ?></button></div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
