<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
close_expired_auctions();

$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'ending');
$statusFilter = (string) ($_GET['status'] ?? 'active');
if (!in_array($statusFilter, ['active', 'closed', 'all'], true)) {
    $statusFilter = 'active';
}
$sortSql = match ($sort) {
    'price_low' => 'current_bid ASC, i.end_time ASC',
    'price_high' => 'current_bid DESC, i.end_time ASC',
    default => 'i.end_time ASC',
};
$sql = "SELECT i.item_id, i.title, i.description, i.category, i.image, i.starting_price, i.end_time, i.status,
               u.username AS seller, COALESCE(MAX(b.amount), i.starting_price) AS current_bid,
               COUNT(b.bid_id) AS bid_count
        FROM items i JOIN users u ON u.user_id = i.seller_id
        LEFT JOIN bids b ON b.item_id = i.item_id
        WHERE i.status IN ('active', 'closed')";
$params = [];
if ($statusFilter === 'active') {
    $sql .= ' AND i.end_time > NOW()';
} elseif ($statusFilter === 'closed') {
    $sql .= " AND i.status = 'closed'";
} else {
    $sql .= " AND (i.status = 'closed' OR i.end_time > NOW())";
}
if ($search !== '') {
    $sql .= ' AND (i.title LIKE ? OR i.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($category !== '') {
    $sql .= ' AND i.category = ?';
    $params[] = $category;
}
$sql .= ' GROUP BY i.item_id ORDER BY ' . $sortSql . ' LIMIT 12';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
$featuredStmt = db()->query(
    "SELECT i.item_id, i.title, i.image, i.end_time, i.starting_price, u.username AS seller,
            COALESCE(MAX(b.amount), i.starting_price) AS current_bid
     FROM items i
     JOIN users u ON u.user_id = i.seller_id
     LEFT JOIN bids b ON b.item_id = i.item_id
     WHERE i.status = 'active' AND i.end_time > NOW()
     GROUP BY i.item_id
     ORDER BY i.end_time ASC
     LIMIT 1"
);
$featuredItem = $featuredStmt->fetch();
$categories = db()->query("SELECT DISTINCT category FROM items WHERE status <> 'removed' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$auctionStats = db()->query(
    "SELECT
        SUM(CASE WHEN status = 'active' AND end_time > NOW() THEN 1 ELSE 0 END) AS live_count,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS completed_count
     FROM items"
)->fetch();
$bidCount = (int) db()->query('SELECT COUNT(*) FROM bids')->fetchColumn();
$pageTitle = 'Discover live auctions';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy"><span class="eyebrow">BidSquare · Rwanda</span><h1>Find a good thing.<br><em>Make it yours.</em></h1><p>Browse items listed by local sellers, see the latest bid, and place yours before the closing time.</p>
        <div class="hero-actions"><a class="button" href="#auctions">Browse the auctions <img class="icon-inline icon-light" src="<?= e(BASE_URL) ?>/assets/images/icons/arrow-right.svg" alt=""></a><?php if (!current_user()): ?><a class="button button-quiet" href="<?= e(BASE_URL) ?>/register.php">Sell an item</a><?php endif; ?></div>
        <p class="hero-caption">Every listing has its own closing time and bid history.</p>
    </div>
    <div class="hero-art">
        <?php if ($featuredItem): ?>
        <a class="hero-card" href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $featuredItem['item_id'] ?>" aria-label="Featured auction: <?= e($featuredItem['title']) ?>">
            <span class="hero-tag"><i></i> Ending soon</span>
            <img class="hero-photo" src="<?= e(item_image_url($featuredItem['image'])) ?>" alt="<?= e($featuredItem['title']) ?>">
            <span class="hero-card-info"><span><?= e($featuredItem['title']) ?></span><strong><?= e(format_money($featuredItem['current_bid'])) ?></strong></span>
            <span class="hero-card-timer countdown" data-end="<?= e(date(DATE_ATOM, strtotime($featuredItem['end_time']))) ?>">Loading…</span>
        </a>
        <?php else: ?>
        <div class="hero-card hero-card-empty"><img src="<?= e(BASE_URL) ?>/assets/images/LOGO.png" alt="BidSquare"><p>New listings will appear here as sellers add them.</p><a class="text-link" href="<?= e(BASE_URL) ?>/register.php">List the first item →</a></div>
        <?php endif; ?>
    </div>
