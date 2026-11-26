<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$admin = require_role('admin');
close_expired_auctions();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete_item') {
        $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
        if (!$itemId) {
            set_flash('error', 'Invalid listing.');
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT item_id, status FROM items WHERE item_id = ? FOR UPDATE');
                $lock->execute([$itemId]);
                $item = $lock->fetch();
                if (!$item) {
                    $pdo->rollBack();
                    set_flash('error', 'The listing could not be found.');
                } else {
                    $history = $pdo->prepare(
                        'SELECT EXISTS(SELECT 1 FROM bids WHERE item_id = ?) OR
                                EXISTS(SELECT 1 FROM auctions WHERE item_id = ?)'
                    );
                    $history->execute([$itemId, $itemId]);
                    if ((int) $history->fetchColumn() === 1) {
                        $stmt = $pdo->prepare("UPDATE items SET status = 'removed' WHERE item_id = ?");
                        $stmt->execute([$itemId]);
                        $pdo->commit();
                        set_flash('success', 'Listing removed from public view. Its bid and auction history was preserved.');
                    } else {
                        $stmt = $pdo->prepare('DELETE FROM items WHERE item_id = ?');
                        $stmt->execute([$itemId]);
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
    } elseif ($action === 'change_role') {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $role = (string) ($_POST['role'] ?? '');
        if ($userId && $userId !== (int) $admin['user_id'] && in_array($role, ['seller', 'bidder'], true)) {
            $stmt = db()->prepare("UPDATE users SET role = ? WHERE user_id = ? AND role <> 'admin'");
            $stmt->execute([$role, $userId]);
            set_flash('success', 'User account type updated.');
        } else {
            set_flash('error', 'That account change is not allowed.');
        }
    } elseif ($action === 'delete_user') {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        if (!$userId || $userId === (int) $admin['user_id']) {
            set_flash('error', 'You cannot delete your own account.');
        } else {
            $referenceCheck = db()->prepare(
                'SELECT
                    EXISTS(SELECT 1 FROM items WHERE seller_id = ?) OR
                    EXISTS(SELECT 1 FROM bids WHERE bidder_id = ?) OR
                    EXISTS(SELECT 1 FROM auctions WHERE winner_id = ?) AS has_history'
            );
            $referenceCheck->execute([$userId, $userId, $userId]);
            if ((int) $referenceCheck->fetchColumn() === 1) {
                $stmt = db()->prepare('UPDATE users SET is_active = 0 WHERE user_id = ?');
                $stmt->execute([$userId]);
                set_flash('success', 'Account archived because it has auction history. Existing records were preserved.');
            } else {
                $stmt = db()->prepare('DELETE FROM users WHERE user_id = ?');
                $stmt->execute([$userId]);
                set_flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Account deleted.' : 'The account could not be deleted.');
            }
        }
    }
    redirect('/admin/dashboard.php' . (!empty($_GET['tab']) ? '?tab=' . rawurlencode((string) $_GET['tab']) : ''));
}

$tab = (string) ($_GET['tab'] ?? 'overview');
$stats = [
    'users' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active' => (int) db()->query("SELECT COUNT(*) FROM items WHERE status = 'active'")->fetchColumn(),
    'closed' => (int) db()->query("SELECT COUNT(*) FROM auctions")->fetchColumn(),
    'bids' => (int) db()->query('SELECT COUNT(*) FROM bids')->fetchColumn(),
];
$users = db()->query('SELECT user_id, username, email, role, is_active, created_at FROM users ORDER BY created_at DESC LIMIT 100')->fetchAll();
$items = db()->query(
    "SELECT i.item_id, i.seller_id, i.title, i.category, i.status, i.end_time, u.username AS seller, COUNT(b.bid_id) AS bid_count
     FROM items i JOIN users u ON u.user_id = i.seller_id LEFT JOIN bids b ON b.item_id = i.item_id
     GROUP BY i.item_id ORDER BY i.created_at DESC LIMIT 100"
)->fetchAll();
$activity = db()->query(
    'SELECT b.amount, b.bid_time, i.item_id, i.title, bidder.username AS bidder, seller.username AS seller
     FROM bids b JOIN items i ON i.item_id = b.item_id
     JOIN users bidder ON bidder.user_id = b.bidder_id JOIN users seller ON seller.user_id = i.seller_id
     ORDER BY b.bid_time DESC LIMIT 100'
)->fetchAll();
$pageTitle = 'Administrator';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading"><span class="eyebrow">Control room</span><h1>Administrator dashboard</h1><p class="muted">Monitor platform activity and keep listings in good order.</p></section>
<div class="admin-tabs"><a class="<?= $tab === 'overview' ? 'selected' : '' ?>" href="<?= e(BASE_URL) ?>/admin/dashboard.php">Overview</a><a class="<?= $tab === 'users' ? 'selected' : '' ?>" href="<?= e(BASE_URL) ?>/admin/dashboard.php?tab=users">Users</a><a class="<?= $tab === 'items' ? 'selected' : '' ?>" href="<?= e(BASE_URL) ?>/admin/dashboard.php?tab=items">Listings</a><a class="<?= $tab === 'bids' ? 'selected' : '' ?>" href="<?= e(BASE_URL) ?>/admin/dashboard.php?tab=bids">Bidding activity</a></div>
<?php if ($tab === 'overview'): ?>
    <div class="dashboard-summary admin-summary"><div class="summary-card"><span class="meta-label">Registered users</span><strong><?= $stats['users'] ?></strong></div><div class="summary-card"><span class="meta-label">Live listings</span><strong><?= $stats['active'] ?></strong></div><div class="summary-card"><span class="meta-label">Completed auctions</span><strong><?= $stats['closed'] ?></strong></div><div class="summary-card"><span class="meta-label">Bids recorded</span><strong><?= $stats['bids'] ?></strong></div></div>
    <section class="section-block"><div class="section-heading"><div><span class="eyebrow">Latest activity</span><h2>Recent bids</h2></div><a class="text-link" href="<?= e(BASE_URL) ?>/admin/dashboard.php?tab=bids">View all <img class="icon-inline" src="<?= e(BASE_URL) ?>/assets/images/icons/arrow-right.svg" alt=""></a></div><?php $recent = array_slice($activity, 0, 8); if ($recent): ?><div class="table-wrap"><table><thead><tr><th>Item</th><th>Bidder</th><th>Amount</th><th>Time</th></tr></thead><tbody><?php foreach ($recent as $row): ?><tr><td><a href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $row['item_id'] ?>"><?= e($row['title']) ?></a></td><td><?= e($row['bidder']) ?></td><td><?= e(format_money($row['amount'])) ?></td><td><?= e(date('M j, Y g:i A', strtotime($row['bid_time']))) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="muted">No bids have been placed yet.</p><?php endif; ?></section>
<?php elseif ($tab === 'users'): ?>
    <section class="section-block"><div class="section-heading"><div><span class="eyebrow">Account management</span><h2>Registered users</h2></div><a class="button button-small" href="<?= e(BASE_URL) ?>/admin/user.php">＋ Add user</a></div><div class="table-wrap"><table><thead><tr><th>User</th><th>Email</th><th>Role / status</th><th>Joined</th><th>Actions</th></tr></thead><tbody><?php foreach ($users as $row): ?><tr><td><strong><?= e($row['username']) ?></strong></td><td><?= e($row['email']) ?></td><td><span class="status-pill"><?= ucfirst(e($row['role'])) ?></span> <span class="status-pill <?= (int) $row['is_active'] ? 'status-active' : 'status-removed' ?>"><?= (int) $row['is_active'] ? 'Active' : 'Disabled' ?></span></td><td><?= e(date('M j, Y', strtotime($row['created_at']))) ?></td><td class="action-cell"><a class="text-link" href="<?= e(BASE_URL) ?>/admin/user.php?id=<?= (int) $row['user_id'] ?>">Edit</a><?php if ((int) $row['user_id'] !== (int) $admin['user_id']): ?><form method="post" class="inline-action" onsubmit="return confirm('Delete this account? Accounts with auction history will be archived instead.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>"><button class="text-link danger-link" type="submit">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><p class="muted small-note">Accounts linked to bids, listings or auction results are archived instead of physically deleted, preserving auction history.</p></section>
<?php elseif ($tab === 'items'): ?>
    <section class="section-block"><div class="section-heading"><div><span class="eyebrow">Listing oversight</span><h2>All listings</h2></div></div><div class="table-wrap"><table><thead><tr><th>Item</th><th>Seller</th><th>Status</th><th>Bids</th><th>Closing</th><th>Actions</th></tr></thead><tbody><?php foreach ($items as $row): ?><tr><td><a href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $row['item_id'] ?>"><?= e($row['title']) ?></a><small><?= e($row['category']) ?></small></td><td><?= e($row['seller']) ?></td><td><span class="status-pill status-<?= e($row['status']) ?>"><?= ucfirst(e($row['status'])) ?></span></td><td><?= (int) $row['bid_count'] ?></td><td><?= e(date('M j, Y g:i A', strtotime($row['end_time']))) ?></td><td class="action-cell"><?php if ($row['status'] === 'active'): ?><a class="text-link" href="<?= e(BASE_URL) ?>/seller/edit.php?id=<?= (int) $row['item_id'] ?>">Edit</a><?php endif; ?><?php if ($row['status'] !== 'removed'): ?><form method="post" class="inline-action" onsubmit="return confirm('Delete this listing? Listings with bid or auction history will be removed from public view to preserve those records.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_item"><input type="hidden" name="item_id" value="<?= (int) $row['item_id'] ?>"><button class="text-link danger-link" type="submit">Delete</button></form><?php else: ?>Removed<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><p class="muted small-note">Listings with bid or auction history are removed from public view instead of physically deleted, preserving those records.</p></section>
<?php elseif ($tab === 'bids'): ?>
    <section class="section-block"><div class="section-heading"><div><span class="eyebrow">Platform monitoring</span><h2>Bidding activity</h2></div></div><div class="table-wrap"><table><thead><tr><th>Item</th><th>Seller</th><th>Bidder</th><th>Amount</th><th>Time</th></tr></thead><tbody><?php foreach ($activity as $row): ?><tr><td><a href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $row['item_id'] ?>"><?= e($row['title']) ?></a></td><td><?= e($row['seller']) ?></td><td><?= e($row['bidder']) ?></td><td><strong><?= e(format_money($row['amount'])) ?></strong></td><td><?= e(date('M j, Y g:i A', strtotime($row['bid_time']))) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php else: ?><div class="empty-state"><h2>Section not found</h2><a href="<?= e(BASE_URL) ?>/admin/dashboard.php">Return to overview</a></div><?php endif; ?>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
