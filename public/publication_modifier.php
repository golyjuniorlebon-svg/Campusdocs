
<?php

require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/bd.php";
require_once __DIR__ . "/../src/droits.php";
require_once __DIR__ . "/../src/securite.php";

$utilisateur = exiger_connexion($pdo);

$publication_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$publication_id || $publication_id <= 0) {
    http_response_code(400);
    exit("Publication invalide.");
}

$publication = peut_modifier_publication(
    $pdo,
    $utilisateur,
    $publication_id
);

if ($publication === false) {
    http_response_code(403);
    exit("Accès interdit. Vous ne pouvez pas modifier cette publication.");
}

$erreurs = [];

$titre = $publication["titre"];
$description = $publication["description"];
$lien = $publication["lien"];
$enseignement_id = (string) $publication["enseignement_id"];

$requete = $pdo->prepare("
    SELECT e.id, e.nom
    FROM enseignements e
    INNER JOIN affectations a
        ON e.id = a.enseignement_id
    WHERE a.utilisateur_id = ?
");

$requete->execute([$utilisateur["id"]]);
$enseignements = $requete->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

        if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
        http_response_code(403);
        exit("Jeton CSRF invalide.");
    }

    $titre = trim($_POST["titre"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $lien = trim($_POST["lien"] ?? "");
    $enseignement_id = $_POST["enseignement_id"] ?? "";

    if ($titre === "") {
        $erreurs[] = "Le titre est obligatoire.";
    } elseif (mb_strlen($titre, "UTF-8") > 150) {
        $erreurs[] = "Le titre ne doit pas dépasser 150 caractères.";
    }

    if ($description === "") {
        $erreurs[] = "La description est obligatoire.";
    }

    if (
        !filter_var($lien, FILTER_VALIDATE_URL)
        || (
            !str_starts_with($lien, "https://")
            && !str_starts_with($lien, "http://")
        )
    ) {
        $erreurs[] = "Le lien doit être une URL valide.";
    }

    if (
        !is_string($enseignement_id)
        || !ctype_digit($enseignement_id)
        || !enseignant_affecte(
            $pdo,
            $utilisateur["id"],
            $enseignement_id
        )
    ) {
        $erreurs[] = "Enseignement invalide ou non autorisé.";
    }

    if (empty($erreurs)) {

        $requete = $pdo->prepare("
            UPDATE publications
            SET titre = ?,
                description = ?,
                lien = ?
            WHERE id = ?
            AND auteur_id = ?
        ");

        $requete->execute([
            $titre,
            $description,
            $lien,
            $publication_id,
            $utilisateur["id"]
        ]);

        journaliser(
            "publication_modifiee",
            "id=" . $publication_id
        );

        header("Location: /publications.php");
        exit;
    }
}

require_once __DIR__ . "/../views/entete.php";

?>

<h1>Modifier une publication</h1>

<?php if (!empty($erreurs)): ?>

    <div class="erreur">

        <?php foreach ($erreurs as $erreur): ?>

            <p><?= e($erreur) ?></p>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<form method="POST">

    <input
        type="hidden"
        name="csrf"
        value="<?= e(generer_jeton_csrf()) ?>"
    >

    <label for="titre">Titre :</label>

    <input
        type="text"
        id="titre"
        name="titre"
        maxlength="150"
        value="<?= e($titre) ?>"
        required
    >

    <label for="description">Description :</label>

    <textarea
        id="description"
        name="description"
        required
    ><?= e($description) ?></textarea>

    <label for="lien">Lien :</label>

    <input
        type="url"
        id="lien"
        name="lien"
        value="<?= e($lien) ?>"
        required
    >

    <label for="enseignement_id">Enseignement :</label>

    <select
        id="enseignement_id"
        name="enseignement_id"
        required
    >

        <option value="">Choisir un enseignement</option>

        <?php foreach ($enseignements as $ens): ?>

            <option
                value="<?= e($ens["id"]) ?>"
                <?= ((string) $enseignement_id === (string) $ens["id"])
                    ? "selected"
                    : "" ?>
            >
                <?= e($ens["nom"]) ?>
            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit">
        Enregistrer les modifications
    </button>

    <a href="/publications.php">Annuler</a>

</form>

<?php require_once __DIR__ . "/../views/pied.php"; ?>
