<?php
// Authentification : identifiants, verrouillage après échecs, rechargement des droits

const MAX_ECHECS_LOGIN = 5;    // par compte, sur 15 minutes
const MAX_ECHECS_IP    = 20;   // par adresse, sur 15 minutes

function connecter(PDO $pdo, string $login, string $motDePasse, string $ip): bool
{
    $login = substr($login, 0, 50);   // la colonne fait 50 caractères

    if (verrouille($pdo, $login, $ip)) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT id, mot_de_passe, actif FROM utilisateurs WHERE login = ?');
    $stmt->execute([$login]);
    $u = $stmt->fetch();

    // Vérification même si le compte n'existe pas : temps de réponse homogène
    $hash = $u['mot_de_passe'] ?? password_hash('leurre', PASSWORD_DEFAULT);
    $ok   = $u !== false && password_verify($motDePasse, $hash) && (int) $u['actif'] === 1;

    $pdo->prepare('INSERT INTO tentatives_connexion (login, adresse_ip, reussie) VALUES (?, ?, ?)')
        ->execute([$login, $ip, $ok ? 1 : 0]);

    if (!$ok) {
        return false;
    }

    session_regenerate_id(true);   // nouvel identifiant de session à la connexion
    $_SESSION['utilisateur_id'] = (int) $u['id'];
    return true;
}

function verrouille(PDO $pdo, string $login, string $ip): bool
{
    $stmt = $pdo->prepare(
        'SELECT
           SUM(login = :login)   AS echecs_login,
           SUM(adresse_ip = :ip) AS echecs_ip
         FROM tentatives_connexion
         WHERE reussie = 0 AND tentative_le > NOW() - INTERVAL 15 MINUTE'
    );
    $stmt->execute([':login' => $login, ':ip' => $ip]);
    $r = $stmt->fetch();

    return (int) $r['echecs_login'] >= MAX_ECHECS_LOGIN
        || (int) $r['echecs_ip'] >= MAX_ECHECS_IP;
}

// À appeler sur chaque page protégée : relit le compte, donc une désactivation
// ou un changement de profil prend effet dès la requête suivante
function utilisateurCourant(PDO $pdo): ?array
{
    if (empty($_SESSION['utilisateur_id'])) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, login, nom_affiche, profil, actif FROM utilisateurs WHERE id = ?');
    $stmt->execute([$_SESSION['utilisateur_id']]);
    $u = $stmt->fetch();

    if ($u === false || (int) $u['actif'] !== 1) {
        deconnecter();
        return null;
    }
    return $u;
}

function deconnecter(): void
{
    $_SESSION = [];
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_destroy();
}