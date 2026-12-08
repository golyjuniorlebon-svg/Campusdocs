<?php
require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/bd.php";
require_once __DIR__ . "/../src/droits.php";
require_once __DIR__ . "/../views/entete.php";

$utilisateur = exiger_connexion($pdo);
echo "Connecté : " . $utilisateur["email"];

require_once __DIR__ . "/../views/pied.php"; ?>

