<?php

require_once __DIR__ . "/../../src/session.php";
require_once __DIR__ . "/../../src/bd.php";
require_once __DIR__ . "/../../src/droits.php";
require_once __DIR__ . "/../../src/securite.php";

// Vérifier la connexion
$utilisateur = exiger_connexion($pdo);

// Vérifier le profil administrateur
exiger_profil($utilisateur, "administrateur");

// Récupérer tous les comptes
$requete = $pdo->query("
    SELECT id, email, profil, actif
    FROM utilisateurs
    ORDER BY email
");

$utilisateurs = $requete->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once __DIR__ . "/../../views/entete.php"; ?>

<h1>Gestion des utilisateurs</h1>

<a href="utilisateur_nouveau.php">Créer un compte</a>

<table border="1" cellpadding="10">
    <thead>
        <tr>
            <th>ID</th>
            <th>Email</th>
            <th>Profil</th>
            <th>État du compte</th>
            <th>Action</th>
            <th>Changer le profil</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($utilisateurs as $compte): ?>
            <tr>
                <td>
                    <?php echo e($compte["id"]); ?>
                </td>

                <td>
                    <?php echo e($compte["email"]); ?>
                </td>

                <td>
                    <?php echo e($compte["profil"]); ?>
                </td>

                <td>
                    <?php
                    echo $compte["actif"] == 1
                        ? "Actif"
                        : "Désactivé";
                    ?>
                </td>
                <td>
                    <?php if (
                        (int) $compte["id"] !== (int) $utilisateur["id"]
                    ): ?>

                        <form method="POST"
                              action="utilisateur_state.php">

                            <input
                                type="hidden"
                                name="id"
                                value="<?php echo e($compte["id"]); ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?php echo e(generer_jeton_csrf()); ?>"
                            >

                            <?php if ($compte["actif"] == 1): ?>
                                <button type="submit">
                                    Désactiver
                                </button>
                            <?php else: ?>
                                <button type="submit">
                                    Réactiver
                                </button>
                            <?php endif; ?>

                        </form>

                    <?php else: ?>
                        <span>Votre compte</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (
                        (int) $compte["id"] !== (int) $utilisateur["id"]
                    ): ?>
                        <form method="POST" action="utilisateur_profil.php">
                            <input type="hidden" name="id"
                                value="<?php echo e($compte["id"]); ?>">

                            <input type="hidden" name="csrf"
                                value="<?php echo e(generer_jeton_csrf()); ?>">

                            <select name="profil" required>
                                <option value="etudiant"
                                    <?php echo $compte["profil"] === "etudiant"
                                        ? "selected" : ""; ?>>
                                    Étudiant
                                </option>

                                <option value="enseignant"
                                    <?php echo $compte["profil"] === "enseignant"
                                        ? "selected" : ""; ?>>
                                    Enseignant
                                </option>

                                <option value="administrateur"
                                    <?php echo $compte["profil"] === "administrateur"
                                        ? "selected" : ""; ?>>
                                    Administrateur
                                </option>
                            </select>

                            <button type="submit">Changer</button>
                        </form>
                    <?php else: ?>
                        Profil non modifiable
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . "/../../views/pied.php"; ?>
