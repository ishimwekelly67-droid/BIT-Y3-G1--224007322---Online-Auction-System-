<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Listing not found.');
}

$lookup = db()->prepare(
    'SELECT i.*, (SELECT COUNT(*) FROM bids b WHERE b.item_id = i.item_id) AS bid_count
     FROM items i WHERE i.item_id = ?' . ($isAdmin ? '' : ' AND i.seller_id = ?')
);
$lookup->execute($isAdmin ? [$id] : [$id, $user['user_id']]);
$item = $lookup->fetch();
if (!$item || $item['status'] !== 'active') {
    http_response_code(404);
    exit('This active listing is not available to edit.');
}

$hasBids = (int) $item['bid_count'] > 0;
$errors = [];
$title = $item['title'];
$description = $item['description'];
$category = $item['category'];
$price = (string) $item['starting_price'];
$endTime = date('Y-m-d\TH:i', strtotime($item['end_time']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    if (!$hasBids) {
        $price = trim((string) ($_POST['starting_price'] ?? ''));
        $endTime = trim((string) ($_POST['end_time'] ?? ''));
    }

    if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
        $errors[] = 'Title must be between 3 and 150 characters.';
    }
    if (mb_strlen($description) < 20 || mb_strlen($description) > 10000) {
        $errors[] = 'Description must be between 20 and 10,000 characters.';
    }
    if ($category === '' || mb_strlen($category) > 80) {
        $errors[] = 'Enter a category up to 80 characters.';
    }
    $endTimestamp = strtotime($endTime);
    if (!$hasBids) {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $price) || (float) $price <= 0) {
            $errors[] = 'Enter a starting price greater than zero (up to two decimal places).';
        }
        if (!$endTimestamp || $endTimestamp <= time() + 300) {
            $errors[] = 'Closing time must be at least five minutes from now.';
        }
    }

    if (!$errors) {
        try {
            $newImage = upload_item_image($_FILES['image'] ?? []);
            if ($hasBids) {
                $save = db()->prepare(
                    'UPDATE items SET title = ?, description = ?, category = ?, image = COALESCE(?, image)
                     WHERE item_id = ?' . ($isAdmin ? '' : ' AND seller_id = ?') . " AND status = 'active'"
                );
                $save->execute($isAdmin
                    ? [$title, $description, $category, $newImage, $id]
                    : [$title, $description, $category, $newImage, $id, $user['user_id']]);
            } else {
                $save = db()->prepare(
                    'UPDATE items SET title = ?, description = ?, category = ?, image = COALESCE(?, image),
                     starting_price = ?, end_time = ? WHERE item_id = ?' . ($isAdmin ? '' : ' AND seller_id = ?') . " AND status = 'active'"
                );
                $save->execute(array_merge([
                    $title,
                    $description,
                    $category,
                    $newImage,
                    number_format((float) $price, 2, '.', ''),
                    date('Y-m-d H:i:s', $endTimestamp),
                    $id,
                ], $isAdmin ? [] : [$user['user_id']]));
            }
            if ($save->rowCount() > 0) {
                set_flash('success', 'Listing changes saved.');
                redirect($isAdmin ? '/admin/dashboard.php?tab=items' : '/seller/dashboard.php');
            }
            $lookup->execute($isAdmin ? [$id] : [$id, $user['user_id']]);
            $item = $lookup->fetch();
            if (!$item || $item['status'] !== 'active') {
                set_flash('error', 'This listing is no longer active and could not be edited.');
                redirect($isAdmin ? '/admin/dashboard.php?tab=items' : '/seller/dashboard.php');
            }
            set_flash('success', 'No listing details changed.');
            redirect($isAdmin ? '/admin/dashboard.php?tab=items' : '/seller/dashboard.php');
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}

$pageTitle = 'Edit listing';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading"><span class="eyebrow"><?= $isAdmin ? 'Administrator' : 'My listings' ?></span><h1>Edit listing</h1><p class="muted"><?= $hasBids ? 'This listing has bids. Starting price and closing time are locked to keep the auction fair.' : 'Update your item details before bidders place a bid.' ?></p></section>
<div class="panel form-panel">
    <?php if ($errors): ?><div class="form-errors"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form-stack">
        <?= csrf_field() ?>
        <label>Item title<input name="title" required maxlength="150" value="<?= e($title) ?>"></label>
        <div class="form-grid">
            <label>Category<input name="category" required maxlength="80" value="<?= e($category) ?>"></label>
            <label>Starting price (RWF)<input type="number" name="starting_price" min="0.01" step="0.01" required value="<?= e($price) ?>" <?= $hasBids ? 'disabled' : '' ?>></label>
        </div>
        <label>Description<textarea name="description" rows="6" required minlength="20" maxlength="10000"><?= e($description) ?></textarea></label>
        <div class="form-grid">
            <label>Closing date and time<input type="datetime-local" name="end_time" required value="<?= e($endTime) ?>" <?= $hasBids ? 'disabled' : '' ?>></label>
            <label>Replace photograph <span class="muted">(optional, max 5 MB)</span><input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
        </div>
        <div class="form-actions"><a class="button button-quiet" href="<?= e(BASE_URL) ?><?= $isAdmin ? '/admin/dashboard.php?tab=items' : '/seller/dashboard.php' ?>">Cancel</a><button type="submit" class="button">Save changes</button></div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
