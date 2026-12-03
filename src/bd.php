<?php
$config = require __DIR__ . '/../config/config.php';

$pdo = new PDO(
    "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
    $config['user'],
    $config['password'],
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // les erreurs sont signalées
        PDO::ATTR_EMULATE_PREPARES   => false,                   // vraies requêtes préparées
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);