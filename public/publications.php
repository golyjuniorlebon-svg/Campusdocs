<?php

require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/bd.php";
require_once __DIR__ . "/../src/droits.php";
require_once __DIR__ . "/../src/securite.php";
require_once __DIR__ . "/../views/entete.php";

$utilisateur = exiger_connexion($pdo);

if ($utilisateur["profil"] === "administrateur") {
    http_response_code(403);
    echo "Accès interdit.";
    exit;
}

$requete = $pdo->prepare("
    SELECT p.id, p.auteur_id, p.titre, p.description, p.lien, p.date_creation,
       e.nom AS enseignement, u.email AS auteur
    FROM publications p
    JOIN affectations a  ON a.enseignement_id = p.enseignement_id
    JOIN enseignements e ON e.id = p.enseignement_id
    JOIN utilisateurs u  ON u.id = p.auteur_id
    WHERE a.utilisateur_id = ?
    ORDER BY p.date_creation DESC
");
$requete->execute([$_SESSION["utilisateur_id"]]);
$publications = $requete->fetchAll();


require __DIR__ . "/../views/entete.php";

?>
<?php if ($utilisateur["profil"] === "enseignant"): ?>

    <a href="publication_nouvelle.php">
        Nouvelle publication
    </a>

<?php endif; ?>

<?php if (count($publications) === 0): ?>

    <p>Aucune publication</p>

<?php else: ?>

    <?php foreach ($publications as $pub): ?>
    
    <?php if (
    $utilisateur["profil"] === "enseignant" && (int) $pub["auteur_id"] === (int) $utilisateur["id"]
    ): ?>

   <div class="actions-publication">

    <a
    href="/publication_modifier.php?id=<?= (int) $pub['id'] ?>"
    class="bouton-modifier"
    > Modifier 
    </a>

    <form method="POST" action="/publication_supprimer.php">
        <input type="hidden" name="id"
               value="<?= (int) $publication['id'] ?>">

        <input type="hidden" name="csrf"
               value="<?= e(generer_jeton_csrf()) ?>">

        <button type="submit"
                class="bouton-supprimer"
                onclick="return confirm('Voulez-vous supprimer cette publication ?');">
            Supprimer
        </button>
    </form>

</div>

<?php endif; ?>

        <article>

            <h2>
                <?php echo e($pub["titre"]); ?>
            </h2>

            <p>
                <strong>Description :</strong>
                <?php echo e($pub["description"]); ?>
            </p>

            <p>
                <strong>Enseignement :</strong>
                <?php echo e($pub["enseignement"]); ?>
            </p>

            <p>
                <strong>Auteur :</strong>
                <?php echo e($pub["auteur"]); ?>
            </p>

            <p>
                <strong>Date de création :</strong>
                <?php echo e($pub["date_creation"]); ?>
            </p>

            <p>
                <a href="<?php echo e($pub["lien"]); ?>">
                    Ouvrir la ressource
                </a>
            </p>

        </article>

        <hr>

    <?php endforeach; ?>

<?php endif; ?>


<?php

require __DIR__ . "/../views/pied.php";

?>
