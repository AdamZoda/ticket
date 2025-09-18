<?php
// includes/functions.php

// Démarrer la session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Inclure la connexion à la base de données
require_once 'db.php';

/**
 * Fonction pour vérifier si l'utilisateur est connecté
 * @return bool Vrai si connecté, faux sinon
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Fonction pour vérifier le rôle de l'utilisateur
 * @param string $role_name Le nom du rôle à vérifier (ex: 'admin', 'user')
 * @return bool Vrai si l'utilisateur a le rôle spécifié, faux sinon
 */
function has_role($role_name) {
    return is_logged_in() && isset($_SESSION['role_name']) && $_SESSION['role_name'] === $role_name;
}

/**
 * Fonction pour rediriger l'utilisateur vers une autre page
 * @param string $location L'URL de destination
 */
function redirect($location) {
    header("Location: $location");
    exit();
}

/**
 * Fonction pour vérifier si l'utilisateur est un admin et rediriger si non
 */
function require_admin() {
    if (!has_role('admin')) {
        redirect('dashboard_user.php'); // Ou une page d'accès refusé
    }
}

/**
 * Fonction pour vérifier si l'utilisateur est un utilisateur et rediriger si non
 */
function require_user() {
    if (!has_role('user')) {
        redirect('dashboard_admin.php'); // Ou une page d'accès refusé
    }
}

/**
 * Fonction pour obtenir les notifications actives
 * @global PDO $pdo L'objet PDO pour la connexion à la base de données
 * @return array Tableau des notifications actives
 */
function get_active_notifications() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT message FROM notifications WHERE is_active = 1 ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Fonction pour afficher un message flash (succès, erreur, info)
 * @param string $type Type du message (success, error, info)
 * @param string $message Contenu du message
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

/**
 * Fonction pour récupérer et afficher le message flash
 * @return string Le HTML du message flash ou vide
 */
function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return "<div class='alert alert-{$message['type']}'>{$message['message']}</div>";
    }
    return '';
}

/**
 * Régénérer l'ID de session pour la sécurité
 */
function regenerate_session_id() {
    if (session_status() == PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Obtenir le nom d'utilisateur par ID
 * @param int $user_id ID de l'utilisateur
 * @return string Nom d'utilisateur ou 'Inconnu'
 */
function get_username_by_id($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = :user_id");
        $stmt->execute(['user_id' => $user_id]);
        $user = $stmt->fetch();
        return $user ? $user['username'] : 'Inconnu';
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération du nom d'utilisateur: " . $e->getMessage());
        return 'Inconnu';
    }
}

/**
 * Obtenir tous les administrateurs
 * @return array Tableau d'administrateurs
 */
function get_admins() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT u.id, u.username FROM users u JOIN roles r ON u.role_id = r.id WHERE r.name = 'admin'");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des admins: " . $e->getMessage());
        return [];
    }
}

?>