CREATE DATABASE IF NOT EXISTS online_auction_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE online_auction_system;

CREATE TABLE IF NOT EXISTS users (
    user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'seller', 'bidder') NOT NULL DEFAULT 'bidder',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS items (
    item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(80) NOT NULL,
    image VARCHAR(255) NULL,
    starting_price DECIMAL(12,2) UNSIGNED NOT NULL,
    end_time DATETIME NOT NULL,
    status ENUM('active', 'closed', 'removed') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_seller FOREIGN KEY (seller_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    INDEX idx_items_browse (status, end_time),
    INDEX idx_items_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bids (
    bid_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL,
    bidder_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) UNSIGNED NOT NULL,
    bid_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bids_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE RESTRICT,
    CONSTRAINT fk_bids_bidder FOREIGN KEY (bidder_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    INDEX idx_bids_highest (item_id, amount, bid_time),
    INDEX idx_bids_bidder (bidder_id, bid_time)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auctions (
    auction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL UNIQUE,
    winner_id BIGINT UNSIGNED NULL,
    final_price DECIMAL(12,2) NULL,
    closed_at DATETIME NOT NULL,
    CONSTRAINT fk_auctions_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE RESTRICT,
    CONSTRAINT fk_auctions_winner FOREIGN KEY (winner_id) REFERENCES users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
