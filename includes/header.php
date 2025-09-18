<?php
// includes/header.php

// Assurez-vous que is_logged_in() et has_role() sont disponibles (via functions.php)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// require_once 'functions.php'; // Si ce fichier n'est pas déjà inclus par la page appelante
?>
<header class="header">
    <style>
        /* Header général */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 30px;
    background-color: #1f3c88;
    color: #fff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.header .logo h1 {
    margin: 0;
    font-size: 22px;
}

.header .logo h1 a {
    color: #fff;
    text-decoration: none;
}

.header .logo h1 a:hover {
    color: #ffdd57;
}

/* Navigation supérieure */
.top-nav ul {
    list-style: none;
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0;
    padding: 0;
}

.top-nav ul li {
    font-size: 14px;
}

.top-nav ul li a {
    color: #fff;
    text-decoration: none;
    padding: 6px 12px;
    border-radius: 6px;
    transition: background-color 0.2s ease;
}

.top-nav ul li a:hover {
    background-color: rgba(255, 255, 255, 0.2);
}

.top-nav ul li .btn-logout {
    background-color: #ff4d4f;
    color: #fff;
    font-weight: 600;
}

.top-nav ul li .btn-logout:hover {
    background-color: #d9363e;
}

/* Pour le message "Bonjour, Username !" */
.top-nav ul li:first-child {
    font-weight: 500;
    color: #ffdd57;
}

/* Responsive */
@media (max-width: 768px) {
    .header {
        flex-direction: column;
        align-items: flex-start;
        padding: 15px 20px;
    }

    .top-nav ul {
        flex-direction: column;
        width: 100%;
        gap: 10px;
        margin-top: 10px;
    }

    .top-nav ul li a {
        width: 100%;
        text-align: center;
        display: block;
    }
}

    </style>
    <div class="logo">
        <h1><a href="<?php echo has_role('admin') ? 'dashboard_admin.php' : 'dashboard_user.php'; ?>">TicketApp</a></h1>
    </div>
    <nav class="top-nav">
        <ul>
            <?php if (is_logged_in()): ?>
                <li>Bonjour, <?php echo htmlspecialchars($_SESSION['username']); ?> !</li>
                <?php if (has_role('admin')): ?>
                    <li><a href="dashboard_admin.php">Admin Dashboard</a></li>
                    <li><a href="tickets_list.php">Gérer Tickets</a></li>
                    <li><a href="notifications.php">Notifications</a></li>
                <?php else: ?>
                    <li><a href="dashboard_user.php">User Dashboard</a></li>
                    <li><a href="tickets_create.php">Créer Ticket</a></li>
                    <li><a href="tickets_list.php">Mes Tickets</a></li>
                <?php endif; ?>
                <li><a href="profile.php">Profil</a></li>
                <?php if (has_role('user')): ?>
                    <li><a href="settings.php">Paramètres</a></li>
                <?php endif; ?>
                <li><a href="logout.php" class="btn-logout">Déconnexion</a></li>
            <?php else: ?>
                <li><a href="login.php">Connexion</a></li>
                <li><a href="register.php">Inscription</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
<?php
// Détection du nom de la page courante
$page = basename($_SERVER['PHP_SELF'], '.php');
$css_map = [
    'dashboard_admin' => 'dashboard_admin.css',
    'dashboard_user' => 'dashboard_user.css',
    'tickets_list' => 'tickets_list.css',
    'tickets_create' => 'tickets_create.css',
    'tickets_view' => 'tickets_view.css',
    'profile' => 'profile.css',
    'settings' => 'settings.css',
    'notifications' => 'notifications.css',
];
?>
<!-- CSS global -->
<link rel="stylesheet" href="assets/css/style.css">
<?php if (isset($css_map[$page])): ?>
<link rel="stylesheet" href="assets/css/<?php echo $css_map[$page]; ?>">
<?php endif; ?>