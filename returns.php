<?php
session_start();
// returns.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Возврат товара</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    <main class="page-content">
        <?php include 'inc/returns.html'; ?>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>