<?php
require __DIR__ . '/../src/bd.php';        // fournit $pdo
require __DIR__ . '/../src/securite.php';
require __DIR__ . '/../src/auth.php';

demarrerSession();
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $login      = trim($_POST['login'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if (connecter($pdo, $login, $motDePasse, $_SERVER['REMOTE_ADDR'])) {
        header('Location: /publications.php');
        exit;
    }
    // Même message dans tous les cas : ni compte existant, ni verrouillage révélés
    $erreur = 'Identifiant ou mot de passe incorrect, ou compte temporairement bloqué.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><title>Connexion - CampusDocs</title></head>
<body>
<h1>Connexion</h1>
<?php if ($erreur !== null): ?>
    <p><?= echapper($erreur) ?></p>
<?php endif; ?>
<form method="post" action="connexion.php">
    <input type="hidden" name="csrf" value="<?= echapper(jetonCsrf()) ?>">
    <label>Identifiant <input type="text" name="login" maxlength="50" required></label>
    <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
    <button type="submit">Se connecter</button>
</form>
</body>
</html>