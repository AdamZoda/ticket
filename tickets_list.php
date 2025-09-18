<?php
// tickets_list.php

require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$role_name = $_SESSION['role_name'];

$tickets = [];
try {
    if (has_role('admin')) {
        // Les admins voient tous les tickets
        $stmt = $pdo->prepare("SELECT t.*, u.username as creator_username, a.username as assigned_admin_username FROM tickets t JOIN users u ON t.user_id = u.id LEFT JOIN users a ON t.assigned_to = a.id ORDER BY t.created_at DESC");
        $stmt->execute();
    } else {
        // Les utilisateurs voient leurs propres tickets
        $stmt = $pdo->prepare("SELECT t.*, u.username as creator_username, a.username as assigned_admin_username FROM tickets t JOIN users u ON t.user_id = u.id LEFT JOIN users a ON t.assigned_to = a.id WHERE t.user_id = :user_id ORDER BY t.created_at DESC");
        $stmt->execute(['user_id' => $user_id]);
    }
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération de la liste des tickets: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du chargement des tickets.');
}

// Traitement pour la suppression d'un ticket (seulement pour l'utilisateur qui l'a créé)
if (has_role('user') && isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $ticket_id_to_delete = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM tickets WHERE id = :ticket_id");
        $stmt->execute(['ticket_id' => $ticket_id_to_delete]);
        $ticket_owner = $stmt->fetchColumn();

        if ($ticket_owner == $user_id) {
            $stmt_delete = $pdo->prepare("DELETE FROM tickets WHERE id = :ticket_id AND user_id = :user_id");
            if ($stmt_delete->execute(['ticket_id' => $ticket_id_to_delete, 'user_id' => $user_id])) {
                set_flash_message('success', 'Ticket supprimé avec succès.');
            } else {
                set_flash_message('error', 'Erreur lors de la suppression du ticket.');
            }
        } else {
            set_flash_message('error', 'Vous n\'êtes pas autorisé à supprimer ce ticket.');
        }
    } catch (PDOException $e) {
        error_log("Erreur lors de la suppression du ticket: " . $e->getMessage());
        set_flash_message('error', 'Une erreur est survenue lors de la suppression.');
    }
    redirect('tickets_list.php');
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Tickets - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: linear-gradient(120deg, #0862caff 0%, #05529bff 100%);
            min-height: 100vh;
            position: relative;
            font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 80% 60%, #2962ff 0%, #ffecd2 80%);
            opacity: 0.18;
            z-index: 0;
        }
        .tickets-list-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 56px 40px;
            background: linear-gradient(135deg, #fff 0%, #e3f0ff 100%);
            border-radius: 24px;
            box-shadow: 0 16px 48px rgba(41,98,255,0.18);
            display: flex;
            flex-direction: column;
            gap: 40px;
            position: relative;
            z-index: 1;
            animation: fadeIn 0.7s;
        }
        .tickets-list-title {
            font-size: 2.7rem;
            font-weight: 900;
            color: #222;
            margin-bottom: 32px;
            text-align: left;
            letter-spacing: 1px;
            text-shadow: 0 2px 16px #e3f0ff;
        }
        .tickets-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(41,98,255,0.10);
            overflow: hidden;
        }
        .tickets-table th, .tickets-table td {
            padding: 18px 16px;
            border-bottom: 1px solid #dee2e6;
            text-align: left;
        }
        .tickets-table th {
            background: #f1f3f5;
            color: #2962ff;
            font-weight: 700;
        }
        .tickets-table tr:last-child td {
            border-bottom: none;
        }
        .tickets-table tr:hover {
            background: #e3f0ff;
        }
        @media (max-width: 900px) {
            .tickets-list-container {
                padding: 18px 4px;
            }
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        body {
    min-height: 100vh;
    margin: 0;
    font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
    background: linear-gradient(-45deg, #ff9a9e, #fad0c4, #a18cd1, #fbc2eb);
    background-size: 400% 400%;
    animation: gradientBG 15s ease infinite;
    position: relative;
}

/* Animation du background */
@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.tickets-list-container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 56px 40px;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 24px;
    box-shadow: 0 16px 48px rgba(0,0,0,0.15);
    display: flex;
    flex-direction: column;
    gap: 40px;
    position: relative;
    z-index: 1;
    animation: fadeIn 0.8s ease-out;
}

.tickets-list-title {
    font-size: 2.7rem;
    font-weight: 900;
    margin-bottom: 32px;
    letter-spacing: 1px;
    text-align: left;
    background: linear-gradient(90deg, #ff6f61, #2962ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 2px 16px rgba(0,0,0,0.1);
}

.tickets-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    overflow: hidden;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(41,98,255,0.15);
}

.tickets-table th, .tickets-table td {
    padding: 18px 16px;
    text-align: left;
}

.tickets-table th {
    background: linear-gradient(135deg, #2962ff, #ff6f61);
    color: #fff;
    font-weight: 700;
}

.tickets-table tr:nth-child(even) {
    background: #f4f6f8;
}

.tickets-table tr:hover {
    background: #e3f0ff;
}

.status {
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 8px;
    color: #fff;
    display: inline-block;
    text-transform: capitalize;
}

.status-open { background: #ff6f61; }
.status-in-progress { background: #f7b731; }
.status-resolved { background: #27ae60; }
.status-closed { background: #2f3640; }

.btn {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    transition: transform 0.2s, box-shadow 0.2s;
}

.btn-info { background: #3498db; color: #fff; }
.btn-info:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(52,152,219,0.4); }

.btn-warning { background: #f39c12; color: #fff; }
.btn-warning:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(243,156,18,0.4); }

.btn-danger { background: #e74c3c; color: #fff; }
.btn-danger:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(231,76,60,0.4); }

/* FadeIn animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(25px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Responsive */
@media (max-width: 900px) {
    .tickets-list-container {
        padding: 20px 16px;
    }
    .tickets-list-title {
        font-size: 2rem;
    }
    .tickets-table th, .tickets-table td {
        padding: 12px 8px;
    }
}
body {
    min-height: 100vh;
    margin: 0;
    font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
    background: linear-gradient(-45deg, #09ebd8ff, #010b3aff, #0716a1ff, #1dffc7ff);
    background-size: 400% 400%;
    animation: gradientBG 15s ease infinite;
    position: relative;
}

/* Animation du background */
@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.tickets-list-container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 56px 40px;
    background: rgba(255, 0, 0, 0.95);
    border-radius: 24px;
    box-shadow: 0 16px 48px rgba(0,0,0,0.15);
    display: flex;
    flex-direction: column;
    gap: 40px;
    position: relative;
    z-index: 1;
    animation: fadeIn 0.8s ease-out;
}

.tickets-list-title {
    font-size: 2.7rem;
    font-weight: 900;
    margin-bottom: 32px;
    letter-spacing: 1px;
    text-align: left;
    background: linear-gradient(90deg, #ff6f61, #2962ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 2px 16px rgba(0,0,0,0.1);
}

.tickets-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    overflow: hidden;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(41,98,255,0.15);
}

.tickets-table th, .tickets-table td {
    padding: 18px 16px;
    text-align: left;
}

.tickets-table th {
    background: linear-gradient(135deg, #2962ff, #ff6f61);
    color: #a71616ff;
    font-weight: 700;
}

.tickets-table tr:nth-child(even) {
    background: #f4f6f8;
}

.tickets-table tr:hover {
    background: #e3f0ff;
}

.status {
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 8px;
    color: #fff;
    display: inline-block;
    text-transform: capitalize;
}

.status-open { background: #ff6f61; }
.status-in-progress { background: #f7b731; }
.status-resolved { background: #27ae60; }
.status-closed { background: #2f3640; }

.btn {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    transition: transform 0.2s, box-shadow 0.2s;
}

.btn-info { background: #3498db; color: #fff; }
.btn-info:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(52,152,219,0.4); }

.btn-warning { background: #f39c12; color: #fff; }
.btn-warning:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(243,156,18,0.4); }

.btn-danger { background: #e74c3c; color: #fff; }
.btn-danger:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(231,76,60,0.4); }

/* FadeIn animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(25px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Responsive */
@media (max-width: 900px) {
    .tickets-list-container {
        padding: 20px 16px;
    }
    .tickets-list-title {
        font-size: 2rem;
    }
    .tickets-table th, .tickets-table td {
        padding: 12px 8px;
    }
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

/* Content */
.content {
  flex: 1;
  padding: 30px;
  background: #f5f7fb;
  overflow-y: auto;
}

/* Dashboard Container */
.user-dashboard-container {
  background: #fff;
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
        <?php include_once 'includes/header.php'; ?>
        <aside class="sidebar">
            <nav>
                <ul>
                    <li><a href="<?php echo has_role('admin') ? 'dashboard_admin.php' : 'dashboard_user.php'; ?>">Tableau de Bord</a></li>
                    <?php if (has_role('user')): ?>
                        <li><a href="tickets_create.php">Créer un Ticket</a></li>
                        <li><a href="tickets_list.php" class="active">Mes Tickets</a></li>
                        <li><a href="profile.php">Mon Profil</a></li>
                        <li><a href="settings.php">Paramètres</a></li>
                    <?php else: // Admin ?>
                        <li><a href="tickets_list.php" class="active">Gérer les Tickets</a></li>
                        <li><a href="profile.php">Mon Profil</a></li>
                        <li><a href="notifications.php">Notifications</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        <main class="content">
            <div class="tickets-list-container">
                <h2 class="tickets-list-title"><?php echo has_role('admin') ? 'Tous les Tickets' : 'Mes Tickets'; ?></h2>
                <?php echo get_flash_message(); ?>

                <?php if (empty($tickets)): ?>
                    <p>Aucun ticket trouvé. <?php if (has_role('user')) echo '<a href="tickets_create.php">Créez votre premier ticket !</a>'; ?></p>
                <?php else: ?>
                    <table class="tickets-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Sujet</th>
                                <?php if (has_role('admin')): ?>
                                    <th>Créateur</th>
                                <?php endif; ?>
                                <th>Statut</th>
                                <th>Assigné à</th>
                                <th>Date de création</th>
                                <th>Dernière Maj.</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ticket['id']); ?></td>
                                    <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                    <?php if (has_role('admin')): ?>
                                        <td><?php echo htmlspecialchars($ticket['creator_username']); ?></td>
                                    <?php endif; ?>
                                    <td><span class="status status-<?php echo htmlspecialchars($ticket['status']); ?>"><?php echo htmlspecialchars($ticket['status']); ?></span></td>
                                    <td><?php echo htmlspecialchars($ticket['assigned_admin_username'] ?: 'Non assigné'); ?></td>
                                    <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($ticket['created_at']))); ?></td>
                                    <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($ticket['updated_at']))); ?></td>
                                    <td>
                                        <a href="tickets_view.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-info">Voir</a>
                                        <?php if (has_role('user') && $ticket['user_id'] == $user_id): // Seul l'utilisateur peut fermer/supprimer ses tickets ?>
                                            <?php if ($ticket['status'] !== 'closed' && $ticket['status'] !== 'resolved'): ?>
                                                <a href="tickets_view.php?id=<?php echo $ticket['id']; ?>&action=close" class="btn btn-sm btn-warning" onclick="return confirm('Êtes-vous sûr de vouloir fermer ce ticket ?')">Fermer</a>
                                            <?php endif; ?>
                                            <a href="tickets_list.php?id=<?php echo $ticket['id']; ?>&action=delete" class="btn btn-sm btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce ticket ? Cette action est irréversible.')">Supprimer</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>