<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Your request could not be verified. Please go back and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Please sign in to continue.');
        redirect('/login.php');
    }

    $stmt = db()->prepare('SELECT user_id, username, email, role, is_active FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$user['user_id']]);
    $current = $stmt->fetch();
    if (!$current || (int) $current['is_active'] !== 1) {
        unset($_SESSION['user']);
        set_flash('error', 'This account has been disabled. Contact an administrator if you need help.');
        redirect('/login.php');
    }

    unset($current['is_active']);
    $_SESSION['user'] = $current;
    return $current;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function format_money(float|string|null $amount): string
{
    $value = (float) $amount;
    $decimals = round($value, 2) === round($value) ? 0 : 2;
    return number_format($value, $decimals, '.', ',') . ' RWF';
}

function close_expired_auctions(): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $expired = $pdo->query(
            "SELECT i.item_id, i.end_time FROM items i
             LEFT JOIN auctions a ON a.item_id = i.item_id
             WHERE i.status = 'active' AND i.end_time <= NOW() AND a.auction_id IS NULL
             FOR UPDATE"
        )->fetchAll();

        $insert = $pdo->prepare(
            'INSERT INTO auctions (item_id, winner_id, final_price, closed_at)
             VALUES (?, ?, ?, ?)'
        );
        $update = $pdo->prepare("UPDATE items SET status = 'closed' WHERE item_id = ?");
        $highest = $pdo->prepare(
            'SELECT bidder_id, amount FROM bids WHERE item_id = ? ORDER BY amount DESC, bid_time ASC, bid_id ASC LIMIT 1'
        );

        foreach ($expired as $item) {
            $highest->execute([$item['item_id']]);
            $winningBid = $highest->fetch();
            $insert->execute([
                $item['item_id'],
                $winningBid['bidder_id'] ?? null,
                $winningBid['amount'] ?? null,
                $item['end_time'],
            ]);
            $update->execute([$item['item_id']]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function upload_item_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded.');
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Choose an image smaller than 5 MB.');
    }
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        throw new RuntimeException('The uploaded file is not a valid image.');
    }
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    $type = $imageInfo[2];
    if (!isset($extensions[$type])) {
        throw new RuntimeException('Use a JPG, PNG, GIF or WEBP image.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('The image upload folder could not be created.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$type];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('The image could not be saved.');
    }
    return $filename;
}

function item_image_url(?string $filename): string
{
    return BASE_URL . ($filename ? '/assets/images/uploads/' . rawurlencode($filename) : '/assets/images/item-placeholder.svg');
}
