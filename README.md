# Online Auction System

**Student:** ISHIMWE KELLY  
**Registration number:** 224007322  
**Project:** Online Auction System

BidSquare is a responsive PHP/MySQL auction application for registered sellers and bidders. Sellers publish timed listings; bidders submit competing bids; expired auctions record a winner and final price. Administrators monitor users, listings and bid activity.

## Requirements

- Windows with XAMPP (Apache, MySQL/MariaDB and PHP 8.1+)
- PHP extensions `pdo_mysql`, `fileinfo`, `mbstring` and GD/image support enabled
- A modern browser

## Installation on XAMPP

1. Copy the project folder into `C:\xampp\htdocs\`. The current folder name contains spaces, so open it at `http://localhost/online%20Auction%20System/`. The application detects its subfolder automatically. Alternatively, rename it to `online-auction-system` and use that URL.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`, choose **Import**, select `database/schema.sql`, then click **Import**. The script creates the `online_auction_system` database and its four tables.
4. The default local connection is `127.0.0.1`, database `online_auction_system`, username `root`, empty password. If your MySQL credentials differ, update the connection settings in `config/database.php`.
5. Ensure Apache can write to `assets/images/uploads/`. The app creates the folder on first upload; the provided folder-level `.htaccess` disallows PHP execution there.
6. Visit `http://localhost/online%20Auction%20System/`, create a bidder or seller account, and test the corresponding dashboard.
7. For the administrator account, register an account first, then run this in phpMyAdmin's SQL tab (substitute the actual account email):

   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';
   ```

   Sign out and sign in again to load the administrator role.
8. If upgrading a database created before account management was added, run:

   ```powershell
   & C:\xampp\php\php.exe "C:\xampp\htdocs\online Auction System\database\migrate_user_status.php"
   ```

9. Auctions close on normal page requests. For automatic closure even when nobody is browsing, configure **Windows Task Scheduler** to run once per minute:

   - Program: `C:\xampp\php\php.exe`
   - Arguments: `"C:\xampp\htdocs\online Auction System\scripts\close_auctions.php"`
   - Start in: `C:\xampp\htdocs\online Auction System`

   The closure operation is idempotent and can safely be run by both page requests and the scheduled task.

### Optional sample data

To add sample user accounts, auction listings, bids and one completed result without deleting or changing other existing records, run this in PowerShell:

```powershell
& C:\xampp\php\php.exe "C:\xampp\htdocs\online Auction System\database\seed_sample_data.php"
```

Sample accounts:

| Name | Email | Role |
|---|---|---|
| Aline Uwase | `aline.uwase@example.test` | Seller |
| Eric Niyonzima | `eric.niyonzima@example.test` | Bidder |
| Diane Mukamana | `diane.mukamana@example.test` | Bidder |
| BidSquare Administrator | `admin@bidsquare.example.test` | Admin |

The password for these sample accounts is `BidSquare2026!`. They are local project accounts using reserved `.test` email addresses, not real people’s accounts. Change or remove them before exposing the app beyond your development machine. The seeder is safe to run again.

Listing photographs are stored locally so they work without a runtime image-service dependency. The printer and laptop listings use the supplied photos in `assets/images/uploads/`.

## Database relationship design

- **users (1) → items (many):** `items.seller_id` identifies the seller.
- **users (1) → bids (many):** `bids.bidder_id` identifies the bidder.
- **items (1) → bids (many):** each item can receive many bids.
- **items (1) → auctions (0..1):** one result row is created when an item closes. A unique constraint on `auctions.item_id` prevents duplicate results.
- **users (1) → auctions (many, optional):** `auctions.winner_id` points to the winning bidder, or is `NULL` when there were no bids.
- InnoDB foreign keys use `RESTRICT` to preserve auction history. Removed listings are hidden using a status, not deleted.

```mermaid
erDiagram
    USERS ||--o{ ITEMS : sells
    USERS ||--o{ BIDS : places
    ITEMS ||--o{ BIDS : receives
    ITEMS ||--o| AUCTIONS : closes_as
    USERS o|--o{ AUCTIONS : wins

    USERS {
        bigint user_id PK
        varchar username
        varchar email UK
        varchar password_hash
        enum role
        timestamp created_at
    }
    ITEMS {
        bigint item_id PK
        bigint seller_id FK
        varchar title
        text description
        varchar category
        varchar image
        decimal starting_price
        datetime end_time
        enum status
    }
    BIDS {
        bigint bid_id PK
        bigint item_id FK
        bigint bidder_id FK
        decimal amount
        timestamp bid_time
    }
    AUCTIONS {
        bigint auction_id PK
        bigint item_id FK,UK
        bigint winner_id FK
        decimal final_price
        datetime closed_at
    }
```

## Application features

- Registration uses `password_hash`; login verifies with `password_verify`. New users can select only seller or bidder. Admin accounts are assigned manually by the database owner.
- Role checks guard seller, bidder and administrator pages. Mutating forms use session-backed CSRF tokens, and output is escaped.
- Administrators can create and edit accounts and delete accounts that have no auction references. Accounts with listing/bid/result history are disabled instead of physically deleted, preserving those records.
- All signed-in users can edit and use the Delete action on their own active listings. Sellers can extend an active listing's current closing date by two calendar months, including after bids have been placed. Administrators can edit active listings and delete any listing. A listing without bids or an auction result is physically deleted; one with auction history is removed from public view so its records are preserved. Starting price and closing time remain locked in the edit form after a bid is placed.
- Bids and auction results are intentionally immutable from management screens: bids are created by placing a bid, and auction results are generated when auctions close.
- Auction browsing supports text search, category filtering, price sorting, bid counts and JavaScript countdowns.
- The site footer provides a direct WhatsApp contact link, and auction pages provide WhatsApp, Facebook and Telegram share links plus a copy-link action for Instagram. Completed-auction winners see a WhatsApp contact button for the seller; the configured contact number is in `config/config.php`.
- Seller listings validate their fields and accept JPG, PNG, GIF or WEBP images up to 5 MB.
- A bid is validated on the server, and an InnoDB transaction locks the item row before comparing and inserting. Concurrent bids for one item are serialized.
- Expired auctions are finalized once, selecting the largest bid (earliest bid wins a tie), and recording winner, price and closing time. No-bid auctions record a null winner and final price.
- Admin actions soft-remove listings and change non-admin seller/bidder roles. Bids and auction history remain intact.

## Testing and presentation procedure

1. Register one **seller** and two **bidder** accounts.
2. As seller, create an item with a future close time and an image. Confirm it appears on the homepage and seller dashboard.
3. As bidder one, place a bid above the starting price. As bidder two, place a higher bid. Verify the current high bid and activity history.
4. Try a bid at or below the high bid, submit a malformed amount manually, and attempt to bid as the seller; each must be rejected.
5. Set the test item's `end_time` into the past in phpMyAdmin, then load the item or a dashboard (or run the scheduled CLI script). Verify the item is closed and the correct winner/final price is shown. Repeat with an item that has no bids.
6. Promote a test account to admin with the SQL above. Review statistics, users, listings and bid activity; remove a test listing and verify it is no longer public.
7. Test logout, direct access to a role-restricted page, CSRF-protected forms, mobile navigation and the page layout at desktop and mobile widths.
8. For presentation screenshots, capture the homepage with live listing cards, the item detail and bid history, seller dashboard, bidder dashboard with a result, and each administrator tab. Use browser screenshots after adding sample data; do not include passwords or private credentials.

## Important files

- `database/schema.sql` — database, tables, keys and indexes.
- `config/database.php` — PDO connection settings.
- `includes/functions.php` — shared validation, access control, uploads and auction closure.
- `index.php`, `auctions/` — public auction browsing, details and bid submission.
- `seller/`, `bidder/`, `admin/` — role-specific dashboards and actions.
- `assets/css/style.css`, `assets/js/app.js` — responsive UI and countdown/navigation interactions.
- `assets/images/LOGO.png` — supplied BidSquare logo used in the header and footer. `assets/images/favicon.svg` and `assets/images/icons/` contain the site icon and local interface icons; sample listing photographs are stored in `assets/images/uploads/`.
- `scripts/close_auctions.php` — scheduled automatic auction closure.

## Limitations / future extension

This university project records auction outcomes; it does not collect payments, handle shipping, or send email notifications. It assumes Apache/PHP and MySQL run locally and that the server timezone remains `Africa/Kigali`.
