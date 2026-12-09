<?php
require_once 'config.php';
$admin = requireRole('admin');

purgeExpiredOrders($pdo);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        $message = 'Заявка не найдена (возможно, истекли 5 минут без оплаты и она была удалена).';
    } elseif ($order['status'] !== 'pending') {
        $message = 'По этой заявке решение уже принято.';
    } elseif ($decision === 'approve') {
        // Строгое условие: одобрить/отправить можно только если клиент оплатил заказ
        if ((int)$order['is_paid'] === 1) {
            $upd = $pdo->prepare("UPDATE orders SET status = 'approved' WHERE id = ?");
            $upd->execute([$orderId]);
            $message = "Заявка #{$orderId} оплачена и отправлена.";
        } else {
            $message = "Нельзя отправить заявку #{$orderId}: клиент еще не оплатил заказ.";
        }
    } elseif ($decision === 'reject') {
        // Если клиент не оплатил — отклоняем
        if ((int)$order['is_paid'] === 0) {
            $upd = $pdo->prepare("UPDATE orders SET status = 'rejected' WHERE id = ?");
            $upd->execute([$orderId]);
            $message = "Заявка #{$orderId} отклонена (не оплачена).";
        } else {
            $message = "Заявка #{$orderId} уже оплачена, проверьте перед отклонением.";
        }
    }
}

$stmt = $pdo->query("SELECT o.*, u.name AS user_name, u.email AS user_email
                     FROM orders o
                     JOIN users u ON u.id = o.user_id
                     ORDER BY o.id DESC");
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Кабинет администратора</title>
</head>
<body>
<p>Администратор: <b><?= htmlspecialchars($admin['name']) ?></b> | <a href="logout.php">Выйти</a></p>

<?php if ($message): ?><p style="color:blue;"><b><?= htmlspecialchars($message) ?></b></p><?php endif; ?>

<h3>Заявки на заказы</h3>
<table border="1" cellpadding="8" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Клиент</th>
        <th>Состав заказа</th>
        <th>Сумма</th>
        <th>Оплата</th>
        <th>Создана</th>
        <th>Статус</th>
        <th>Решение</th>
    </tr>
    <?php foreach ($orders as $order): ?>
        <tr>
            <td><?= $order['id'] ?></td>
            <td><?= htmlspecialchars($order['user_name']) ?> (<?= htmlspecialchars($order['user_email']) ?>)</td>
            <td><?= nl2br(htmlspecialchars($order['items_text'])) ?></td>
            <td><?= number_format((float)$order['total_amount'], 2) ?></td>
            <td><?= $order['is_paid'] ? '<b style="color:green;">Оплачено</b>' : '<b style="color:red;">Не оплачено</b>' ?></td>
            <td><?= htmlspecialchars($order['created_at']) ?></td>
            <td><?= htmlspecialchars($order['status']) ?></td>
            <td>
                <?php if ($order['status'] === 'pending'): ?>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <?php if ((int)$order['is_paid'] === 1): ?>
                            <button type="submit" name="decision" value="approve">Отправить заказ</button>
                        <?php else: ?>
                            <button type="submit" name="decision" value="reject">Отклонить</button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</body>
</html>