<?php
// Fonctions communes : session sécurisée, jeton CSRF, échappement des sorties

function demarrerSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function jetonCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifierCsrf(): void
{
    $attendu = $_SESSION['csrf'] ?? '';
    $recu    = $_POST['csrf'] ?? '';
    if ($attendu === '' || !is_string($recu) || !hash_equals($attendu, $recu)) {
        http_response_code(403);
        exit('Requête refusée.');
    }
}

function echapper(?string $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}