<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$user = require_role('bidder');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
$amountRaw = trim((string) ($_POST['amount'] ?? ''));
if (!$itemId || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amountRaw) || (float) $amountRaw <= 0) {
    set_flash('error', 'Enter a valid bid amount.');
    redirect('/index.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT item_id, seller_id, starting_price, end_time, status FROM items WHERE item_id = ? FOR UPDATE');
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    if (!$item || $item['status'] !== 'active' || strtotime($item['end_time']) <= time()) {
        $pdo->rollBack();
        close_expired_auctions();
        set_flash('error', 'This auction has closed and is no longer accepting bids.');
        redirect('/auctions/show.php?id=' . $itemId);
    }
    if ((int) $item['seller_id'] === (int) $user['user_id']) {
        throw new RuntimeException('You cannot bid on your own item.');
    }
    $highestStmt = $pdo->prepare('SELECT MAX(amount) FROM bids WHERE item_id = ?');
    $highestStmt->execute([$itemId]);
    $highest = $highestStmt->fetchColumn();
    $minimum = max((float) $item['starting_price'], $highest === false || $highest === null ? 0.0 : (float) $highest);
    $minimumCents = (int) round($minimum * 100);
    $amountCents = (int) round((float) $amountRaw * 100);
    if ($amountCents <= $minimumCents) {
        throw new RuntimeException('Your bid must be higher than the current highest bid of ' . format_money($minimum) . '.');
    }
    $insert = $pdo->prepare('INSERT INTO bids (item_id, bidder_id, amount) VALUES (?, ?, ?)');
    $insert->execute([$itemId, $user['user_id'], number_format((float) $amountRaw, 2, '.', '')]);
    $pdo->commit();
    set_flash('success', 'Your bid was placed successfully.');
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}
redirect('/auctions/show.php?id=' . $itemId);
