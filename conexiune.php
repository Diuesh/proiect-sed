<?php
/**
 * Fișier de conexiune la baza de date XAMPP
 * Folosește PDO pentru conexiune sigură
 */

// Configurarea bazei de date
$host = '127.0.0.1:3307';
$db = 'site_retete';
$user = 'root';
$password = '';

// String de conexiune DSN
$dsn = "mysql:host=$host;dbname=$db";

// Opțiuni PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Creare instanță PDO
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (\PDOException $e) {
    // Afișare eroare
    die('Eroare conexiune: ' . $e->getMessage());
}

?>
