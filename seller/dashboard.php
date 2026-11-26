<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$user = require_login();
close_expired_auctions();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    if (!$itemId || (string) ($_POST['action'] ?? '') !== 'delete_item') {
        set_flash('error', 'Invalid listing action.');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare("SELECT item_id FROM items WHERE item_id = ? AND seller_id = ? AND status = 'active' FOR UPDATE");
            $lock->execute([$itemId, $user['user_id']]);
            if (!$lock->fetch()) {
                $pdo->rollBack();
                set_flash('error', 'This active listing could not be found.');
            } else {
                $history = $pdo->prepare(
                    'SELECT EXISTS(SELECT 1 FROM bids WHERE item_id = ?) OR
                            EXISTS(SELECT 1 FROM auctions WHERE item_id = ?)'
                );
                $history->execute([$itemId, $itemId]);
                if ((int) $history->fetchColumn() === 1) {
                    $delete = $pdo->prepare("UPDATE items SET status = 'removed' WHERE item_id = ?");
                    $delete->execute([$itemId]);
                    $pdo->commit();
                    set_flash('success', 'Listing removed from public view. Its bid history has been preserved.');
                } else {
                    $delete = $pdo->prepare('DELETE FROM items WHERE item_id = ?');
                    $delete->execute([$itemId]);
                    $pdo->commit();
                    set_flash('success', 'Listing deleted.');
                }
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
    redirect('/seller/dashboard.php');
}
$stmt = db()->prepare(
    "SELECT i.item_id, i.title, i.category, i.image, i.starting_price, i.end_time, i.status,
            COALESCE(MAX(b.amount), i.starting_price) AS current_bid, COUNT(b.bid_id) AS bid_count,
            a.winner_id, a.final_price, winner.username AS winner_name
     FROM items i LEFT JOIN bids b ON b.item_id = i.item_id
     LEFT JOIN auctions a ON a.item_id = i.item_id
     LEFT JOIN users winner ON winner.user_id = a.winner_id
     WHERE i.seller_id = ? GROUP BY i.item_id ORDER BY i.created_at DESC"
);
$stmt->execute([$user['user_id']]);
$items = $stmt->fetchAll();
$pageTitle = 'Seller dashboard';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading heading-with-action"><div><span class="eyebrow">Seller studio</span><h1>Your auctions</h1><p class="muted">Track your listings, bids and completed results.</p></div><a class="button" href="<?= e(BASE_URL) ?>/seller/create.php"><img class="icon-inline icon-light" src="<?= e(BASE_URL) ?>/assets/images/icons/plus.svg" alt=""> List an item</a></section>
<section class="section-block">
    <?php if ($items): ?><div class="table-wrap"><table><thead><tr><th>Item</th><th>Status</th><th>Current bid</th><th>Bids</th><th>Ends</th><th>Result</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($items as $item): ?><tr><td><div class="table-item"><img src="<?= e(item_image_url($item['image'])) ?>" alt=""><div><a href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $item['item_id'] ?>"><strong><?= e($item['title']) ?></strong></a><small><?= e($item['category']) ?></small></div></div></td><td><span class="status-pill status-<?= e($item['status']) ?>"><?= ucfirst(e($item['status'])) ?></span></td><td><?= e(format_money($item['current_bid'])) ?></td><td><?= (int) $item['bid_count'] ?></td><td><?= e(date('M j, Y · g:i A', strtotime($item['end_time']))) ?></td><td><?php if ($item['status'] === 'closed' && $item['winner_id']): ?><strong><?= e(format_money($item['final_price'])) ?></strong><small><?= e($item['winner_name']) ?></small><?php elseif ($item['status'] === 'closed'): ?>No bids<?php else: ?>—<?php endif; ?></td><td class="action-cell"><?php if ($item['status'] === 'active'): ?><a class="text-link" href="<?= e(BASE_URL) ?>/seller/edit.php?id=<?= (int) $item['item_id'] ?>">Edit</a><form method="post" class="inline-action" onsubmit="return confirm('Delete this listing? Listings with bid history will be removed from public view to preserve those records.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_item"><input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>"><button class="text-link danger-link" type="submit">Delete</button></form><?php elseif ($item['status'] === 'removed'): ?>Removed<?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><div class="empty-state"><div class="empty-icon"><img src="<?= e(BASE_URL) ?>/assets/images/icons/plus.svg" alt=""></div><h3>Your first auction starts here</h3><p>List an item and let bidders compete for it.</p><a class="button" href="<?= e(BASE_URL) ?>/seller/create.php">List an item</a></div><?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
