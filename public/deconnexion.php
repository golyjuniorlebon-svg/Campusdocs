<?php

require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/securite.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");
    exit("Méthode non autorisée.");
}

if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
    journaliser("refus_deconnexion", "Jeton CSRF invalide");

    http_response_code(403);
    exit("Requête refusée.");
}

journaliser("deconnexion");
$_SESSION = [];
$parametres = session_get_cookie_params();

setcookie(session_name(), "", [
    "expires" => time() - 42000,
    "path" => $parametres["path"],
    "domain" => $parametres["domain"],
    "secure" => $parametres["secure"],
    "httponly" => $parametres["httponly"],
    "samesite" => $parametres["samesite"]
]);

session_destroy();

header("Location: /connexion.php");
exit;