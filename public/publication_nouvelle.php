<?php
require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/bd.php";
require_once __DIR__ . "/../src/droits.php";
require_once __DIR__ . "/../src/securite.php";
require_once __DIR__ . "/../views/entete.php";

$utilisateur = exiger_connexion($pdo);

if ($utilisateur["profil"] !== "enseignant") {
    http_response_code(403);
    exit("Accès interdit. Réservé aux enseignants.");
}

$requete = $pdo->prepare("
    SELECT e.id, e.nom
    FROM enseignements e
    INNER JOIN affectations a
        ON e.id = a.enseignement_id
    WHERE a.utilisateur_id = ?
");

$requete->execute([$utilisateur["id"]]);

$enseignements = $requete->fetchAll();

$erreurs = [];

$titre = "";
$description = "";
$lien = "";
$enseignement_id = "";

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
        $erreurs[] = "Le lien doit être une URL valide commençant par http:// ou https://.";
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
            INSERT INTO publications (
                titre,
                description,
                enseignement_id,
                lien,
                auteur_id
            )
            VALUES (?, ?, ?, ?, ?)
        ");
        journaliser("publication_creee", "enseignement=" . (int) $enseignement_id);
        $requete->execute([
            $titre,
            $description,
            (int) $enseignement_id,
            $lien,
            $utilisateur["id"]
        ]);

        header("Location: publications.php");
        exit;
    }
}

require __DIR__ . "/../views/entete.php";

?>

<h1>Créer une nouvelle publication</h1>

<?php if (!empty($erreurs)): ?>

    <div class="erreurs">

        <?php foreach ($erreurs as $erreur): ?>

            <p><?php echo e($erreur); ?></p>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<form method="post">

    <input
        type="hidden"
        name="csrf"
        value="<?php echo e(generer_jeton_csrf()); ?>"
    >

    <label for="titre">Titre :</label>

    <input
        type="text"
        id="titre"
        name="titre"
        maxlength="150"
        value="<?php echo e($titre); ?>"
        required
    >

    <label for="description">Description :</label>

    <textarea
        id="description"
        name="description"
        required
    ><?php echo e($description); ?></textarea>

    <label for="lien">Lien de la ressource :</label>

    <input
        type="url"
        id="lien"
        name="lien"
        value="<?php echo e($lien); ?>"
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
                value="<?php echo e($ens["id"]); ?>"
                <?php
                echo ((string) $enseignement_id === (string) $ens["id"])
                    ? "selected"
                    : "";
                ?>
            >
                <?php echo e($ens["nom"]); ?>
            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit">Publier</button>

</form>

<?php

require __DIR__ . "/../views/pied.php";

?>
