<?php
session_start();
require __DIR__ . '/conector.php';

if (isset($_SESSION["user"])) {
    header("Location: account.php");
    exit;
}
$errorMessage = "";
function v($k) {
    return isset($_POST[$k]) ? htmlspecialchars($_POST[$k], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : "";
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    if ($email === "" || $password === "") {
        $errorMessage = "Вкажіть email і пароль.";
    } else {
        $st = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $st->execute([$email]);
        $user = $st->fetch();
        if (!$user || !password_verify($password, $user["password_hash"])) {
            $errorMessage = "Невірний email або пароль.";
        } else {
            session_regenerate_id(true);
            $_SESSION["user"] = [
                "id" => (int)$user["id"],
                "email" => $user["email"],
                "name" => $user["display_name"],
                "role" => $user["role"],
            ];
            header("Location: account.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Вхід</title>
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f4f4;
}
main {
    min-height: 90vh;
    display: flex;
    justify-content: center;
    align-items: center;
}
.container {
    background: #fff;
    padding: 30px;
    max-width: 420px;
    width: 100%;
    border-radius: 6px;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    color: #111;
}
h1 {
    text-align: center;
    margin-bottom: 10px;
}
p {
    text-align: center;
}
label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}
input {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    border: 1px solid #ccc;
    border-radius: 4px;
}
button {
    background: #2c7a4b;
    color: #fff;
    border: none;
    padding: 12px;
    font-weight: bold;
    border-radius: 4px;
    cursor: pointer;
    width: 100%;
    margin-top: 20px;
}
button:hover {
    background: #22613a;
}
.error {
    color: red;
    font-size: 0.9em;
    margin-top: 15px;
    text-align: center;
}
a {
    color: #1a0dab;
    font-weight: bold;
    text-decoration: none;
}
</style>
</head>
<body>
<main>
    <div class="container">
        <h1>Вхід до системи</h1>
        <p>
            Немає акаунта?
            <a href="register.php">Зареєструйтесь тут</a>
        </p>
        <form method="post" action="login.php">
            <label for="email">Пошта</label>
            <input type="email" id="email" name="email" required value="<?= v('email') ?>">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required>
            <?php if (!empty($errorMessage)): ?>
                <div class="error"><?= $errorMessage ?></div>
            <?php endif; ?>
            <button type="submit">Увійти</button>
        </form>
    </div>
</main>
</body>
</html>