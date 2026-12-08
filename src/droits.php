<?php
function exiger_connexion($pdo) {
    if (!isset($_SESSION["utilisateur_id"])){
        header("Location: /connexion.php"); exit;
        }
    $requete = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $requete->execute([$_SESSION["utilisateur_id"]]);
    $ligne = $requete->fetch();
    
    if (!$ligne || $ligne["actif"] != 1) {
        session_destroy();
        header("Location: connexion.php"); exit;
        }

    return $ligne;
    }

function enseignant_affecte($pdo, $utilisateur_id, $enseignement_id) {

    $requete = $pdo->prepare("
        SELECT 1
        FROM affectations
        WHERE utilisateur_id = ?
        AND enseignement_id = ?
    ");

    $requete->execute([
        $utilisateur_id,
        $enseignement_id
    ]);

    return (bool) $requete->fetch();
}

function peut_modifier_publication($pdo, $utilisateur, $publication_id) {

    if ($utilisateur["profil"] !== "enseignant") {
        return false;
    }

    $requete = $pdo->prepare("
        SELECT *
        FROM publications
        WHERE id = ?
    ");

    $requete->execute([$publication_id]);

    $publication = $requete->fetch(PDO::FETCH_ASSOC);

    if (!$publication) {
        return false;
    }

    if ((int) $publication["auteur_id"] !== (int) $utilisateur["id"]) {
        return false;
    }

    if (!enseignant_affecte(
        $pdo,
        $utilisateur["id"],
        $publication["enseignement_id"]
    )) {
        return false;
    }

    return $publication;
}

function exiger_profil($utilisateur, $profil) {
    if (
        !isset($utilisateur["profil"])
        || $utilisateur["profil"] !== $profil
    ) {
        http_response_code(403);
        exit("Accès interdit : vous n'avez pas les droits nécessaires.");
    }
}