<?php
// config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // XAMPP default username
define('DB_PASS', '');          // XAMPP default password (empty)
define('DB_NAME', 'farida');
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>