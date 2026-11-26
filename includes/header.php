<?php
$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$flash = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Discover unique finds and bid confidently with BidSquare.">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(BASE_URL) ?>/assets/images/favicon.svg">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= e(BASE_URL) ?>/index.php" aria-label="BidSquare home"><img src="<?= e(BASE_URL) ?>/assets/images/LOGO.png" alt="BidSquare"></a>
    <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false"><img src="<?= e(BASE_URL) ?>/assets/images/icons/menu.svg" alt=""></button>
    <nav class="main-nav" aria-label="Main navigation">
        <a href="<?= e(BASE_URL) ?>/index.php?status=active#auctions">Explore</a>
        <?php if ($user): ?>
            <a href="<?= e(BASE_URL) ?>/seller/dashboard.php">My listings</a>
            <?php if ($user['role'] === 'bidder'): ?><a href="<?= e(BASE_URL) ?>/bidder/dashboard.php">My bids</a><?php endif; ?>
            <?php if ($user['role'] === 'admin'): ?><a href="<?= e(BASE_URL) ?>/admin/dashboard.php">Admin</a><?php endif; ?>
            <span class="nav-user"><?= e($user['username']) ?></span>
            <form action="<?= e(BASE_URL) ?>/logout.php" method="post" class="inline-form"><?= csrf_field() ?><button class="nav-link" type="submit">Sign out</button></form>
        <?php else: ?>
            <a href="<?= e(BASE_URL) ?>/login.php">Sign in</a>
            <a class="button button-small" href="<?= e(BASE_URL) ?>/register.php">Create account</a>
        <?php endif; ?>
    </nav>
</header>
<main class="page-shell">
    <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>
