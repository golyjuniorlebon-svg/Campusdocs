<?php

if (session_status() === PHP_SESSION_ACTIVE) {
    return;
}

// Refuser les identifiants de session non générés par le serveur
ini_set("session.use_strict_mode", "1");

// Empêcher PHP de transmettre l'identifiant dans les URL
ini_set("session.use_only_cookies", "1");

// Configuration du cookie de session
session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "domain" => "",
    "secure" => !empty($_SERVER["HTTPS"])
        && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax"
]);

// Démarrer la session
session_start();
