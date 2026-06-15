
<?php
session_start();

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION["user"];
?>

<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Головна</title>

<style>

body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f4f4;
}

.container{
    max-width:900px;
    margin:50px auto;
    background:white;
    padding:30px;
    border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,.1);
}

h1{
    margin-top:0;
}

.buttons{
    margin-top:30px;
}

button{
    padding:12px 20px;
    border:none;
    border-radius:5px;
    background:#2c7a4b;
    color:white;
    cursor:pointer;
    margin-right:10px;
    margin-bottom:10px;
    font-size:16px;
}

button:hover{
    background:#22613a;
}

</style>

</head>
<body>

<div class="container">

<h1>Система бронювання столів</h1>

<p>
Ласкаво просимо, <?= htmlspecialchars($user["name"]) ?>!
</p>

<p>
За допомогою даного вебзастосунку можна створювати бронювання та переглядати власні замовлення.
</p>

<div class="buttons">

<button onclick="window.location.href='reservation.php'">
Забронювати столик
</button>

<button onclick="window.location.href='myreservations.php'">
Мої бронювання
</button>

<button onclick="window.location.href='account.php'">
Особистий кабінет
</button>

<?php if ($user["role"] == "worker" || $user["role"] == "admin"): ?>

<button onclick="window.location.href='worker.php'">
Панель працівника
</button>

<?php endif; ?>

<?php if ($user["role"] == "admin"): ?>

<button onclick="window.location.href='admin.php'">
Адмін панель
</button>

<?php endif; ?>

</div>

</div>

</body>
</html>
