<?php
require_once __DIR__ . '/config.php';
$deleted = purgeExpiredOrders($pdo);
echo "Deleted expired orders: {$deleted}\n";