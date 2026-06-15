<?php
session_start();
require __DIR__ . '/conector.php';

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION["user"]["role"] !== "worker" && $_SESSION["user"]["role"] !== "admin") {
    header("Location: home.php");
    exit;
}
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_reservation"])) {
    $reservationId = (int)$_POST["cancel_reservation"];
    $st = $pdo->prepare(
        "UPDATE reservations
         SET status = 'cancelled'
         WHERE id = ?"
    );
    $st->execute([$reservationId]);
    $message = "Бронювання скасовано.";
}

$st = $pdo->query(
    "SELECT 
        r.id,
        r.reservation_date,
        r.reservation_time,
        r.status,
        u.display_name,
        u.email,
        u.phone,
        t.table_number,
        t.seats,
        p.name AS place_name
     FROM reservations r
     JOIN users u ON u.id = r.user_id
     JOIN tables t ON t.id = r.table_id
     JOIN places p ON p.id = t.place_id
     ORDER BY r.reservation_date DESC, r.reservation_time DESC"
);
$reservations = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Панель працівника</title>

<style>
body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f4f4;
}
.container{
    max-width:1100px;
    margin:40px auto;
    background:white;
    padding:30px;
    border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,.1);
}
.top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}
button{
    padding:10px 16px;
    border:none;
    border-radius:5px;
    background:#2c7a4b;
    color:white;
    cursor:pointer;
    font-weight:bold;
}
button:hover{
    background:#22613a;
}
.cancel{
    background:#b33a3a;
}
.cancel:hover{
    background:#8f2d2d;
}
.message{
    color:green;
    font-weight:bold;
}
table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}
th,td{
    border:1px solid #ccc;
    padding:10px;
    text-align:center;
}
th{
    background:#eee;
}
.status-confirmed{
    color:green;
    font-weight:bold;
}
.status-active{
    color:green;
    font-weight:bold;
}
.status-cancelled{
    color:red;
    font-weight:bold;
}
</style>
</head>
<body>
<div class="container">
<div class="top">
    <h1>Панель працівника</h1>
    <div>
        <button onclick="window.location.href='home.php'">Головна</button>
        <button onclick="window.location.href='account.php'">Кабінет</button>
    </div>
</div>
<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>
<?php if (!$reservations): ?>
    <p>Бронювань поки немає.</p>
<?php else: ?>

<table>
    <tr>
        <th>Користувач</th>
        <th>Телефон</th>
        <th>Пошта</th>
        <th>Заклад</th>
        <th>Столик</th>
        <th>Місць</th>
        <th>Дата</th>
        <th>Час</th>
        <th>Статус</th>
        <th>Дія</th>
    </tr>
    <?php foreach ($reservations as $reservation): ?>
        <tr>
            <td><?= htmlspecialchars($reservation["display_name"]) ?></td>
            <td><?= htmlspecialchars($reservation["phone"] ?? "-") ?></td>
            <td><?= htmlspecialchars($reservation["email"]) ?></td>
            <td><?= htmlspecialchars($reservation["place_name"]) ?></td>
            <td>№<?= (int)$reservation["table_number"] ?></td>
            <td><?= (int)$reservation["seats"] ?></td>
            <td><?= htmlspecialchars($reservation["reservation_date"]) ?></td>
            <td><?= htmlspecialchars(substr($reservation["reservation_time"], 0, 5)) ?></td>
            <td class="status-<?= htmlspecialchars($reservation["status"]) ?>">
                <?= htmlspecialchars($reservation["status"]) ?>
            </td>
            <td>
                <?php if ($reservation["status"] !== "cancelled"): ?>
                    <form method="post">
                        <input type="hidden" name="cancel_reservation" value="<?= (int)$reservation["id"] ?>">
                        <button class="cancel" type="submit">Скасувати</button>
                    </form>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
</body>
</html>