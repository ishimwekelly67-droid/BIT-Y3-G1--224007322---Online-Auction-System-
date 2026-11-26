<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
close_expired_auctions();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Auction not found.');
}
$stmt = db()->prepare(
    "SELECT i.*, u.username AS seller, COALESCE(MAX(b.amount), i.starting_price) AS current_bid,
            COUNT(b.bid_id) AS bid_count, a.winner_id, a.final_price, a.closed_at,
            winner.username AS winner_name
     FROM items i JOIN users u ON u.user_id = i.seller_id
     LEFT JOIN bids b ON b.item_id = i.item_id
     LEFT JOIN auctions a ON a.item_id = i.item_id
     LEFT JOIN users winner ON winner.user_id = a.winner_id
     WHERE i.item_id = ? GROUP BY i.item_id"
);
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item || $item['status'] === 'removed') {
    http_response_code(404);
    exit('Auction not found.');
}
$bidStmt = db()->prepare('SELECT b.amount, b.bid_time, u.username FROM bids b JOIN users u ON u.user_id = b.bidder_id WHERE b.item_id = ? ORDER BY b.amount DESC, b.bid_time ASC LIMIT 8');
$bidStmt->execute([$id]);
$recentBids = $bidStmt->fetchAll();
$viewer = current_user();
$isWinner = $viewer
    && $item['status'] === 'closed'
    && $item['winner_id'] !== null
    && (int) $viewer['user_id'] === (int) $item['winner_id'];
$pageTitle = $item['title'];
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="breadcrumbs"><a href="<?= e(BASE_URL) ?>/index.php">Auctions</a><span>/</span><span><?= e($item['title']) ?></span></div>
<section class="detail-layout">
    <div class="detail-image-wrap"><img class="detail-image" src="<?= e(item_image_url($item['image'])) ?>" alt="<?= e($item['title']) ?>"><span class="category-pill"><?= e($item['category']) ?></span></div>
    <div class="detail-main">
        <div class="detail-topline"><span class="eyebrow"><?= e($item['category']) ?></span><span class="status-pill status-<?= e($item['status']) ?>"><?= $item['status'] === 'active' ? 'Live auction' : 'Auction ended' ?></span></div>
        <h1><?= e($item['title']) ?></h1><p class="muted">Listed by <?= e($item['seller']) ?> · <?= (int) $item['bid_count'] ?> bid<?= (int) $item['bid_count'] === 1 ? '' : 's' ?></p>
        <?php if ($item['status'] === 'active'): ?>
            <div class="current-price-box"><span class="meta-label">Current highest bid</span><strong><?= e(format_money($item['current_bid'])) ?></strong><span class="countdown" data-end="<?= e(date(DATE_ATOM, strtotime($item['end_time']))) ?>">Loading…</span></div>
            <?php if (current_user() && current_user()['role'] === 'bidder' && (int) current_user()['user_id'] !== (int) $item['seller_id']): ?>
            <form method="post" action="<?= e(BASE_URL) ?>/auctions/bid.php" class="bid-form">
                <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                <label for="amount">Your bid <span class="muted">(must be higher than <?= e(format_money($item['current_bid'])) ?>)</span></label>
                <div class="bid-input-row"><input id="amount" type="number" name="amount" min="<?= e(number_format((float) $item['current_bid'] + 0.01, 2, '.', '')) ?>" step="0.01" required placeholder="Enter your bid"><button class="button" type="submit">Place bid</button></div>
            </form>
            <?php elseif (!current_user()): ?><a class="button button-block" href="<?= e(BASE_URL) ?>/login.php">Sign in to place a bid</a>
            <?php elseif ((int) current_user()['user_id'] === (int) $item['seller_id']): ?><p class="notice">You cannot place a bid on your own item.</p>
            <?php else: ?><p class="notice">Only bidder accounts can bid on this item.</p><?php endif; ?>
        <?php else: ?>
            <div class="result-box"><span class="meta-label">Auction result</span><?php if ($item['winner_id']): ?><strong>Winner: <?= e($item['winner_name']) ?></strong><p>Final price: <?= e(format_money($item['final_price'])) ?></p><?php else: ?><strong>No bids were placed</strong><p>This item closed without a winning bidder.</p><?php endif; ?></div>
            <?php if ($isWinner): ?>
                <?php
                $contactMessage = 'Hello, I won the BidSquare auction for "' . $item['title'] . '" (item #' . (int) $item['item_id'] . '). I would like to arrange collection and payment.';
                $whatsappUrl = 'https://wa.me/' . WHATSAPP_CONTACT . '?text=' . rawurlencode($contactMessage);
                ?>
                <div class="winner-contact">
                    <div><strong>Congratulations on winning!</strong><p>Contact the seller on WhatsApp to arrange the next steps for your item.</p></div>
                    <a class="button whatsapp-button" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= e(BASE_URL) ?>/assets/images/icons/whatsapp.svg" alt=""> Contact seller</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <div class="description-block"><h2>About this item</h2><p><?= nl2br(e($item['description'])) ?></p><div class="detail-facts"><span><small>Starting price</small><strong><?= e(format_money($item['starting_price'])) ?></strong></span><span><small><?= $item['status'] === 'active' ? 'Ends' : 'Closed' ?></small><strong><?= e(date('M j, Y · g:i A', strtotime($item['end_time']))) ?></strong></span></div></div>
    </div>
</section>
<section class="share-auction" aria-label="Share this auction">
    <div><strong>Know someone who might like this?</strong><span>Share this auction</span></div>
    <div class="social-share">
        <a class="social-link social-whatsapp" data-social-share="whatsapp" href="https://wa.me/" target="_blank" rel="noopener noreferrer" aria-label="Share auction on WhatsApp"><img src="<?= e(BASE_URL) ?>/assets/images/icons/whatsapp.svg" alt=""></a>
        <a class="social-link social-facebook" data-social-share="facebook" href="https://www.facebook.com/sharer/sharer.php" target="_blank" rel="noopener noreferrer" aria-label="Share auction on Facebook"><img src="<?= e(BASE_URL) ?>/assets/images/icons/facebook.svg" alt=""></a>
        <a class="social-link social-telegram" data-social-share="telegram" href="https://t.me/share/url" target="_blank" rel="noopener noreferrer" aria-label="Share auction on Telegram"><img src="<?= e(BASE_URL) ?>/assets/images/icons/telegram.svg" alt=""></a>
        <button class="social-link social-instagram" type="button" data-copy-page aria-label="Copy auction link to share on Instagram"><img src="<?= e(BASE_URL) ?>/assets/images/icons/instagram.svg" alt=""></button>
        <span class="share-feedback" data-copy-status aria-live="polite"></span>
    </div>
</section>
<section class="section-block bids-section"><div class="section-heading"><div><span class="eyebrow">Activity</span><h2>Recent bids</h2></div></div>
    <?php if ($recentBids): ?><div class="table-wrap"><table><thead><tr><th>Bidder</th><th>Bid amount</th><th>Time</th></tr></thead><tbody><?php foreach ($recentBids as $bid): ?><tr><td><?= e($bid['username']) ?></td><td><strong><?= e(format_money($bid['amount'])) ?></strong></td><td><?= e(date('M j, Y · g:i A', strtotime($bid['bid_time']))) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="muted">No bids yet. Be the first to make an offer.</p><?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
