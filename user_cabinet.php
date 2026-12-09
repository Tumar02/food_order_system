<?php
require_once 'config.php';
$user = requireRole('user');


purgeExpiredOrders($pdo);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_order') {
    $itemsText = trim($_POST['items_text'] ?? '');
    $amount = (float)($_POST['total_amount'] ?? 0);

    if ($itemsText !== '' && $amount > 0) {
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, items_text, total_amount, is_paid, status, created_at) VALUES (?, ?, ?, 0, 'pending', NOW())");
        $stmt->execute([$user['id'], $itemsText, $amount]);
        header('Location: user_cabinet.php?created=1');
        exit;
    } else {
        $message = 'Укажите состав заказа и корректную сумму.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay_order') {
    $orderId = (int)($_POST['order_id'] ?? 0);

    $stmt = $pdo->prepare("UPDATE orders
                           SET is_paid = 1
                           WHERE id = ?
                             AND user_id = ?
                             AND status = 'pending'
                             AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute([$orderId, $user['id']]);

    if ($stmt->rowCount() > 0) {
        header('Location: user_cabinet.php?paid=1');
    } else {
        header('Location: user_cabinet.php?expired=1');
    }
    exit;
}

if (isset($_GET['created'])) $message = 'Заявка создана! У вас есть 5 минут на оплату.';
if (isset($_GET['paid']))    $message = 'Заказ оплачен! Ожидайте решения администратора.';
if (isset($_GET['expired'])) $message = 'Время на оплату (5 минут) истекло, заявка удалена.';

$stmt = $pdo->prepare("SELECT *, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(created_at, INTERVAL 5 MINUTE)) AS seconds_left
                       FROM orders
                       WHERE user_id = ?
                       ORDER BY id DESC");
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Кабинет пользователя</title>
</head>
<body>
<p>Привет, <b><?= htmlspecialchars($user['name']) ?></b> | <a href="logout.php">Выйти</a></p>

<?php if ($message): ?><p style="color:green;"><b><?= htmlspecialchars($message) ?></b></p><?php endif; ?>

<h3>Новая заявка на заказ</h3>
<form method="post">
    <input type="hidden" name="action" value="create_order">
    <label>Что заказываете (еда, напитки и т.д.):<br>
        <textarea name="items_text" rows="3" cols="40" placeholder="Например: 2 латте, бургер, картофель фри" required></textarea>
    </label><br><br>
    <label>Сумма заказа:<br>
        <input type="number" step="0.01" min="0.01" name="total_amount" required>
    </label><br><br>
    <button type="submit">Отправить заявку</button>
</form>

<h3>Мои заявки</h3>
<table border="1" cellpadding="8" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Состав</th>
        <th>Сумма</th>
        <th>Оплата</th>
        <th>Статус</th>
        <th>Осталось на оплату</th>
        <th>Действие</th>
    </tr>
    <?php foreach ($orders as $order): ?>
        <tr>
            <td><?= $order['id'] ?></td>
            <td><?= nl2br(htmlspecialchars($order['items_text'])) ?></td>
            <td><?= number_format((float)$order['total_amount'], 2) ?></td>
            <td><?= $order['is_paid'] ? 'Оплачено' : 'Не оплачено' ?></td>
            <td><?= htmlspecialchars($order['status']) ?></td>
            <td>
                <?php if (!$order['is_paid'] && $order['status'] === 'pending'): ?>
                    <?php $sec = max(0, (int)$order['seconds_left']); ?>
                    <span class="countdown" data-seconds="<?= $sec ?>"><?= gmdate('i:s', $sec) ?></span>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
            <td>
                <?php if (!$order['is_paid'] && $order['status'] === 'pending' && (int)$order['seconds_left'] > 0): ?>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="pay_order">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <button type="submit">Оплатить</button>
                    </form>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<script>

document.querySelectorAll('.countdown').forEach(el => {
    let left = parseInt(el.dataset.seconds, 10);
    const timer = setInterval(() => {
        if (left <= 0) {
            clearInterval(timer);
            location.reload();
            return;
        }
        left--;
        const m = String(Math.floor(left / 60)).padStart(2, '0');
        const s = String(left % 60).padStart(2, '0');
        el.textContent = `${m}:${s}`;
    }, 1000);
});
</script>
</body>
</html>