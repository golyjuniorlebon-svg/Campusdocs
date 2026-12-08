<?php

require_once __DIR__ . "/../../src/session.php";
require_once __DIR__ . "/../../src/bd.php";
require_once __DIR__ . "/../../src/droits.php";
require_once __DIR__ . "/../../src/securite.php";

$utilisateur = exiger_connexion($pdo);
exiger_profil($utilisateur, "administrateur");

$erreurs = [];

// Traitement des formulaires
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
        http_response_code(403);
        exit("Jeton CSRF invalide.");
    }

    $action = $_POST["action"] ?? "";

    // Ajouter un enseignement
    if ($action === "ajouter") {
        $nom = trim($_POST["nom"] ?? "");

        if ($nom === "") {
            $erreurs[] = "Le nom est obligatoire.";
        } elseif (mb_strlen($nom, "UTF-8") > 100) {
            $erreurs[] = "Le nom ne doit pas dépasser 100 caractères.";
        }

        if (empty($erreurs)) {
            $requete = $pdo->prepare("
                INSERT INTO enseignements (nom)
                VALUES (?)
            ");

            $requete->execute([$nom]);

            header("Location: enseignements.php");
            exit;
        }
    }

    // Renommer un enseignement
    elseif ($action === "modifier") {
        $id = filter_var(
            $_POST["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $nom = trim($_POST["nom"] ?? "");

        if ($id === false || $id === null || $id <= 0) {
            $erreurs[] = "Identifiant invalide.";
        }

        if ($nom === "") {
            $erreurs[] = "Le nom est obligatoire.";
        } elseif (mb_strlen($nom, "UTF-8") > 100) {
            $erreurs[] = "Le nom ne doit pas dépasser 100 caractères.";
        }

        if (empty($erreurs)) {
            $requete = $pdo->prepare("
                UPDATE enseignements
                SET nom = ?
                WHERE id = ?
            ");

            $requete->execute([$nom, $id]);

            header("Location: enseignements.php");
            exit;
        }
    } else {
        http_response_code(400);
        exit("Action invalide.");
    }
}

// Récupérer les enseignements
$requete = $pdo->query("
    SELECT id, nom
    FROM enseignements
    ORDER BY nom
");

$enseignements = $requete->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once __DIR__ . "/../../views/entete.php"; ?>

<h1>Gestion des enseignements</h1>

<h2>Ajouter un enseignement</h2>

<?php foreach ($erreurs as $erreur): ?>
    <p style="color:red"><?php echo e($erreur); ?></p>
<?php endforeach; ?>

<form method="POST">
    <input type="hidden" name="csrf"
        value="<?php echo e(generer_jeton_csrf()); ?>">

    <input type="hidden" name="action" value="ajouter">

    <label>Nom de l'enseignement :</label>
    <input type="text" name="nom" maxlength="100" required>

    <button type="submit">Ajouter</button>
</form>

<h2>Liste des enseignements</h2>

<table border="1" cellpadding="10">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>Renommer</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($enseignements as $enseignement): ?>
            <tr>
                <td><?php echo e($enseignement["id"]); ?></td>
                <td><?php echo e($enseignement["nom"]); ?></td>

                <td>
                    <form method="POST">
                        <input type="hidden" name="csrf"
                            value="<?php echo e(generer_jeton_csrf()); ?>">

                        <input type="hidden" name="action"
                            value="modifier">

                        <input type="hidden" name="id"
                            value="<?php echo e($enseignement["id"]); ?>">

                        <input type="text" name="nom"
                            value="<?php echo e($enseignement["nom"]); ?>"
                            maxlength="100" required>

                        <button type="submit">Renommer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . "/../../views/pied.php"; ?>
