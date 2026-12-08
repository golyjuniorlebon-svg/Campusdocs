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

    // Vérifier le jeton CSRF
    if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
        http_response_code(403);
        exit("Jeton CSRF invalide.");
    }

    $action = $_POST["action"] ?? "";

    // Récupérer et valider les identifiants
    $uid = filter_var(
        $_POST["utilisateur_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    $eid = filter_var(
        $_POST["enseignement_id"] ?? "",
        FILTER_VALIDATE_INT
    );

    if ($uid === false || $uid === null || $uid <= 0) {
        $erreurs[] = "Identifiant utilisateur invalide.";
    }

    if ($eid === false || $eid === null || $eid <= 0) {
        $erreurs[] = "Identifiant enseignement invalide.";
    }

    // Vérifier que l'action est autorisée
    if (!in_array($action, ["ajouter", "retirer"], true)) {
        $erreurs[] = "Action invalide.";
    }

    if (empty($erreurs)) {

        // Interdire de modifier ses propres affectations
        if ((int) $uid === (int) $utilisateur["id"]) {
            http_response_code(403);
            exit("Vous ne pouvez pas modifier vos propres affectations.");
        }

        // Vérifier l'existence de l'utilisateur et son profil
        $requete = $pdo->prepare("
            SELECT id, profil
            FROM utilisateurs
            WHERE id = ?
        ");

        $requete->execute([$uid]);
        $compte = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$compte) {
            $erreurs[] = "Utilisateur introuvable.";
        } elseif (!in_array(
            $compte["profil"],
            ["etudiant", "enseignant"],
            true
        )) {
            $erreurs[] = "Seuls les étudiants et enseignants peuvent être affectés.";
        }

        // Vérifier l'existence de l'enseignement
        $requete = $pdo->prepare("
            SELECT id
            FROM enseignements
            WHERE id = ?
        ");

        $requete->execute([$eid]);
        $enseignement = $requete->fetch(PDO::FETCH_ASSOC);

        if (!$enseignement) {
            $erreurs[] = "Enseignement introuvable.";
        }
    }

    // Exécuter l'action si tout est valide
    if (empty($erreurs)) {

        if ($action === "ajouter") {

            // Vérifier que l'affectation n'existe pas déjà
            if (enseignant_affecte($pdo, $uid, $eid)) {
                $erreurs[] = "Cette affectation existe déjà.";
            } else {
                $requete = $pdo->prepare("
                    INSERT INTO affectations (
                        utilisateur_id,
                        enseignement_id
                    )
                    VALUES (?, ?)
                ");

                $requete->execute([$uid, $eid]);

                header("Location: affectations.php");
                exit;
            }
        }

        elseif ($action === "retirer") {

            $requete = $pdo->prepare("
                DELETE FROM affectations
                WHERE utilisateur_id = ?
                AND enseignement_id = ?
            ");

            $requete->execute([$uid, $eid]);

            header("Location: affectations.php");
            exit;
        }
    }
}

// Récupérer les affectations actuelles
$requete = $pdo->query("
    SELECT
        u.id AS utilisateur_id,
        u.email,
        e.id AS enseignement_id,
        e.nom
    FROM affectations a
    JOIN utilisateurs u
        ON u.id = a.utilisateur_id
    JOIN enseignements e
        ON e.id = a.enseignement_id
    ORDER BY e.nom, u.email
");

$affectations = $requete->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les étudiants et enseignants
$requete = $pdo->query("
    SELECT id, email, profil
    FROM utilisateurs
    WHERE profil IN ('etudiant', 'enseignant')
    ORDER BY email
");

$comptes = $requete->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les enseignements
$requete = $pdo->query("
    SELECT id, nom
    FROM enseignements
    ORDER BY nom
");

$enseignements = $requete->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once __DIR__ . "/../../views/entete.php"; ?>

<h1>Gestion des affectations</h1>

<?php foreach ($erreurs as $erreur): ?>
    <p style="color:red"><?php echo e($erreur); ?></p>
<?php endforeach; ?>

<h2>Affecter un utilisateur</h2>

<form method="POST">
    <input type="hidden" name="csrf"
        value="<?php echo e(generer_jeton_csrf()); ?>">

    <input type="hidden" name="action" value="ajouter">

    <p>
        <label>Utilisateur :</label><br>

        <select name="utilisateur_id" required>
            <option value="">Choisir un utilisateur</option>

            <?php foreach ($comptes as $compte): ?>
                <option value="<?php echo e($compte["id"]); ?>">
                    <?php
                    echo e($compte["email"])
                        . " (" . e($compte["profil"]) . ")";
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <label>Enseignement :</label><br>

        <select name="enseignement_id" required>
            <option value="">Choisir un enseignement</option>

            <?php foreach ($enseignements as $enseignement): ?>
                <option value="<?php echo e($enseignement["id"]); ?>">
                    <?php echo e($enseignement["nom"]); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <button type="submit">Affecter</button>
</form>

<h2>Liste des affectations</h2>

<table border="1" cellpadding="10">
    <thead>
        <tr>
            <th>Utilisateur</th>
            <th>Enseignement</th>
            <th>Action</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($affectations as $affectation): ?>
            <tr>
                <td><?php echo e($affectation["email"]); ?></td>
                <td><?php echo e($affectation["nom"]); ?></td>

                <td>
                    <form method="POST">
                        <input type="hidden" name="csrf"
                            value="<?php echo e(generer_jeton_csrf()); ?>">

                        <input type="hidden" name="action"
                            value="retirer">

                        <input type="hidden" name="utilisateur_id"
                            value="<?php echo e($affectation["utilisateur_id"]); ?>">

                        <input type="hidden" name="enseignement_id"
                            value="<?php echo e($affectation["enseignement_id"]); ?>">

                        <button type="submit">Retirer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . "/../../views/pied.php"; ?>
