<?php
/*
This file connects to your 'tech_shop' database.
All your shop files (index.php, technicians.php, cart.php)
use this file to get products and technicians.
*/

$host = 'localhost';
$db   = 'tech_haven'; // The database for your products and technicians
$user = 'root';
$pass = ''; // Your XAMPP password is likely empty
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     // This creates the $pdo variable that index.php uses
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>

