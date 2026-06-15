<?php
session_start();
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}
$user = $_SESSION["user"];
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
<title>Особистий кабінет</title>

<style>
body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f4f4;
}
.container{
    max-width:700px;
    margin:50px auto;
    background:white;
    padding:30px;
    border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,.1);
}
h1{
    margin-top:0;
}
.info{
    margin:15px 0;
    font-size:18px;
}
.buttons{
    margin-top:30px;
}
a{
    text-decoration:none;
}
button{
    padding:12px 20px;
    border:none;
    border-radius:5px;
    cursor:pointer;
    background:#2c7a4b;
    color:white;
    margin-right:10px;
}
button:hover{
    background:#22613a;
}
</style>

</head>
<body>
<div class="container">
<h1>Особистий кабінет</h1>
<div class="info">
<b>Ім'я:</b> <?= htmlspecialchars($user["name"]) ?>
</div>
<div class="info">
<b>Email:</b> <?= htmlspecialchars($user["email"]) ?>
</div>
<div class="info">
<b>Роль:</b> <?= htmlspecialchars($user["role"]) ?>
</div>
<p style="color: gray;">
    <a href="role_request.php"
       style="color: gray; text-decoration: none;">
        Бажаєте змінити роль?
    </a>
</p>
<div class="buttons">
<a href="home.php">
<button>Головна</button>
</a>
<button onclick="window.location.href='account.php?logout=1'">
    Вийти
</button>
</div>
</div>
</body>
</html>