<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Run this sample-data seeder from the command line.');
}

require_once dirname(__DIR__) . '/config/database.php';

$pdo = db();
$samplePassword = 'BidSquare2026!';
$accounts = [
    'seller' => ['Aline Uwase', 'aline.uwase@example.test', 'seller'],
    'bidder' => ['Eric Niyonzima', 'eric.niyonzima@example.test', 'bidder'],
    'bidder2' => ['Diane Mukamana', 'diane.mukamana@example.test', 'bidder'],
    'admin' => ['BidSquare Administrator', 'admin@bidsquare.example.test', 'admin'],
];

$pdo->beginTransaction();
try {
    $accountIds = [];
    foreach ($accounts as $key => [$username, $email, $role]) {
        $lookup = $pdo->prepare('SELECT user_id, role FROM users WHERE email = ?');
        $lookup->execute([$email]);
        $existing = $lookup->fetch();
        if ($existing) {
            if ($existing['role'] !== $role) {
                throw new RuntimeException("The existing sample account {$email} has a different role; no changes were made.");
            }
            $accountIds[$key] = (int) $existing['user_id'];
            continue;
        }

        $insert = $pdo->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $insert->execute([$username, $email, password_hash($samplePassword, PASSWORD_DEFAULT), $role]);
        $accountIds[$key] = (int) $pdo->lastInsertId();
    }

    $items = [
        [
            'title' => 'Vintage Film Camera',
            'description' => 'A classic 35mm film camera in good working condition. Includes a lens cap and carrying strap. A lovely find for photography enthusiasts.',
            'category' => 'Collectibles',
            'image' => 'vintage-film-camera.jpg',
            'starting_price' => '25000.00',
            'end_time' => date('Y-m-d H:i:s', time() + 86400),
            'status' => 'active',
        ],
        [
            'title' => 'Handcrafted Wooden Chess Set',
            'description' => 'A carefully handcrafted wooden chess set with a smooth finish and a full set of playing pieces. Ideal for a games room or a thoughtful gift.',
            'category' => 'Home',
            'image' => 'wooden-chess-set.jpg',
            'starting_price' => '18000.00',
            'end_time' => date('Y-m-d H:i:s', time() + 172800),
            'status' => 'active',
        ],
        [
            'title' => 'Classic Leather Satchel',
            'description' => 'A pre-loved leather satchel with plenty of character, a sturdy shoulder strap and useful compartments. The item is in good overall condition.',
            'category' => 'Fashion',
            'image' => 'leather-satchel.jpg',
            'starting_price' => '30000.00',
            'end_time' => date('Y-m-d H:i:s', time() - 3600),
            'status' => 'closed',
        ],
        [
            'title' => 'HP LaserJet Printer',
            'description' => 'HP LaserJet printer shown in the supplied photo. Confirm the exact model, condition, and included accessories with the seller before bidding.',
            'category' => 'Electronics',
            'image' => 'download.jpg',
            'starting_price' => '20000.00',
            'end_time' => date('Y-m-d H:i:s', time() + 604800),
            'status' => 'active',
        ],
        [
            'title' => 'Apple MacBook Laptop',
            'description' => 'Apple laptop shown in the supplied photo. Confirm the exact model, specifications, condition, and included accessories with the seller before bidding.',
            'category' => 'Electronics',
            'image' => 'uhhh.jpg',
            'starting_price' => '40000.00',
            'end_time' => date('Y-m-d H:i:s', time() + 604800),
            'status' => 'active',
        ],
    ];

    $itemIds = [];
    foreach ($items as $item) {
        $lookup = $pdo->prepare('SELECT item_id, image FROM items WHERE seller_id = ? AND title = ?');
        $lookup->execute([$accountIds['seller'], $item['title']]);
        $existingItem = $lookup->fetch();
        if (!$existingItem) {
            $insert = $pdo->prepare(
                'INSERT INTO items (seller_id, title, description, category, image, starting_price, end_time, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $accountIds['seller'],
                $item['title'],
                $item['description'],
                $item['category'],
                $item['image'],
                $item['starting_price'],
                $item['end_time'],
                $item['status'],
            ]);
            $itemId = $pdo->lastInsertId();
        } else {
            $itemId = $existingItem['item_id'];
            if ($existingItem['image'] === null) {
                $updateImage = $pdo->prepare('UPDATE items SET image = ? WHERE item_id = ?');
                $updateImage->execute([$item['image'], $itemId]);
            }
        }
        $itemIds[$item['title']] = (int) $itemId;
    }

    $bids = [
        [$itemIds['Vintage Film Camera'], $accountIds['bidder'], '27000.00', date('Y-m-d H:i:s', time() - 1800)],
        [$itemIds['Vintage Film Camera'], $accountIds['bidder2'], '30000.00', date('Y-m-d H:i:s', time() - 900)],
        [$itemIds['Handcrafted Wooden Chess Set'], $accountIds['bidder'], '20000.00', date('Y-m-d H:i:s', time() - 600)],
        [$itemIds['Classic Leather Satchel'], $accountIds['bidder'], '32000.00', date('Y-m-d H:i:s', time() - 7200)],
        [$itemIds['Classic Leather Satchel'], $accountIds['bidder2'], '35000.00', date('Y-m-d H:i:s', time() - 5400)],
    ];
    $findBid = $pdo->prepare('SELECT bid_id FROM bids WHERE item_id = ? AND bidder_id = ? AND amount = ?');
    $insertBid = $pdo->prepare('INSERT INTO bids (item_id, bidder_id, amount, bid_time) VALUES (?, ?, ?, ?)');
    foreach ($bids as [$itemId, $bidderId, $amount, $bidTime]) {
        $findBid->execute([$itemId, $bidderId, $amount]);
        if ($findBid->fetchColumn() === false) {
            $insertBid->execute([$itemId, $bidderId, $amount, $bidTime]);
        }
    }

    $findAuction = $pdo->prepare('SELECT auction_id FROM auctions WHERE item_id = ?');
    $findAuction->execute([$itemIds['Classic Leather Satchel']]);
    if ($findAuction->fetchColumn() === false) {
        $insertAuction = $pdo->prepare(
            'INSERT INTO auctions (item_id, winner_id, final_price, closed_at) VALUES (?, ?, ?, ?)'
        );
        $insertAuction->execute([
            $itemIds['Classic Leather Satchel'],
            $accountIds['bidder2'],
            '35000.00',
            $items[2]['end_time'],
        ]);
    }

    $pdo->commit();
    fwrite(STDOUT, "Sample accounts and auction listings are ready. Other existing records were left unchanged.\n");
    fwrite(STDOUT, "Sample account password: {$samplePassword}\n");
    fwrite(STDOUT, "Accounts: Aline Uwase (seller), Eric Niyonzima and Diane Mukamana (bidders), and BidSquare Administrator.\n");
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Could not prepare sample data: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
