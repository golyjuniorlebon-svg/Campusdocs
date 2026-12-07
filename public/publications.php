<?php
require __DIR__ . '/../src/bd.php';
require __DIR__ . '/../src/securite.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/droits.php';

demarrerSession();
$u = utilisateurCourant($pdo);
if ($u === null) {
    header('Location: /connexion.php');
    exit;
}
if ($u['profil'] === 'administrateur') {
    http_response_code(403);
    exit('Acces refuse : le profil administrateur n a pas de fonction pedagogique.');
}

// Charge une publication, ou null si elle n'existe pas
function chargerPublication(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, titre, description, lien, enseignement_id, auteur_id FROM publications WHERE id = ?');
    $stmt->execute([$id]);
    $pub = $stmt->fetch();
    return $pub === false ? null : $pub;
}

// Valide les champs saisis : retourne les données nettoyées et les erreurs
function champsPublication(array $src): array
{
    $titre       = trim((string) ($src['titre'] ?? ''));
    $description = trim((string) ($src['description'] ?? ''));
    $lien        = trim((string) ($src['lien'] ?? ''));
    $erreurs     = [];

    if ($titre === '' || strlen($titre) > 200) {
        $erreurs[] = 'Le titre est obligatoire (200 caracteres maximum).';
    }
    if ($description === '' || strlen($description) > 5000) {
        $erreurs[] = 'La description est obligatoire (5000 caracteres maximum).';
    }
    if (strlen($lien) > 500 || filter_var($lien, FILTER_VALIDATE_URL) === false
        || !preg_match('#^https?://#i', $lien)) {
        $erreurs[] = 'Le lien doit etre une adresse http ou https valide.';
    }
    return [['titre' => $titre, 'description' => $description, 'lien' => $lien], $erreurs];
}

$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
$erreurs = [];
$edition = null;   // publication affichée dans le formulaire de modification

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'creer') {
        $enseignementId = (int) ($_POST['enseignement_id'] ?? 0);
        if (!peutCreer($pdo, $u, $enseignementId)) {
            http_response_code(403);
            exit('Action non autorisee.');
        }
        [$donnees, $erreurs] = champsPublication($_POST);
        if (!$erreurs) {
            $pdo->prepare('INSERT INTO publications (titre, description, lien, enseignement_id, auteur_id) VALUES (?, ?, ?, ?, ?)')
                ->execute([$donnees['titre'], $donnees['description'], $donnees['lien'], $enseignementId, $u['id']]);
            $_SESSION['message'] = 'Publication creee.';
            header('Location: /publications.php');
            exit;
        }
    }

    if ($action === 'modifier' || $action === 'supprimer') {
        // Un identifiant inconnu et une publication non autorisée donnent la même réponse
        $pub = chargerPublication($pdo, (int) ($_POST['id'] ?? 0));
        if ($pub === null || !peutGerer($pdo, $u, $pub)) {
            http_response_code(403);
            exit('Action non autorisee.');
        }
        if ($action === 'supprimer') {
            $pdo->prepare('DELETE FROM publications WHERE id = ?')->execute([$pub['id']]);
            $_SESSION['message'] = 'Publication supprimee.';
            header('Location: /publications.php');
            exit;
        }
        [$donnees, $erreurs] = champsPublication($_POST);
        if (!$erreurs) {
            // L'enseignement et l'auteur ne sont jamais modifiés ici
            $pdo->prepare('UPDATE publications SET titre = ?, description = ?, lien = ? WHERE id = ?')
                ->execute([$donnees['titre'], $donnees['description'], $donnees['lien'], $pub['id']]);
            $_SESSION['message'] = 'Publication modifiee.';
            header('Location: /publications.php');
            exit;
        }
        $edition = array_merge($pub, $donnees);
    }
}

// Formulaire de modification (GET), après vérification des droits
if ($edition === null && isset($_GET['modifier'])) {
    $pub = chargerPublication($pdo, (int) $_GET['modifier']);
    if ($pub === null || !peutGerer($pdo, $u, $pub)) {
        http_response_code(403);
        exit('Action non autorisee.');
    }
    $edition = $pub;
}

// Liste : seules les publications des enseignements auxquels l'utilisateur est affecté
$q = substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$params = [(int) $u['id']];
$sql = 'SELECT p.id, p.titre, p.description, p.lien, p.enseignement_id, p.auteur_id,
               e.code, e.intitule, auteur.nom_affiche AS auteur_nom
        FROM publications p
        JOIN affectations af ON af.enseignement_id = p.enseignement_id AND af.utilisateur_id = ?
        JOIN enseignements e ON e.id = p.enseignement_id
        JOIN utilisateurs auteur ON auteur.id = p.auteur_id';
