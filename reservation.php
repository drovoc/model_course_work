<?php
session_start();
require __DIR__ . '/conector.php';

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION["user"];
$message = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tableId = (int)($_POST["table_id"] ?? 0);
    $date = $_POST["reservation_date"] ?? "";
    $time = $_POST["reservation_time"] ?? "";
    if ($tableId <= 0) {
        $errors[] = "Оберіть столик.";
    }
    if ($date === "") {
        $errors[] = "Оберіть дату.";
    }
    if ($time === "") {
        $errors[] = "Оберіть час.";
    }
    if (!$errors) {
        $check = $pdo->prepare(
            "SELECT 1
             FROM reservations
             WHERE table_id = ?
             AND reservation_date = ?
             AND reservation_time = ?
             AND status != 'cancelled'
             LIMIT 1"
        );
        $check->execute([$tableId, $date, $time]);
        if ($check->fetch()) {
            $errors[] = "Цей час уже зайнятий.";
        }
    }
    if (!$errors) {
        $st = $pdo->prepare(
            "INSERT INTO reservations (user_id, table_id, reservation_date, reservation_time)
             VALUES (?, ?, ?, ?)"
        );
        $st->execute([
            $user["id"],
            $tableId,
            $date,
            $time
        ]);
        $message = "Бронювання успішно створено.";
    }
}
$places = $pdo->query(
    "SELECT *
     FROM places
     ORDER BY name ASC"
)->fetchAll();
$tablesRaw = $pdo->query(
    "SELECT 
        t.id,
        t.place_id,
        t.table_number,
        t.seats,
        t.is_active,
        p.open_time,
        p.close_time
     FROM tables t
     JOIN places p ON p.id = t.place_id
     WHERE t.is_active = 1
     ORDER BY t.table_number ASC"
)->fetchAll();

$tablesByPlace = [];
foreach ($tablesRaw as $table) {
    $tablesByPlace[(int)$table["place_id"]][] = $table;
}
$busyRows = $pdo->query(
    "SELECT table_id, reservation_date, reservation_time
     FROM reservations
     WHERE status != 'cancelled'"
)->fetchAll();

$busyTimes = [];
foreach ($busyRows as $row) {
    $tableId = (int)$row["table_id"];
    $date = $row["reservation_date"];
    $time = substr($row["reservation_time"], 0, 5);

    $busyTimes[$tableId][$date][] = $time;
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<title>Бронювання столика</title>
<style>
body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f4f4;
}
.container{
    max-width:1000px;
    margin:40px auto;
    padding:20px;
}
.top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}
button,
.btn{
    padding:10px 16px;
    border:none;
    border-radius:5px;
    background:#2c7a4b;
    color:white;
    cursor:pointer;
    text-decoration:none;
    display:inline-block;
    font-weight:bold;
}
button:hover,
.btn:hover{
    background:#22613a;
}
.cards{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
    gap:20px;
}
.card{
    background:white;
    padding:20px;
    border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,.1);
}
.card h2{
    margin-top:0;
}
.card p{
    color:#555;
}
.message{
    color:green;
    font-weight:bold;
    margin-bottom:15px;
}

.error{
    color:red;
    font-weight:bold;
    margin-bottom:15px;
}
.modal-bg{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.65);
    z-index:10;
}
.modal{
    display:none;
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    width:460px;
    max-width:90%;
    background:white;
    border-radius:8px;
    box-shadow:0 0 20px rgba(0,0,0,.4);
    z-index:20;
}
.modal-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:12px 18px;
    border-bottom:1px solid #bbb9b9;
    font-weight:bold;
}
.close-x{
    cursor:pointer;
    font-size:24px;
    line-height:1;
}
.close-x:hover{
    color:red;
}
.modal-body{
    padding:20px;
}
label{
    display:block;
    margin-top:15px;
    font-weight:bold;
}
select,
input{
    width:100%;
    padding:10px;
    margin-top:5px;
    box-sizing:border-box;
}
.time-blocks{
    display:grid;
    grid-template-columns:repeat(5,1fr);
    gap:8px;
    margin-top:8px;
}
.time-btn{
    padding:10px;
    border:none;
    border-radius:5px;
    background:#2c7a4b;
    color:white;
    cursor:pointer;
    font-weight:bold;
}
.time-btn:hover{
    background:#22613a;
}
.time-btn.selected{
    background:#1f4f33;
}
.time-btn.busy{
    background:#999;
    cursor:not-allowed;
}
.modal-actions{
    margin-top:20px;
    display:flex;
    justify-content:center;
    gap:10px;
}
.cancel{
    background:#777;
}
.cancel:hover{
    background:#555;
}
.no-tables{
    color:#777;
    font-style:italic;
}
</style>
</head>

<body>

<div class="container">
<div class="top">
    <h1>Бронювання столика</h1>
    <div>
        <button onclick="window.location.href='home.php'">Головна</button>
        <button onclick="window.location.href='myreservations.php'">Мої бронювання</button>
    </div>
