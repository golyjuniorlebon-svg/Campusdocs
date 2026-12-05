<?php
// Règles d'accès aux publications.
// Les affectations sont relues en base à chaque appel : un changement d'affectation
// est pris en compte à la requête suivante, sans nouvelle connexion.

function estAffecte(PDO $pdo, int $utilisateurId, int $enseignementId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM affectations WHERE utilisateur_id = ? AND enseignement_id = ?');
    $stmt->execute([$utilisateurId, $enseignementId]);
    return $stmt->fetchColumn() !== false;
}

// Créer : enseignant affecté à l'enseignement.
function peutCreer(PDO $pdo, array $u, int $enseignementId): bool
{
    return $u['profil'] === 'enseignant' && estAffecte($pdo, (int) $u['id'], $enseignementId);
}

// Modifier ou supprimer : enseignant, auteur de la publication,
// et toujours affecté à son enseignement.
function peutGerer(PDO $pdo, array $u, array $publication): bool
{
    return $u['profil'] === 'enseignant'
        && (int) $publication['auteur_id'] === (int) $u['id']
        && estAffecte($pdo, (int) $u['id'], (int) $publication['enseignement_id']);
}