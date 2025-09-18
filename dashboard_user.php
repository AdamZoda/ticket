<?php
// dashboard_user.php

require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté et est un user
if (!is_logged_in() || !has_role('user')) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Récupérer les tickets de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT t.*, u_admin.username as assigned_admin_username FROM tickets t LEFT JOIN users u_admin ON t.assigned_to = u_admin.id WHERE t.user_id = :user_id ORDER BY t.created_at DESC");
    $stmt->execute(['user_id' => $user_id]);
    $user_tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des tickets utilisateur: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du chargement de vos tickets.');
    $user_tickets = [];
}

$active_notifications = get_active_notifications();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Utilisateur - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>/* Reset & Base */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
  background: #0055ffff;
  color: #333;
  display: flex;
  min-height: 100vh;
}

/* Container Layout */
.container {
  display: flex;
  width: 100%;
}

/* Sidebar */
.sidebar {
  width: 250px;
  background: linear-gradient(180deg, #2962ff, #1a3eb1);
  color: #02ccffff;
  min-height: 100vh;
  box-shadow: 2px 0 12px rgba(0,0,0,0.1);
  position: sticky;
  top: 0;
}

.sidebar nav ul {
  list-style: none;
  padding: 20px 0;
}

.sidebar nav ul li {
  margin: 10px 0;
}

.sidebar nav ul li a {
  display: block;
  padding: 14px 22px;
  color: #fff;
  font-weight: 500;
  text-decoration: none;
  border-left: 4px solid transparent;
  transition: all 0.3s ease;
}

.sidebar nav ul li a:hover,
.sidebar nav ul li a.active {
  background: rgba(255, 255, 255, 0.15);
  border-left: 4px solid #ff6f61;
}

/* Content */
.content {
  flex: 1;
  padding: 30px;
  background: #07a4ffff;
  overflow-y: auto;
}

/* Dashboard Container */
.user-dashboard-container {
  background: #0d4c75ff;
  padding: 40px;
  border-radius: 16px;
  box-shadow: 0 6px 24px rgba(0,0,0,0.08);
  animation: fadeIn 0.6s ease-in-out;
}

.user-dashboard-title {
  font-size: 2rem;
  font-weight: 700;
  color: #222;
  margin-bottom: 25px;
  border-bottom: 2px solid #eee;
  padding-bottom: 10px;
}

/* Notifications */
.global-notifications {
  margin-bottom: 25px;
}

.alert {
  padding: 12px 16px;
  border-radius: 10px;
  margin-bottom: 12px;
  font-size: 0.95rem;
}

.alert-info {
  background: #accce2ff;
  border-left: 4px solid #2962ff;
  color: #2962ff;
}

/* Tickets */
.user-tickets-list {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.user-ticket-card {
  background: #fff;
  border-radius: 14px;
  box-shadow: 0 4px 14px rgba(0,0,0,0.08);
  padding: 20px;
  border-left: 6px solid #2962ff;
  transition: transform 0.2s, box-shadow 0.3s;
}

.user-ticket-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 6px 20px rgba(0,0,0,0.12);
  border-left-color: #ff6f61;
}

.user-ticket-title {
  font-weight: 600;
  font-size: 1.1rem;
  color: #222;
  margin-bottom: 6px;
}

.user-ticket-meta {
  font-size: 0.9rem;
  color: #666;
  margin-bottom: 12px;
}

.status {
  display: inline-block;
  padding: 4px 10px;
  font-size: 0.8rem;
  font-weight: 600;
  border-radius: 6px;
  text-transform: capitalize;
}

.status-open { background: #fff3cd; color: #856404; }
.status-in_progress { background: #cce5ff; color: #004085; }
.status-resolved { background: #d4edda; color: #155724; }
.status-closed { background: #f8d7da; color: #721c24; }

/* Buttons */
.btn {
  display: inline-block;
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 0.9rem;
  text-decoration: none;
  transition: background 0.3s;
}

.btn-info {
  background: #2962ff;
  color: #fff;
}

.btn-info:hover {
  background: #1a3eb1;
}

.btn-secondary {
  background: #f1f1f1;
  color: #333;
}

.btn-secondary:hover {
  background: #ddd;
}

/* Responsive */
@media (max-width: 900px) {
  .container {
    flex-direction: column;
  }
  .sidebar {
    width: 100%;
    display: flex;
    justify-content: center;
    position: relative;
    min-height: auto;
  }
  .sidebar nav ul {
    display: flex;
    gap: 8px;
  }
  .content {
    padding: 20px;
  }
  .user-tickets-list {
    grid-template-columns: 1fr;
  }
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(15px); }
  to { opacity: 1; transform: translateY(0); }
}

    </style>
</head>
<body>
    <div class="container">
        <?php include_once 'includes/header.php'; // Inclure le header pour la navigation ?>
        <aside class="sidebar">
            <nav>
                <ul>
                    <li><a href="dashboard_user.php" class="active">Tableau de Bord</a></li>
                    <li><a href="tickets_create.php">Créer un Ticket</a></li>
                    <li><a href="tickets_list.php">Mes Tickets</a></li>
                    <li><a href="profile.php">Mon Profil</a></li>
                    <li><a href="settings.php">Paramètres</a></li>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        <main class="content">
            <div class="user-dashboard-container">
                <h2 class="user-dashboard-title">Tableau de Bord Utilisateur</h2>
                <?php echo get_flash_message(); ?>

                <?php if (!empty($active_notifications)): ?>
                    <section class="global-notifications">
                        <h3>Notifications Globales</h3>
                        <?php foreach ($active_notifications as $notification): ?>
                            <div class="alert alert-info"><?php echo htmlspecialchars($notification['message']); ?></div>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>

                <section class="user-tickets-overview">
                    <h3>Mes Tickets Récents</h3>
                    <?php if (empty($user_tickets)): ?>
                        <p>Vous n'avez pas encore créé de tickets. <a href="tickets_create.php">Créez votre premier ticket !</a></p>
                    <?php else: ?>
                        <div class="user-tickets-list">
                            <?php foreach ($user_tickets as $ticket): ?>
                                <div class="user-ticket-card">
                                    <div>
                                        <span class="status status-<?php echo htmlspecialchars($ticket['status']); ?>"><?php echo htmlspecialchars($ticket['status']); ?></span>
                                    </div>
                                    <div class="user-ticket-title">
                                        <?php echo htmlspecialchars($ticket['subject']); ?>
                                    </div>
                                    <div class="user-ticket-meta">
                                        Assigné à : <?php echo htmlspecialchars($ticket['assigned_admin_username'] ?: 'Non assigné'); ?> | 
                                        Date de création : <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($ticket['created_at']))); ?>
                                    </div>
                                    <div>
                                        <a href="tickets_view.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-info">Voir</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <p><a href="tickets_list.php" class="btn btn-secondary">Voir tous mes tickets</a></p>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>