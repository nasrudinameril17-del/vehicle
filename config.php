<?php
// Database configuration for Vehicle Rental Information System
$host = '127.0.0.1';
$dbname = 'ameril2450377';
$username = 'ameril2450377';
$password = 'ameril2450377';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Please import database.sql and check config.php.');
}
