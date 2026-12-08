<?php

if (php_sapi_name() !== "cli") {
    exit("Ce script doit être exécuté depuis le terminal.");
}

require_once __DIR__ . "/../src/bd.php";

try {

    $requete = $pdo->query("
        SELECT COUNT(*)
        FROM utilisateurs
        WHERE profil = 'administrateur'
    ");

    $nombre_admins = (int) $requete->fetchColumn();

    if ($nombre_admins > 0) {
        exit("Un administrateur existe déjà. Opération annulée.\n");
    }

    echo "Adresse email du premier administrateur : ";

    $email = trim(fgets(STDIN));

    echo "Mot de passe (10 caractères minimum) : ";

    $mdp = trim(fgets(STDIN));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        exit("Adresse email invalide.\n");
    }

    if (mb_strlen($mdp, "UTF-8") < 10) {
        exit("Le mot de passe doit contenir au moins 10 caractères.\n");
    }

    $requete = $pdo->prepare("
        SELECT id
        FROM utilisateurs
        WHERE email = ?
    ");

    $requete->execute([$email]);

    if ($requete->fetch()) {
        exit("Cette adresse email est déjà utilisée.\n");
    }

    $mot_de_passe_hash = password_hash(
        $mdp,
        PASSWORD_DEFAULT
    );

    // Insérer le premier administrateur
    $requete = $pdo->prepare("
        INSERT INTO utilisateurs (
            email,
            mot_de_passe_hash,
            profil,
            actif
        )
        VALUES (?, ?, 'administrateur', 1)
    ");

    $requete->execute([
        $email,
        $mot_de_passe_hash
    ]);

    echo "Administrateur créé avec succès.\n";

} catch (PDOException $e) {

    exit("Une erreur est survenue pendant la création du compte.\n");
}
