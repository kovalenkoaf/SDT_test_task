<?php

// Конфигурация БД
$dbHost = 'localhost';
$dbName = 'test_db';
$dbUser = 'root';
$dbPass = '';

$inputFile = $argv[1] ?? null;  

if (!$inputFile || !file_exists($inputFile)) {
    die("Файл не задан");
}

$errorFile = dirname($inputFile) . '/invalid_lines_' . date('Ymd_His') . '.txt';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage() . "\n");
}

$handle = fopen($inputFile, 'r');
if (!$handle) {
    die("Невозможно открыть файл: $inputFile\n");
}

$invalidHandle = fopen($errorFile, 'w');
if (!$invalidHandle) {
    die("Невозможно создать файл логирования: $errorFile\n");
}

$lineNum = 0;
$insertStmt = $pdo->prepare("INSERT INTO orders (item_id, customer_id, comment, status, order_date) VALUES (?, ?, ?, 'new', NOW())");

while (($line = fgets($handle)) !== false) {
    $lineNum++;
    $line = trim($line);
    if (empty($line)) continue;

    $parts = explode(';', $line);
    if (count($parts) !== 3) {
        fwrite($invalidHandle, "Строка $lineNum: неверное количество полей -> $line\n");
        continue;
    }

    list($itemId, $customerId, $comment) = $parts;
    $comment = trim($comment);

    // Валидация: ID товара и клиента — целые числа > 0
    if (!ctype_digit($itemId) || (int)$itemId <= 0) {
        fwrite($invalidHandle, "Строка $lineNum: невверный item_id ($itemId) -> $line\n");
        continue;
    }
    if (!ctype_digit($customerId) || (int)$customerId <= 0) {
        fwrite($invalidHandle, "Строка $lineNum: невверный customer_id ($customerId) -> $line\n");
        continue;
    }

    // Проверка существования товара и клиента в БД 
    $checkItem = $pdo->prepare("SELECT id FROM merchandise WHERE id = ?");
    $checkItem->execute([$itemId]);
    if (!$checkItem->fetch()) {
        fwrite($invalidHandle, "Строка $lineNum: item_id $itemId не существует в БД -> $line\n");
        continue;
    }

    $checkCustomer = $pdo->prepare("SELECT id FROM clients WHERE id = ?");
    $checkCustomer->execute([$customerId]);
    if (!$checkCustomer->fetch()) {
        fwrite($invalidHandle, "Строка $lineNum: customer_id $customerId не существует в БД -> $line\n");
        continue;
    }

    // Вставка валидной строки
    try {
        $insertStmt->execute([$itemId, $customerId, $comment]);
    } catch (PDOException $e) {
        fwrite($invalidHandle, "Строка $lineNum: Ошибка БД (" . $e->getMessage() . ") -> $line\n");
    }
}

fclose($handle);
fclose($invalidHandle);

echo "Импорт завершен. Файл с ошибками: $errorFile\n";