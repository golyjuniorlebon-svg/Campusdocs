<?php

require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/securite.php";

$profil = $_SESSION["profil"] ?? null;
$titre_page = $titre_page ?? "CampusDocs";

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/css/style.css">
    <title><?= e($titre_page) ?> - CampusDocs</title>
</head>

<body>

<header class="site-header">

    <div class="header-container">

        <a href="/index.php" class="logo">
            <span class="logo-icon">C</span>

            <span class="logo-text">
                Campus<span>Docs</span>
                <small>Plateforme pédagogique</small>
            </span>
        </a>

        <nav class="navigation">
            <?php if (isset($_SESSION["email"])): ?>
    
                <span class="utilisateur">
                <?= htmlspecialchars($_SESSION["email"], ENT_QUOTES, "UTF-8") ?>
                    <small>(<?= htmlspecialchars($_SESSION["profil"], ENT_QUOTES, "UTF-8") ?>)</small>
                </span>
            <?php endif; ?>

            <a href="/index.php" class="nav-link">
                Accueil
            </a>

            <?php if ($profil === "etudiant"): ?>

                <a href="/publications.php" class="nav-link">
                    Publications
                </a>

            <?php elseif ($profil === "enseignant"): ?>

                <a href="/publications.php" class="nav-link">
                    Publications
                </a>

                <a href="/publication_nouvelle.php" class="nav-link">
                    Nouvelle publication
                </a>

            <?php elseif ($profil === "administrateur"): ?>

                <a href="/admin/utilisateurs.php" class="nav-link">
                    Comptes
                </a>

                <a href="/admin/enseignements.php" class="nav-link">
                    Enseignements
                </a>

                <a href="/admin/affectations.php" class="nav-link">
                    Affectations
                </a>

            <?php endif; ?>

            <?php if ($profil !== null): ?>

                <form method="POST" action="/deconnexion.php" class="logout-form">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e(generer_jeton_csrf()) ?>"
                    >

                    <button type="submit" class="logout-button">
                        Déconnexion
                    </button>

                </form>

            <?php else: ?>

                <a href="/connexion.php" class="login-button">
                    Se connecter
                </a>

            <?php endif; ?>

        </nav>

    </div>

</header>

<main class="main-container">
