<?php

require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/bd.php";
require_once __DIR__ . "/../src/droits.php";
require_once __DIR__ . "/../src/securite.php";
require_once __DIR__ . "/../views/entete.php";

$utilisateur = exiger_connexion($pdo);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Méthode non autorisée.");
}

if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
    http_response_code(403);
    exit("Jeton CSRF invalide.");
}

$publication_id = $_POST["id"] ?? "";

if (
    !is_string($publication_id)
    || !ctype_digit($publication_id)
    || (int) $publication_id <= 0
) {
    http_response_code(403);
    exit("Identifiant de publication invalide.");
}

$publication = peut_modifier_publication(
    $pdo,
    $utilisateur,
    (int) $publication_id
);

if ($publication === false) {
    http_response_code(403);
    exit("Accès interdit. Vous ne pouvez pas supprimer cette publication.");
}

$requete = $pdo->prepare("
    DELETE FROM publications
    WHERE id = ?
    AND auteur_id = ?
");

journaliser("publication_supprimee", "id=" . $publication_id);

$requete->execute([
    (int) $publication_id,
    $utilisateur["id"]
]);

header("Location: publications.php");
exit;