if ($q !== '') {
    // Échappement des caractères spéciaux du LIKE ; la valeur reste un paramètre lié
    $motif = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' WHERE p.titre LIKE ? OR p.description LIKE ?';
    $params[] = $motif;
    $params[] = $motif;
}
$sql .= ' ORDER BY e.code, p.cree_le DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$publications = $stmt->fetchAll();

// Enseignements proposés à la création : uniquement ceux de l'enseignant
$enseignements = [];
if ($u['profil'] === 'enseignant') {
    $stmt = $pdo->prepare('SELECT e.id, e.code, e.intitule FROM enseignements e
                           JOIN affectations af ON af.enseignement_id = e.id
                           WHERE af.utilisateur_id = ? ORDER BY e.code');
    $stmt->execute([$u['id']]);
    $enseignements = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"><title>Publications - CampusDocs</title>
</head>
<style>
    body{background: #525252; font-family: Cambria, Cochin, Georgia, Times, 'Times New Roman', serif; color: rgb(red, green, blue);}
    input{color: rgb(106, 148, 202); border-radius: 10px; background: rgb(106, 148, 202);}
</style>
<body>
<p>
    Connecte : <?= echapper($u['nom_affiche']) ?> (<?= echapper($u['profil']) ?>)
    <form method="post" action="deconnexion.php" style="display:inline">
        <input type="hidden" name="csrf" value="<?= echapper(jetonCsrf()) ?>">
        <button type="submit">Se deconnecter</button>
    </form>
</p>
<h1>Publications</h1>

<?php if ($message !== null): ?>
    <p><?= echapper($message) ?></p>
<?php endif; ?>
<?php if ($erreurs): ?>
    <ul>
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= echapper($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="get" action="publications.php">
    <input type="search" name="q" maxlength="100" value="<?= echapper($q) ?>">
    <button type="submit">Rechercher</button>
</form>

<?php if ($edition !== null): ?>
    <h2>Modifier la publication</h2>
    <form method="post" action="publications.php">
        <input type="hidden" name="csrf" value="<?= echapper(jetonCsrf()) ?>">
        <input type="hidden" name="action" value="modifier">
        <input type="hidden" name="id" value="<?= (int) $edition['id'] ?>">
        <label>Titre <input type="text" name="titre" maxlength="200" required value="<?= echapper($edition['titre']) ?>"></label>
        <label>Description <textarea name="description" rows="4" required><?= echapper($edition['description']) ?></textarea></label>
        <label>Lien <input type="url" name="lien" maxlength="500" required value="<?= echapper($edition['lien']) ?>"></label>
        <button type="submit">Enregistrer</button>
        <a href="publications.php">Annuler</a>
    </form>
<?php endif; ?>

<?php if ($u['profil'] === 'enseignant' && $enseignements): ?>
    <h2>Nouvelle publication</h2>
    <form method="post" action="publications.php">
        <input type="hidden" name="csrf" value="<?= echapper(jetonCsrf()) ?>">
        <input type="hidden" name="action" value="creer">
        <label>Enseignement
            <select name="enseignement_id" required>
                <?php foreach ($enseignements as $e): ?>
                    <option value="<?= (int) $e['id'] ?>"><?= echapper($e['code'] . ' - ' . $e['intitule']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Titre <input type="text" name="titre" maxlength="200" required></label>
        <label>Description <textarea name="description" rows="4" required></textarea></label>
        <label>Lien <input type="url" name="lien" maxlength="500" required></label>
        <button type="submit">Publier</button>
    </form>
<?php endif; ?>

<h2>Publications accessibles</h2>
<?php if (!$publications): ?>
    <p>Aucune publication.</p>
<?php else: ?>
    <table border="1" cellpadding="4">
        <tr>
            <th>Enseignement</th><th>Titre</th><th>Description</th>
            <th>Lien</th><th>Auteur</th><th>Actions</th>
        </tr>
        <?php foreach ($publications as $p): ?>
            <tr>
                <td><?= echapper($p['code']) ?></td>
                <td><?= echapper($p['titre']) ?></td>
                <td><?= nl2br(echapper($p['description'])) ?></td>
                <td><a href="<?= echapper($p['lien']) ?>" rel="noopener noreferrer">Ouvrir</a></td>
                <td><?= echapper($p['auteur_nom']) ?></td>
                <td>
                    <?php if ($u['profil'] === 'enseignant' && (int) $p['auteur_id'] === (int) $u['id']): ?>
                        <a href="publications.php?modifier=<?= (int) $p['id'] ?>">Modifier</a>
                        <form method="post" action="publications.php" style="display:inline">
                            <input type="hidden" name="csrf" value="<?= echapper(jetonCsrf()) ?>">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</body>
</html>