</div>
<?php if ($message): ?>
    <p class="message"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>
<?php if ($errors): ?>
    <p class="error"><?= implode("<br>", array_map("htmlspecialchars", $errors)) ?></p>
<?php endif; ?>

<h2>Оберіть заклад</h2>

<?php if (!$places): ?>
    <p>Закладів поки немає.</p>
<?php else: ?>
<div class="cards">
    <?php foreach ($places as $place): ?>
        <?php
            $placeId = (int)$place["id"];
            $hasTables = !empty($tablesByPlace[$placeId]);
        ?>
        <div class="card">
            <h2><?= htmlspecialchars($place["name"]) ?></h2>
            <p>
                Час роботи:
                <?= htmlspecialchars(substr($place["open_time"], 0, 5)) ?>
                -
                <?= htmlspecialchars(substr($place["close_time"], 0, 5)) ?>
            </p>
            <?php if ($hasTables): ?>
                <button
                    onclick="openModal(
                        <?= $placeId ?>,
                        '<?= htmlspecialchars($place["name"], ENT_QUOTES) ?>'
                    )"
                >
                    Обрати
                </button>
            <?php else: ?>
                <p class="no-tables">У закладі немає столиків</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>
</div>
<div class="modal-bg" id="modalBg" onclick="closeModal()"></div>
<div class="modal" id="reservationModal">
    <div class="modal-header">
        <span id="modalTitle">Бронювання</span>
        <span class="close-x" onclick="closeModal()">×</span>
    </div>
    <div class="modal-body">
        <form method="post" action="reservation.php">
            <label>Оберіть столик</label>
            <select name="table_id" id="tableSelect" required>
                <option value="">Оберіть столик</option>
            </select>
            <label>Дата</label>
            <input type="date" name="reservation_date" id="dateInput" required>
            <label>Час</label>
            <div id="timeBlocks" class="time-blocks"></div>
            <input type="hidden" name="reservation_time" id="reservationTime" required>
            <div class="modal-actions">
                <button type="submit">Забронювати</button>
                <button type="button" class="cancel" onclick="closeModal()">Закрити</button>
            </div>
        </form>
    </div>
</div>
<script>
const tablesByPlace = <?= json_encode($tablesByPlace, JSON_UNESCAPED_UNICODE) ?>;
const busyTimes = <?= json_encode($busyTimes, JSON_UNESCAPED_UNICODE) ?>;
const tableSelect = document.getElementById("tableSelect");
const dateInput = document.getElementById("dateInput");
const timeBlocks = document.getElementById("timeBlocks");
const reservationTime = document.getElementById("reservationTime");

function openModal(placeId, placeName){
    const modalBg = document.getElementById("modalBg");
    const modal = document.getElementById("reservationModal");
    const title = document.getElementById("modalTitle");
    title.textContent = "Бронювання: " + placeName;
    tableSelect.innerHTML = '<option value="">Оберіть столик</option>';
    timeBlocks.innerHTML = "";
    reservationTime.value = "";
    dateInput.value = "";
    if(tablesByPlace[placeId]){
        tablesByPlace[placeId].forEach(table => {
            const option = document.createElement("option");
            option.value = table.id;
            option.textContent = "Столик №" + table.table_number + ", місць: " + table.seats;
            tableSelect.appendChild(option);
        });
    }
    modalBg.style.display = "block";
    modal.style.display = "block";
}
function closeModal(){
    document.getElementById("modalBg").style.display = "none";
    document.getElementById("reservationModal").style.display = "none";
}
tableSelect.addEventListener("change", renderTimeBlocks);
dateInput.addEventListener("change", renderTimeBlocks);
function renderTimeBlocks(){
    timeBlocks.innerHTML = "";
    reservationTime.value = "";
    const tableId = tableSelect.value;
    const date = dateInput.value;
    if(!tableId || !date){
        return;
    }
    let selectedTable = null;
    Object.values(tablesByPlace).forEach(tables => {
        tables.forEach(table => {
            if(String(table.id) === String(tableId)){
                selectedTable = table;
            }
        });
    });
    if(!selectedTable){
        return;
    }
    const openHour = parseInt(selectedTable.open_time.substring(0, 2));
    const closeHour = parseInt(selectedTable.close_time.substring(0, 2));
    const busy = busyTimes[tableId] && busyTimes[tableId][date]
        ? busyTimes[tableId][date]
        : [];
    for(let h = openHour; h < closeHour; h++){
        const time = String(h).padStart(2, "0") + ":00";
        const btn = document.createElement("button");
        btn.type = "button";
        btn.textContent = time;
        if(busy.includes(time)){
            btn.className = "time-btn busy";
            btn.disabled = true;
        } else {
            btn.className = "time-btn";
            btn.onclick = () => {
                document.querySelectorAll(".time-btn").forEach(b => {
                    b.classList.remove("selected");
                });
                btn.classList.add("selected");
                reservationTime.value = time;
            };
        }
        timeBlocks.appendChild(btn);
    }
}
</script>
</body>
</html>