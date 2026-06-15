<?php
session_start();
require __DIR__ . '/conector.php';

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION["user"]["role"] !== "admin") {
    header("Location: home.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $requestId = (int)($_POST["request_id"] ?? 0);
    $action = $_POST["action"] ?? "";
    if ($requestId > 0 && ($action === "approve" || $action === "reject")) {
        $st = $pdo->prepare(
            "SELECT *
             FROM role_requests
             WHERE id = ?
             LIMIT 1"
        );
        $st->execute([$requestId]);
        $request = $st->fetch();
        if ($request && $request["status"] === "pending") {
            if ($action === "approve") {
                $pdo->beginTransaction();
                $st = $pdo->prepare(
                    "UPDATE users
                     SET role = 'worker'
                     WHERE id = ?"
                );
                $st->execute([(int)$request["user_id"]]);
                $st = $pdo->prepare(
                    "UPDATE role_requests
                     SET status = 'approved'
                     WHERE id = ?"
                );
                $st->execute([$requestId]);
                $pdo->commit();
                $message = "Запит підтверджено. Користувач отримав роль працівника.";
            }
            if ($action === "reject") {
                $st = $pdo->prepare(
                    "UPDATE role_requests
                     SET status = 'rejected'
                     WHERE id = ?"
                );
                $st->execute([$requestId]);
                $message = "Запит відхилено.";
            }
        }
    }
}

$st = $pdo->query(
    "SELECT
        rr.id,
        rr.requested_role,
        rr.status,
        rr.created_at,
        u.display_name,
        u.email,
        u.role
     FROM role_requests rr
     JOIN users u ON u.id = rr.user_id
     ORDER BY rr.created_at DESC"
);

$requests = $st->fetchAll();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Запити на роль</title>
<style>
body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f4f4;
}
.container{
    max-width:1000px;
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
.reject{
    background:#b33a3a;
}
.reject:hover{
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
.actions{
    display:flex;
    justify-content:center;
    gap:8px;
}
.status-pending{
    color:#b8860b;
    font-weight:bold;
}
.status-approved{
    color:green;
    font-weight:bold;
}
.status-rejected{
    color:red;
    font-weight:bold;
}
</style>
</head>

<body>
<div class="container">
<div class="top">
    <h1>Запити на роль працівника</h1>
    <div>
        <button onclick="window.location.href='home.php'">Головна</button>
        <button onclick="window.location.href='admin.php'">Адмін панель</button>
    </div>
</div>

<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if (!$requests): ?>
    <p>Запитів поки немає.</p>
<?php else: ?>
<table>
    <tr>
        <th>Користувач</th>
        <th>Пошта</th>
        <th>Поточна роль</th>
        <th>Запитувана роль</th>
        <th>Статус</th>
        <th>Дата</th>
        <th>Дія</th>
    </tr>
    <?php foreach ($requests as $request): ?>
        <tr>
            <td><?= htmlspecialchars($request["display_name"]) ?></td>
            <td><?= htmlspecialchars($request["email"]) ?></td>
            <td><?= htmlspecialchars($request["role"]) ?></td>
            <td><?= htmlspecialchars($request["requested_role"]) ?></td>
            <td class="status-<?= htmlspecialchars($request["status"]) ?>">
                <?= htmlspecialchars($request["status"]) ?>
            </td>
            <td><?= htmlspecialchars($request["created_at"]) ?></td>
            <td>
                <?php if ($request["status"] === "pending"): ?>
                    <form method="post" class="actions">
                        <input type="hidden" name="request_id" value="<?= (int)$request["id"] ?>">

                        <button type="submit" name="action" value="approve">
                            Підтвердити
                        </button>
                        <button class="reject" type="submit" name="action" value="reject">
                            Відхилити
                        </button>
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