<?php

// Konfiguracja połączenia z bazą danych
$host = getenv('DB_HOST') ?: 'db';
$port = getenv('DB_PORT') ?: '5432';
$dbname = getenv('DB_NAME') ?: 'velolog';
$user = getenv('DB_USER') ?: 'velolog';
$pass = getenv('DB_PASS') ?: 'velologpassword';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Usunięcie starych tabel (kolejność ważna - klucze obce)
    $pdo->exec("DROP TABLE IF EXISTS workout_tags");
    $pdo->exec("DROP TABLE IF EXISTS tags");
    $pdo->exec("DROP TABLE IF EXISTS workouts");
    $pdo->exec("DROP TABLE IF EXISTS bikes");
    $pdo->exec("DROP TABLE IF EXISTS users");

    // Tworzenie tabel
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'user'
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bikes (
            id SERIAL PRIMARY KEY,
            name TEXT NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tags (
            id SERIAL PRIMARY KEY,
            name TEXT NOT NULL UNIQUE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS workouts (
            id SERIAL PRIMARY KEY,
            user_id INTEGER NOT NULL,
            bike_id INTEGER,
            distance REAL NOT NULL,
            avg_power INTEGER,
            ftp INTEGER,
            avg_hr INTEGER,
            max_hr INTEGER,
            duration INTEGER,
            image_path TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (bike_id) REFERENCES bikes(id)
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS workout_tags (
            workout_id INTEGER NOT NULL,
            tag_id INTEGER NOT NULL,
            PRIMARY KEY (workout_id, tag_id),
            FOREIGN KEY (workout_id) REFERENCES workouts(id) ON DELETE CASCADE,
            FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
        )
    ");

    // Dodanie domyślnego admina
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, password, role) VALUES ('admin', '$hash', 'admin')");
        echo "Dodano użytkownika 'admin' (hasło: password123).\n";
    }

    // Przykładowe rowery
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bikes");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO bikes (name) VALUES ('Szosa')");
        $pdo->exec("INSERT INTO bikes (name) VALUES ('MTB')");
        $pdo->exec("INSERT INTO bikes (name) VALUES ('Gravel')");
        echo "Dodano przykładowe rowery.\n";
    }

    // Przykładowe tagi
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tags");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO tags (name) VALUES ('Górskie')");
        $pdo->exec("INSERT INTO tags (name) VALUES ('Interwały')");
        $pdo->exec("INSERT INTO tags (name) VALUES ('Regeneracja')");
        echo "Dodano przykładowe tagi.\n";
    }

} catch (PDOException $e) {
    echo "Błąd bazy danych: " . $e->getMessage() . "\n";
}
