<?php
session_start();
// pay.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оплата — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    <main class="page-content">
        <?php include 'inc/pay.html'; ?>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>