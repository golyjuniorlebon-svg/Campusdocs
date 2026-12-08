<?php

require_once __DIR__ . "/../../src/session.php";
require_once __DIR__ . "/../../src/bd.php";
require_once __DIR__ . "/../../src/droits.php";
require_once __DIR__ . "/../../src/securite.php";

$utilisateur = exiger_connexion($pdo);

exiger_profil($utilisateur, "administrateur");

$erreurs = [];
$email = "";
$profil = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Vérifier le jeton CSRF
    if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
        $erreurs[] = "Requête invalide. Veuillez réessayer.";
    }

    // Récupérer les données
    $email = trim($_POST["email"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";
    $profil = $_POST["profil"] ?? "";

    // Vérifier l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "Adresse email invalide.";
    } else {
        // Vérifier si l'email existe déjà
        $requete = $pdo->prepare("
            SELECT id
            FROM utilisateurs
            WHERE email = ?
        ");

        $requete->execute([$email]);

        if ($requete->fetch()) {
            $erreurs[] = "Cette adresse email est déjà utilisée.";
        }
    }

    // Vérifier le mot de passe
    if (mb_strlen($mot_de_passe, "UTF-8") < 10) {
        $erreurs[] = "Le mot de passe doit contenir au moins 10 caractères.";
    }

    // Vérifier le profil
    $profils_autorises = [
        "etudiant",
        "enseignant",
        "administrateur"
    ];

    if (!in_array($profil, $profils_autorises, true)) {
        $erreurs[] = "Profil invalide.";
    }

    // Si aucune erreur, enregistrer le compte
    if (empty($erreurs)) {

        // Hacher le mot de passe
        $mot_de_passe_hash = password_hash(
            $mot_de_passe,
            PASSWORD_DEFAULT
        );

        // Insérer le compte
        $requete = $pdo->prepare("
            INSERT INTO utilisateurs (
                email,
                mot_de_passe_hash,
                profil,
                actif
            )
            VALUES (?, ?, ?, 1)
        ");
        journaliser("compte_cree", "email=" . $email . " profil=" . $profil);
        $requete->execute([
            $email,
            $mot_de_passe_hash,
            $profil
        ]);

        header("Location: utilisateurs.php");
        exit;
    }
}
?>

<?php require_once __DIR__ . "/../../views/entete.php"; ?>

<h1>Créer un compte utilisateur</h1>

<?php foreach ($erreurs as $erreur): ?>
    <p style="color: red;">
        <?php echo e($erreur); ?>
    </p>
<?php endforeach; ?>

<form method="POST">

    <input
        type="hidden"
        name="csrf"
        value="<?php echo e(generer_jeton_csrf()); ?>"
    >

    <p>
        <label>Adresse email :</label><br>

        <input
            type="email"
            name="email"
            value="<?php echo e($email); ?>"
            required
        >
    </p>

    <p>
        <label>Mot de passe :</label><br>

        <input
            type="password"
            name="mot_de_passe"
            minlength="10"
            required
        >
    </p>

    <p>
        <label>Profil :</label><br>

        <select name="profil" required>
            <option value="">Choisir un profil</option>

            <option value="etudiant"
                <?php echo $profil === "etudiant" ? "selected" : ""; ?>>
                Étudiant
            </option>

            <option value="enseignant"
                <?php echo $profil === "enseignant" ? "selected" : ""; ?>>
                Enseignant
            </option>

            <option value="administrateur"
                <?php echo $profil === "administrateur" ? "selected" : ""; ?>>
                Administrateur
            </option>
        </select>
    </p>

    <button type="submit">Créer le compte</button>

</form>

<a href="utilisateurs.php">Retour à la liste</a>

<?php require_once __DIR__ . "/../../views/pied.php"; ?>
