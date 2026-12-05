<?php
require __DIR__ . '/../src/bd.php';
require __DIR__ . '/../src/securite.php';
require __DIR__ . '/../src/auth.php';

demarrerSession();
$u = utilisateurCourant($pdo);
if ($u === null) {
    header('Location: /connexion.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><title>Contrôle de session - CampusDocs</title></head>
<body>
<h1>Page protégée de contrôle</h1>
<p>Connecté : <?= echapper($u['login']) ?></p>
<p>Profil relu à cette requête : <?= echapper($u['profil']) ?></p>
</body>
</html>