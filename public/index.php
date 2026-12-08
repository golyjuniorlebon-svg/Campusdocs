<?php

require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/securite.php";

$titre_page = "Accueil";

$profil = $_SESSION["profil"] ?? null;
$connecte = $profil !== null;

require_once __DIR__ . "/../views/entete.php";

?>

<section class="accueil-page">

    <section class="accueil-hero">

        <div class="hero-contenu">

            <span class="hero-badge">Plateforme pédagogique</span>

            <h2>
                Bienvenue sur <span>CampusDocs</span>
            </h2>

            <p>
                Une plateforme dédiée à la gestion, au partage
                et à la consultation des publications pédagogiques.
                Retrouvez vos ressources dans un espace centralisé.
            </p>

            <?php if ($connecte): ?>

                <a href="/publications.php" class="btn-accueil">
                    Consulter les publications
                </a>

            <?php else: ?>

                <a href="/connexion.php" class="btn-accueil">
                    Se connecter
                </a>

            <?php endif; ?>

        </div>

    </section>

    <section class="accueil-presentation">

        <h2>À propos de CampusDocs</h2>

        <p>
            CampusDocs facilite l'accès aux ressources pédagogiques
            et permet une meilleure organisation des documents
            destinés à la communauté universitaire.
        </p>

    </section>

    <?php if (!$connecte): ?>

        <section class="accueil-inscription">

            <h2>Accédez à votre espace pédagogique</h2>

            <p>
                Connectez-vous pour consulter les publications
                et accéder aux fonctionnalités correspondant à votre profil.
            </p>

            <a href="/connexion.php" class="btn-accueil">
                Accéder à mon espace
            </a>

        </section>

    <?php endif; ?>

</section>

<?php

require_once __DIR__ . "/../views/pied.php";

?>
