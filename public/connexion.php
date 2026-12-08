<?php
require_once __DIR__ . "/../src/session.php";
require_once __DIR__ . "/../src/bd.php";
require_once __DIR__ . "/../src/securite.php";
$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

   if (!verifier_jeton_csrf($_POST["csrf"] ?? "")) {
        http_response_code(403);
        exit("Jeton CSRF invalide.");
    }
    $email = trim($_POST["email"] ?? "");
    $mot_de_passe_tape = ($_POST["mot_de_passe"] ?? "");
    $email = mb_substr($email, 0, 100, "UTF-8");

    $requete = $pdo->prepare("
        SELECT COUNT(*)
        FROM tentatives_connexion
        WHERE email = ?
        AND date_tentative > (NOW() - INTERVAL 10 MINUTE)
    ");
    $requete->execute([$email]);
    $nombre_echecs = (int) $requete->fetchColumn();

    if ($nombre_echecs >= 5) {

        $erreur = "Trop de tentatives. Réessayez dans quelques minutes.";

    } 
    else {
      $requete = $pdo->prepare("
            SELECT id, email, mot_de_passe_hash, profil, actif
            FROM utilisateurs
            WHERE email = ?
        ");
      $requete->execute([$email]);
      $compte = $requete->fetch(PDO::FETCH_ASSOC);

        if (
            $compte
            && (int) $compte["actif"] === 1
            && password_verify(
                $mot_de_passe_tape,
                $compte["mot_de_passe_hash"]
            )
        ) {

            $requete = $pdo->prepare("
                DELETE FROM tentatives_connexion
                WHERE email = ?
            ");

            $requete->execute([$email]);

            session_regenerate_id(true);

            $_SESSION["utilisateur_id"] = $compte["id"];
            $_SESSION["profil"] = $compte["profil"];
            $_SESSION["email"] = $compte["email"];

            unset($_SESSION["csrf"]);

            if ($compte["profil"] === "administrateur") {
                header("Location: /admin/utilisateurs.php");
            } else {
                header("Location: /publications.php");
            }
            exit;

        } else {


            $adresse_ip = $_SERVER["REMOTE_ADDR"] ?? "inconnue";

            $requete = $pdo->prepare("
                INSERT INTO tentatives_connexion (
                    email,
                    adresse_ip
                )
                VALUES (?, ?)
            ");

            $requete->execute([
                $email,
                $adresse_ip
            ]);

            $erreur = "Identifiants incorrects.";
        }
    }
}
?>
<?php require_once __DIR__ . "/../views/entete.php";?>
<h1>Connexion</h1>
<?php if ($erreur !== "") { ?>
  <p><?php echo htmlspecialchars($erreur); ?></p>
<?php } ?>
<form method="post">
  <input
        type="hidden"
        name="csrf"
        value="<?php echo e(generer_jeton_csrf()); ?>"
    >
  <label>Email <input type="email" name="email"></label><br>
  <label>Mot de passe <input type="password" name="mot_de_passe"></label><br>
  <button type="submit">Se connecter</button>
</form>

<?php require_once __DIR__ . "/../views/pied.php"; ?>