<?php
session_start();

$host = '127.0.0.1';
$db   = 'order_system';
$user = 'root';
$pass = 'root';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Важно: синхронизируем часовой пояс MySQL с PHP
    date_default_timezone_set('Asia/Bishkek');
    $pdo->exec("SET time_zone = '+06:00'");
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

/**
 * Удаляет неоплаченные заявки старше 5 минут
 */
function purgeExpiredOrders(PDO $pdo): int {
    $sql = "DELETE FROM orders
            WHERE is_paid = 0
              AND status = 'pending'
              AND created_at <= DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->rowCount();
}

function requireLogin(): array {
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
    return $_SESSION['user'];
}

function requireRole(string $role): array {
    $user = requireLogin();
    if ($user['role'] !== $role) {
        http_response_code(403);
        die("Доступ запрещен");
    }
    return $user;
}