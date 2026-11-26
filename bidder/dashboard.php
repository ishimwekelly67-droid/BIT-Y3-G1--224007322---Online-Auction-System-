<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$user = require_role('bidder');
close_expired_auctions();
$stmt = db()->prepare(
    "SELECT b.bid_id, b.amount, b.bid_time, i.item_id, i.title, i.image, i.status, i.end_time,
            COALESCE((SELECT MAX(other.amount) FROM bids other WHERE other.item_id = i.item_id), i.starting_price) AS highest_bid,
            a.winner_id, a.final_price
     FROM bids b JOIN items i ON i.item_id = b.item_id
     LEFT JOIN auctions a ON a.item_id = i.item_id
     WHERE b.bidder_id = ? AND i.status <> 'removed'
     ORDER BY b.bid_time DESC"
);
$stmt->execute([$user['user_id']]);
$bids = $stmt->fetchAll();
$pageTitle = 'My bids';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading"><span class="eyebrow">Bidder dashboard</span><h1>Your bidding activity</h1><p class="muted">See where you stand and revisit auction results.</p></section>
<div class="dashboard-summary"><div class="summary-card"><span class="meta-label">Auctions bid on</span><strong><?= count(array_unique(array_column($bids, 'item_id'))) ?></strong></div><div class="summary-card"><span class="meta-label">Total bids placed</span><strong><?= count($bids) ?></strong></div><div class="summary-card"><span class="meta-label">Won auctions</span><strong><?= count(array_filter($bids, fn($bid) => $bid['status'] === 'closed' && (int) $bid['winner_id'] === (int) $user['user_id'])) ?></strong></div></div>
<section class="section-block">
    <?php if ($bids): ?><div class="table-wrap"><table><thead><tr><th>Auction</th><th>Your bid</th><th>Current high bid</th><th>Placed</th><th>Position / result</th></tr></thead><tbody>
    <?php foreach ($bids as $bid): $winning = (float) $bid['amount'] === (float) $bid['highest_bid']; ?><tr><td><div class="table-item"><img src="<?= e(item_image_url($bid['image'])) ?>" alt=""><div><a href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $bid['item_id'] ?>"><strong><?= e($bid['title']) ?></strong></a><small><?= ucfirst(e($bid['status'])) ?></small></div></div></td><td><?= e(format_money($bid['amount'])) ?></td><td><?= e(format_money($bid['highest_bid'])) ?></td><td><?= e(date('M j, Y · g:i A', strtotime($bid['bid_time']))) ?></td><td><?php if ($bid['status'] === 'closed'): ?><?= (int) $bid['winner_id'] === (int) $user['user_id'] ? '<span class="status-pill status-closed">Won · ' . e(format_money($bid['final_price'])) . '</span>' : '<span class="muted">Auction ended</span>' ?><?php elseif ($winning): ?><span class="status-pill status-active">Currently winning</span><?php else: ?><span class="status-pill status-removed">Outbid</span><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><div class="empty-state"><div class="empty-icon"><img src="<?= e(BASE_URL) ?>/assets/images/icons/bid.svg" alt=""></div><h3>No bids yet</h3><p>Browse live auctions and make your first bid.</p><a class="button" href="<?= e(BASE_URL) ?>/index.php?status=active#auctions">Explore auctions</a></div><?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
