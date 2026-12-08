<?php

function e($texte) {
    return htmlspecialchars($texte, ENT_QUOTES, "UTF-8");
}

function generer_jeton_csrf() {
     if (!isset($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf"];
}

function verifier_jeton_csrf($jeton) {
    return isset($_SESSION["csrf"])
        && is_string($jeton)
        && hash_equals($_SESSION["csrf"], $jeton);
}

function journaliser($evenement, $details = "")
{
    $date = date("Y-m-d H:i:s");

    $ip = $_SERVER["REMOTE_ADDR"] ?? "inconnue";

    $utilisateur_id = $_SESSION["utilisateur_id"] ?? "anonyme";

    // Nettoyer les informations
    $evenement = str_replace(
        ["\r", "\n", "|"],
        " ",
        (string) $evenement
    );

    $details = str_replace(
        ["\r", "\n", "|"],
        " ",
        (string) $details
    );

    $details = mb_substr($details, 0, 200);

    $ligne = $date
        . " | " . $ip
        . " | " . $utilisateur_id
        . " | " . $evenement
        . " | " . $details
        . PHP_EOL;

    $fichier = __DIR__ . "/../logs/campusdocs.log";

    // Écriture sécurisée dans le journal
    @file_put_contents(
        $fichier,
        $ligne,
        FILE_APPEND | LOCK_EX
    );
}