</section>
<section class="stats-strip" aria-label="Auction activity">
    <div><strong><?= (int) ($auctionStats['live_count'] ?? 0) ?></strong><span>auctions open now</span></div>
    <div><strong><?= $bidCount ?></strong><span>bids placed</span></div>
    <div><strong><?= (int) ($auctionStats['completed_count'] ?? 0) ?></strong><span>auctions completed</span></div>
</section>
<section id="auctions" class="section-block">
    <div class="section-heading"><div><span class="eyebrow">Browse the listings</span><h2><?= $statusFilter === 'closed' ? 'Recently completed' : ($statusFilter === 'all' ? 'All auctions' : 'Open for bidding') ?></h2><p class="muted"><?= $statusFilter === 'closed' ? 'See the final results from past auctions.' : 'Take a look around, then open a listing for its full details.' ?></p></div><span class="result-count"><?= count($items) === 12 ? '12+' : count($items) ?> result<?= count($items) === 1 ? '' : 's' ?></span></div>
    <form class="filter-bar" method="get" action="<?= e(BASE_URL) ?>/index.php">
        <label class="search-field"><img src="<?= e(BASE_URL) ?>/assets/images/icons/search.svg" alt=""><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search items"></label>
        <select name="category" aria-label="Filter by category"><option value="">All categories</option><?php foreach ($categories as $option): ?><option value="<?= e($option) ?>" <?= $category === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select>
        <select name="sort" aria-label="Sort auctions"><option value="ending" <?= $sort === 'ending' ? 'selected' : '' ?>>Ending soon</option><option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Lowest price</option><option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Highest price</option></select>
        <select name="status" aria-label="Filter by auction status"><option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Live auctions</option><option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Completed</option><option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All auctions</option></select>
        <button class="button button-small" type="submit">Filter</button>
    </form>
    <?php if ($items): ?>
    <div class="auction-grid">
        <?php foreach ($items as $item): ?>
        <article class="auction-card">
            <a class="card-image-link" href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $item['item_id'] ?>"><img class="card-image" src="<?= e(item_image_url($item['image'])) ?>" alt="<?= e($item['title']) ?>"><span class="category-pill"><?= e($item['category']) ?></span></a>
            <div class="card-content"><div class="card-title-row"><h3><a href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $item['item_id'] ?>"><?= e($item['title']) ?></a></h3><?php if ($item['status'] === 'active'): ?><span class="live-indicator"><i></i> Live</span><?php else: ?><span class="status-pill status-closed">Completed</span><?php endif; ?></div>
                <p class="card-description"><?= e(mb_strimwidth($item['description'], 0, 94, '…')) ?></p>
                <div class="price-row"><div><span class="meta-label"><?= $item['status'] === 'active' ? 'Current bid' : 'Final bid' ?></span><strong><?= e(format_money($item['current_bid'])) ?></strong></div><div class="align-right"><span class="meta-label">Bids</span><strong><?= (int) $item['bid_count'] ?></strong></div></div>
                <div class="card-footer"><?php if ($item['status'] === 'active'): ?><span class="countdown" data-end="<?= e(date(DATE_ATOM, strtotime($item['end_time']))) ?>">Loading…</span><?php else: ?><span class="countdown countdown-ended">Auction ended</span><?php endif; ?><a href="<?= e(BASE_URL) ?>/auctions/show.php?id=<?= (int) $item['item_id'] ?>" class="text-link"><?= $item['status'] === 'active' ? 'Open for bidding' : 'View result' ?> <img class="icon-inline" src="<?= e(BASE_URL) ?>/assets/images/icons/arrow-right.svg" alt=""></a></div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?><div class="empty-state"><div class="empty-icon"><img src="<?= e(BASE_URL) ?>/assets/images/icons/search.svg" alt=""></div><h3><?= $statusFilter === 'closed' ? 'No completed auctions yet' : 'No matching auctions' ?></h3><p><?= $statusFilter === 'closed' ? 'Completed auction results will show here.' : 'Try another category or search, or check back when sellers add more items.' ?></p><?php if (current_user() && current_user()['role'] === 'seller'): ?><a class="button" href="<?= e(BASE_URL) ?>/seller/create.php">List an item</a><?php endif; ?></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
