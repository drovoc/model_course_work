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
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["add_place"])) {
        $name = trim($_POST["place_name"] ?? "");
        $openTime = $_POST["open_time"] ?? "";
        $closeTime = $_POST["close_time"] ?? "";

        if ($name === "") $errors[] = "Вкажіть назву закладу.";
        if ($openTime === "" || $closeTime === "") $errors[] = "Вкажіть час роботи.";

        if (!$errors) {
            $st = $pdo->prepare("INSERT INTO places (name, open_time, close_time) VALUES (?, ?, ?)");
            $st->execute([$name, $openTime, $closeTime]);
            $message = "Заклад додано.";
        }
    }

    if (isset($_POST["delete_place"])) {
        $placeId = (int)$_POST["delete_place"];

        $st = $pdo->prepare("DELETE FROM tables WHERE place_id = ?");
        $st->execute([$placeId]);

        $st = $pdo->prepare("DELETE FROM places WHERE id = ?");
        $st->execute([$placeId]);

        $message = "Заклад видалено.";
    }

    if (isset($_POST["add_table"])) {
        $placeId = (int)($_POST["place_id"] ?? 0);
        $tableNumber = (int)($_POST["table_number"] ?? 0);
        $seats = (int)($_POST["seats"] ?? 0);

        if ($placeId <= 0) $errors[] = "Оберіть заклад.";
        if ($tableNumber <= 0) $errors[] = "Вкажіть номер столика.";
        if ($seats <= 0) $errors[] = "Вкажіть кількість місць.";

        if (!$errors) {
            $st = $pdo->prepare("INSERT INTO tables (place_id, table_number, seats) VALUES (?, ?, ?)");
            $st->execute([$placeId, $tableNumber, $seats]);
            $message = "Столик додано.";
        }
    }

    if (isset($_POST["delete_table"])) {
        $tableId = (int)$_POST["delete_table"];

        $st = $pdo->prepare("DELETE FROM tables WHERE id = ?");
        $st->execute([$tableId]);

        $message = "Столик видалено.";
    }
}

$places = $pdo->query("SELECT * FROM places ORDER BY name ASC")->fetchAll();

$tables = $pdo->query(
    "SELECT t.id, t.table_number, t.seats, p.name AS place_name
     FROM tables t
     JOIN places p ON p.id = t.place_id
     ORDER BY p.name ASC, t.table_number ASC"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Адмін панель</title>

<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f4f4;
}

.container {
    max-width: 1000px;
    margin: 40px auto;
    background: white;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0,0,0,.1);
}

.block {
    margin-top: 25px;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
}

label {
    display: block;
    margin-top: 12px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    box-sizing: border-box;
}

button {
    padding: 10px 16px;
    border: none;
    border-radius: 5px;
    background: #2c7a4b;
    color: white;
    cursor: pointer;
    margin-top: 12px;
}

button:hover {
    background: #22613a;
}
.del{
    background:#b33a3a;
}
.del:hover{
    background:#8f2d2d;
}
.del-form{
    text-align:center;
}
.nav button {
    margin-right: 10px;
}
.message {
    color: green;
    font-weight: bold;
}
.error {
    color: red;
    font-weight: bold;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
th, td {
    border: 1px solid #ccc;
    padding: 10px;
}
th {
    background: #eee;
}
</style>
</head>

<body>

<div class="container">

<div class="nav">
    <button onclick="window.location.href='home.php'">Головна</button>
    <button onclick="window.location.href='account.php'">Кабінет</button>
    <button onclick="window.location.href='requested.php'">Запити</button>
</div>

<h1>Адмін панель</h1>

<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if ($errors): ?>
    <p class="error"><?= implode("<br>", array_map("htmlspecialchars", $errors)) ?></p>
<?php endif; ?>

<div class="block">
    <h2>Додати заклад</h2>

    <form method="post">
        <label>Назва закладу</label>
        <input type="text" name="place_name" required>
        <label>Час відкриття</label>
        <input type="time" name="open_time" required>
        <label>Час закриття</label>
        <input type="time" name="close_time" required>
        <button type="submit" name="add_place">Додати заклад</button>
    </form>
</div>

<div class="block">
    <h2>Додати столик</h2>

    <form method="post">
        <label>Заклад</label>
        <select name="place_id" required>
            <option value="">Оберіть заклад</option>
            <?php foreach ($places as $place): ?>
                <option value="<?= (int)$place["id"] ?>">
                    <?= htmlspecialchars($place["name"]) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Номер столика</label>
        <input type="number" name="table_number" min="1" required>

        <label>Кількість місць</label>
        <input type="number" name="seats" min="1" required>

        <button type="submit" name="add_table">Додати столик</button>
    </form>
</div>

<div class="block">
    <h2>Заклади</h2>

    <?php if (!$places): ?>
        <p>Закладів ще немає.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Назва</th>
                <th>Відкриття</th>
                <th>Закриття</th>
                <th></th>
            </tr>

            <?php foreach ($places as $place): ?>
                <tr>
                    <td><?= htmlspecialchars($place["name"]) ?></td>
                    <td><?= htmlspecialchars($place["open_time"]) ?></td>
                    <td><?= htmlspecialchars($place["close_time"]) ?></td>
                    <td>
                        <form class="del-form" method="post">
                        <input type="hidden" name="delete_place" value="<?= (int)$place["id"] ?>">
                        <button class="del" type="submit">
                                Видалити
                        </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
<div class="block">
    <h2>Столики</h2>

    <?php if (!$tables): ?>
        <p>Столиків ще немає.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Заклад</th>
                <th>Номер столика</th>
                <th>Кількість місць</th>
                <th></th>
            </tr>

            <?php foreach ($tables as $table): ?>
                <tr>
                    <td><?= htmlspecialchars($table["place_name"]) ?></td>
                    <td><?= (int)$table["table_number"] ?></td>
                    <td><?= (int)$table["seats"] ?></td>
                    <td>
                    <form class="del-form" method="post">
                    <input type="hidden" name="delete_table" value="<?= (int)$table["id"] ?>">
                    <button class="del" type="submit">
                        Видалити
                    </button>
                    </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</div>
</body>
</html>