<?php
// notifications.php

require_once 'includes/functions.php';

// Seuls les admins peuvent gérer les notifications
if (!is_logged_in() || !has_role('admin')) {
    redirect('login.php');
}

$admin_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Traitement de l'envoi/mise à jour de notification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['notification_message'])) {
        $message = trim($_POST['notification_message']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($message)) {
            $error_message = 'Le message de notification ne peut pas être vide.';
        } else {
            try {
                // Désactiver toutes les anciennes notifications de cet admin
                $stmt_deactivate = $pdo->prepare("UPDATE notifications SET is_active = 0 WHERE admin_id = :admin_id");
                $stmt_deactivate->execute(['admin_id' => $admin_id]);

                // Insérer la nouvelle notification ou mettre à jour si elle existe déjà et est désactivée
                $stmt = $pdo->prepare("INSERT INTO notifications (message, is_active, admin_id) VALUES (:message, :is_active, :admin_id)");
                if ($stmt->execute(['message' => $message, 'is_active' => $is_active, 'admin_id' => $admin_id])) {
                    set_flash_message('success', 'Notification globale mise à jour avec succès.');
                    redirect('notifications.php');
                } else {
                    $error_message = 'Erreur lors de la mise à jour de la notification.';
                }
            } catch (PDOException $e) {
                error_log("Erreur lors de la gestion de la notification: " . $e->getMessage());
                $error_message = 'Une erreur est survenue lors de la gestion de la notification.';
            }
        }
    }
}

// Récupérer la dernière notification active pour l'affichage dans le formulaire
$current_notification_message = '';
$is_notification_active = 0;
try {
    $stmt = $pdo->prepare("SELECT message, is_active FROM notifications WHERE admin_id = :admin_id ORDER BY created_at DESC LIMIT 1");
    $stmt->execute(['admin_id' => $admin_id]);
    $last_notification = $stmt->fetch();
    if ($last_notification) {
        $current_notification_message = $last_notification['message'];
        $is_notification_active = $last_notification['is_active'];
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération de la dernière notification: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du chargement de la dernière notification.');
}

// Récupérer l'historique des notifications
$notification_history = [];
try {
    $stmt = $pdo->prepare("SELECT message, is_active, created_at FROM notifications WHERE admin_id = :admin_id ORDER BY created_at DESC LIMIT 10");
    $stmt->execute(['admin_id' => $admin_id]);
    $notification_history = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération de l'historique des notifications: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du chargement de l\'historique des notifications.');
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Notifications - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>/* Reset & Base */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
  background: #0053f8ff;
  color: #333;
  display: flex;
  min-height: 100vh;
  overflow-x: hidden;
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
  color: #fff;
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

/* Main Content */
.content {
  flex: 1;
  padding: 30px;
  background: #5eb9eeff;
  overflow-y: auto;
}

/* Containers (Dashboard & Notifications) */
.user-dashboard-container,
.notifications-container {
  background: #01ffffff;
  padding: 40px;
  border-radius: 16px;
  box-shadow: 0 6px 24px rgba(0,0,0,0.08);
  animation: fadeIn 0.6s ease-in-out;
}

/* Titles */
.user-dashboard-title,
.notifications-title {
  font-size: 2rem;
  font-weight: 700;
  color: #222;
  margin-bottom: 25px;
  border-bottom: 2px solid #19dde4ff;
  padding-bottom: 10px;
}

/* Notifications */
.global-notifications,
.notification-form-section,
.notification-history {
  margin-bottom: 25px;
}

.alert {
  padding: 12px 16px;
  border-radius: 10px;
  margin-bottom: 12px;
  font-size: 0.95rem;
}

.alert-info {
  background: #e3f2fd;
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
  background: #b83434ff;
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

/* Status Labels */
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
.status-active { color: #27ae60; background: #eafaf1; }
.status-inactive { color: #c0392b; background: #fdecea; }

/* Buttons */
.btn,
.btn-primary,
.btn-info,
.btn-secondary {
  display: inline-block;
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 0.9rem;
  text-decoration: none;
  transition: background 0.3s, transform 0.2s;
  cursor: pointer;
  border: none;
}

.btn-info,
.btn-primary { background: #2962ff; color: #fff; }
.btn-info:hover,
.btn-primary:hover { background: #1a3eb1; }

.btn-secondary {
  background: #f1f1f1; color: #333;
}
.btn-secondary:hover { background: #ddd; }

/* Tables */
table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
  background: #fff;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 4px 18px rgba(0,0,0,0.1);
}

table th, table td {
  padding: 14px 16px;
  border-bottom: 1px solid #b60909ff;
  text-align: left;
  font-size: 1rem;
}

table th { background: linear-gradient(90deg, #2962ff, #5c8dff); color: #fff; font-weight: 700; }
table tr:hover { background: #145383ff; transition: 0.3s; }

/* Textarea */
textarea {
  width: 100%;
  border-radius: 12px;
  border: 2px solid #ddd;
  padding: 12px;
  font-size: 1rem;
  transition: 0.3s;
}
textarea:focus { border-color: #2962ff; outline: none; box-shadow: 0 0 12px rgba(41,98,255,0.3); }

/* Responsive */
@media (max-width: 900px) {
  .container { flex-direction: column; }
  .sidebar { width: 100%; display: flex; justify-content: center; position: relative; min-height: auto; }
  .sidebar nav ul { display: flex; gap: 8px; }
  .user-tickets-list { grid-template-columns: 1fr; }
  .content { padding: 20px; }
}

/* Animations */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(15px); }
  to { opacity: 1; transform: translateY(0); }
}


    </style>
</head>
<body>
    <div class="container">
        <?php include_once 'includes/header.php'; ?>
        <aside class="sidebar">
            <nav>
                <ul>
                    <li><a href="dashboard_admin.php">Tableau de Bord</a></li>
                    <li><a href="tickets_list.php">Gérer les Tickets</a></li>
                    <li><a href="profile.php">Mon Profil</a></li>
                    <li><a href="notifications.php" class="active">Notifications</a></li>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        <main class="content">
            <div class="notifications-container">
                <h2 class="notifications-title">Gestion des Notifications Globales</h2>
                <?php echo get_flash_message(); ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <section class="notification-form-section">
                    <h3>Créer / Mettre à jour une notification</h3>
                    <form action="notifications.php" method="post">
                        <div class="form-group">
                            <label for="notification_message">Message de la notification:</label>
                            <textarea id="notification_message" name="notification_message" rows="5" required><?php echo htmlspecialchars($current_notification_message); ?></textarea>
                        </div>
                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo ($is_notification_active) ? 'checked' : ''; ?>>
                            <label for="is_active">Rendre la notification active (affichée à tous les utilisateurs)</label>
                        </div>
                        <button type="submit" class="btn btn-primary">Enregistrer la Notification</button>
                    </form>
                </section>

                <section class="notification-history mt-40">
                    <h3>Historique des 10 dernières notifications</h3>
                    <?php if (empty($notification_history)): ?>
                        <p>Aucune notification n'a été envoyée par vous pour le moment.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Message</th>
                                    <th>Statut</th>
                                    <th>Date d'envoi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notification_history as $notification): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($notification['message']); ?></td>
                                        <td><span class="status status-<?php echo $notification['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $notification['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                                        <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($notification['created_at']))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>