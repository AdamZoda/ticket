<?php
// logout.php

require_once 'includes/functions.php'; // Pour accéder à session_start() si non déjà fait

// Détruire toutes les variables de session
$_SESSION = array();

// Si vous voulez détruire complètement la session, effacez aussi le cookie de session.
// Note : cela détruira la session, et pas seulement les données de session !
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalement, détruire la session
session_destroy();

// Message flash (si on veut en afficher un sur la page de login)
set_flash_message('info', 'Vous avez été déconnecté avec succès.');

// Rediriger vers la page de connexion
redirect('login.php');
?>