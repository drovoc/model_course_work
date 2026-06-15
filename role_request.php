<?php
session_start();
require __DIR__ . '/conector.php';

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION["user"];
$message = "";
$error = "";

$st = $pdo->prepare(
    "SELECT *
     FROM role_requests
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 1"
);
$st->execute([$user["id"]]);
$request = $st->fetch();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($request && $request["status"] === "pending") {
        $error = "Ви вже подали запит. Очікуйте рішення адміністратора.";
    } else {
        $st = $pdo->prepare(
            "INSERT INTO role_requests (user_id, requested_role, status)
             VALUES (?, 'worker', 'pending')"
        );
        $st->execute([$user["id"]]);
        $message = "Запит на роль працівника відправлено.";
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Запит на роль</title>

<style>
body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f4f4;
}
.container{
    max-width:600px;
    margin:50px auto;
    background:white;
    padding:30px;
    border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,.1);
}
button{
    padding:12px 20px;
    border:none;
    border-radius:5px;
    background:#2c7a4b;
    color:white;
    cursor:pointer;
    font-weight:bold;
    margin-top:15px;
}
button:hover{
    background:#22613a;
}
.back{
    background:#777;
}
.back:hover{
    background:#555;
}
.message{
    color:green;
    font-weight:bold;
}
.error{
    color:red;
    font-weight:bold;
}
</style>
</head>
<body>
<div class="container">
<h1>Запит на роль працівника</h1>
<p>
    На цій сторінці можна подати запит на отримання ролі працівника.
    Після підтвердження адміністратором у вас з’явиться доступ до панелі працівника.
</p>

<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>
<?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($request): ?>
    <p>
        Останній статус запиту:
        <b><?= htmlspecialchars($request["status"]) ?></b>
    </p>
<?php endif; ?>
<form method="post">
    <button type="submit">Подати запит</button>
</form>
<button class="back" onclick="window.location.href='account.php'">
    Назад
</button>
</div>
</body>
</html>