<?php
session_start();
require __DIR__ . '/conector.php';
if (isset($_SESSION["user"])) {
    header("Location: account.php");
    exit;
}
$errors = [];
$errorMessage = "";
function v($k) {
    return isset($_POST[$k]) ? htmlspecialchars($_POST[$k], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : "";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm"] ?? "";
    $name = trim($_POST["name"] ?? "");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Невірний формат email.";
    }
    if ($phone === "") {
        $errors[] = "Вкажіть номер телефону.";
    }
    if ($password !== $confirm) {
        $errors[] = "Паролі не співпадають.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Пароль має бути не коротший за 6 символів.";
    }
    if ($name === "") {
        $errors[] = "Вкажіть ім’я.";
    }
    if (!$errors) {
        $st = $pdo->prepare("SELECT 1 FROM users WHERE email = ? LIMIT 1");
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = "Користувач із таким email уже існує.";
        }
    }
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $ins = $pdo->prepare(
            "INSERT INTO users (email, phone, password_hash, display_name)
             VALUES (?, ?, ?, ?)"
        );
        $ins->execute([$email, $phone, $hash, $name]);
        $uid = (int)$pdo->lastInsertId();
        session_regenerate_id(true);
        $_SESSION["user"] = [
            "id" => $uid,
            "email" => $email,
            "name" => $name,
            "role" => "user",
        ];
        header("Location: account.php");
        exit;
    }
    if ($errors) {
        $errorMessage = "❌ " . implode("<br>❌ ", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Реєстрація</title>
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
        <h1>Створити акаунт</h1>
        <p>Уже маєте акаунт? <a href="login.php">Увійдіть тут</a></p>
        <form method="post" action="register.php">
            <label for="name">Ім’я</label>
            <input type="text" id="name" name="name" required value="<?= v('name') ?>">
            <label for="email">Пошта</label>
            <input type="email" id="email" name="email" required value="<?= v('email') ?>">
            <label for="phone">Номер телефону</label>
            <input type="text" id="phone" name="phone" required value="<?= v('phone') ?>">
            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required>
            <label for="confirm">Підтвердити пароль</label>
            <input type="password" id="confirm" name="confirm" required>
            <?php if (!empty($errorMessage)): ?>
                <div class="error"><?= $errorMessage ?></div>
            <?php endif; ?>

            <button type="submit">Зареєструватися</button>
        </form>
    </div>
</main>
</body>
</html>