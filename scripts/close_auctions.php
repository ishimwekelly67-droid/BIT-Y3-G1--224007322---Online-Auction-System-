<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

close_expired_auctions();
fwrite(STDOUT, 'Expired auctions checked at ' . date(DATE_ATOM) . PHP_EOL);
