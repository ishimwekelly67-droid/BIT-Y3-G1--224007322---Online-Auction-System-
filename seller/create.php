<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$user = require_role('seller');
$errors = [];
$title = '';
$description = '';
$category = '';
$price = '';
$endTime = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $price = trim((string) ($_POST['starting_price'] ?? ''));
    $endTime = trim((string) ($_POST['end_time'] ?? ''));
    $endTimestamp = strtotime($endTime);
    if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
        $errors[] = 'Title must be between 3 and 150 characters.';
    }
    if (mb_strlen($description) < 20 || mb_strlen($description) > 10000) {
        $errors[] = 'Description must be between 20 and 10,000 characters.';
    }
    if ($category === '' || mb_strlen($category) > 80) {
        $errors[] = 'Enter a category up to 80 characters.';
    }
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $price) || (float) $price <= 0) {
        $errors[] = 'Enter a starting price greater than zero (up to two decimal places).';
    }
    if (!$endTimestamp || $endTimestamp <= time() + 300) {
        $errors[] = 'Closing time must be at least five minutes from now.';
    }

    $imageName = null;
    if (!$errors) {
        try {
            $imageName = upload_item_image($_FILES['image'] ?? []);
            $stmt = db()->prepare('INSERT INTO items (seller_id, title, description, category, image, starting_price, end_time) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$user['user_id'], $title, $description, $category, $imageName, number_format((float) $price, 2, '.', ''), date('Y-m-d H:i:s', $endTimestamp)]);
            set_flash('success', 'Your auction listing is live.');
            redirect('/seller/dashboard.php');
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}
$pageTitle = 'List an item';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading"><span class="eyebrow">Seller studio</span><h1>List an auction</h1><p class="muted">Give your item a great description and choose when bidding ends.</p></section>
<div class="panel form-panel">
    <?php if ($errors): ?><div class="form-errors"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form-stack">
        <?= csrf_field() ?>
        <label>Item title<input name="title" required maxlength="150" value="<?= e($title) ?>" placeholder="e.g. Vintage film camera"></label>
        <div class="form-grid"><label>Category<input name="category" required maxlength="80" list="category-suggestions" value="<?= e($category) ?>" placeholder="e.g. Collectibles"><datalist id="category-suggestions"><option>Art</option><option>Collectibles</option><option>Electronics</option><option>Fashion</option><option>Home</option><option>Jewellery</option><option>Other</option></datalist></label>
            <label>Starting price (RWF)<input type="number" name="starting_price" min="0.01" step="0.01" required value="<?= e($price) ?>" placeholder="10000"></label></div>
        <label>Description<textarea name="description" rows="6" required minlength="20" maxlength="10000" placeholder="Describe the item's condition, history and details buyers should know."><?= e($description) ?></textarea></label>
        <div class="form-grid"><label>Closing date and time<input type="datetime-local" name="end_time" required value="<?= e($endTime) ?>"></label><label>Item photograph <span class="muted">(optional, max 5 MB)</span><input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp"></label></div>
        <div class="form-actions"><a class="button button-quiet" href="<?= e(BASE_URL) ?>/seller/dashboard.php">Cancel</a><button type="submit" class="button">Publish auction</button></div>
    </form>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
