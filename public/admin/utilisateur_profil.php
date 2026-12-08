<?php

require_once __DIR__ . "/../../src/session.php";
require_once __DIR__ . "/../../src/bd.php";
require_once __DIR__ . "/../../src/droits.php";
require_once __DIR__ . "/../../src/securite.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Méthode non autorisée.");
}

$utilisateur = exiger_connexion($pdo);
exiger_profil($utilisateur, "administrateur");

if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
    http_response_code(403);
    exit("Jeton CSRF invalide.");
}

$id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    http_response_code(400);
    exit("Identifiant invalide.");
}

$profil = $_POST["profil"] ?? "";

$profils_autorises = [
    "etudiant",
    "enseignant",
    "administrateur"
];

if (!in_array($profil, $profils_autorises, true)) {
    http_response_code(400);
    exit("Profil invalide.");
}

if ((int) $id === (int) $utilisateur["id"]) {
    http_response_code(403);
    exit("Vous ne pouvez pas modifier votre propre profil.");
}

$requete = $pdo->prepare("
    SELECT id, profil, actif
    FROM utilisateurs
    WHERE id = ?
");

$requete->execute([$id]);
$compte = $requete->fetch(PDO::FETCH_ASSOC);

if (!$compte) {
    http_response_code(404);
    exit("Compte introuvable.");
}

if (
    $compte["profil"] === "administrateur"
    && (int) $compte["actif"] === 1
    && $profil !== "administrateur"
) {
    $requete = $pdo->query("
        SELECT COUNT(*)
        FROM utilisateurs
        WHERE profil = 'administrateur'
        AND actif = 1
    ");

    $nombre_admins = (int) $requete->fetchColumn();

    if ($nombre_admins <= 1) {
        http_response_code(403);
        exit("Impossible de retirer le profil du dernier administrateur actif.");
    }
}

$requete = $pdo->prepare("
    UPDATE utilisateurs
    SET profil = ?
    WHERE id = ?
");

journaliser("profil_modifie", "id=" . $id . " profil=" . $profil);

$requete->execute([$profil, $id]);

header("Location: utilisateurs.php");
exit;
