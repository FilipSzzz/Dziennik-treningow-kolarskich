<?php
$e = $e ?? new \Exception('Nieznany błąd');
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VeloLog - Błąd</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="error-page">
    <div class="error-container">
        <h1>Coś poszło nie tak</h1>
        <p>Wystąpił problem z systemem.</p>
        <p class="error-details">Szczegóły: <?= htmlspecialchars($e->getMessage()) ?></p>
        <a href="/" class="btn">Spróbuj ponownie</a>
    </div>
</body>
</html>
