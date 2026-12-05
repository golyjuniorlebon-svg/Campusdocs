<?php
require __DIR__ . '/../src/bd.php';
require __DIR__ . '/../src/securite.php';
require __DIR__ . '/../src/auth.php';

demarrerSession();
verifierCsrf();   // la déconnexion est aussi protégée contre le CSRF : formulaire en POST
deconnecter();
header('Location: /connexion.php');
exit;