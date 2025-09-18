<?php
// tickets_view.php

require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$role_name = $_SESSION['role_name'];
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($ticket_id === 0) {
    set_flash_message('error', 'Ticket non spécifié.');
    redirect(has_role('admin') ? 'tickets_list.php' : 'dashboard_user.php');
}

$ticket = null;
$messages = [];
$admins = get_admins(); // Pour l'assignation par l'admin

// Récupérer le ticket et vérifier les permissions
try {
    $stmt = $pdo->prepare("SELECT t.*, u.username as creator_username, a.username as assigned_admin_username FROM tickets t JOIN users u ON t.user_id = u.id LEFT JOIN users a ON t.assigned_to = a.id WHERE t.id = :ticket_id");
    $stmt->execute(['ticket_id' => $ticket_id]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        set_flash_message('error', 'Ticket introuvable.');
        redirect(has_role('admin') ? 'tickets_list.php' : 'dashboard_user.php');
    }

    // Vérifier si l'utilisateur a le droit de voir ce ticket
    if (has_role('user') && $ticket['user_id'] != $user_id) {
        set_flash_message('error', 'Vous n\'êtes pas autorisé à voir ce ticket.');
        redirect('dashboard_user.php');
    }

    // Récupérer les messages du ticket
    $stmt_messages = $pdo->prepare("SELECT m.*, u.username as sender_username, r.name as sender_role FROM messages m JOIN users u ON m.user_id = u.id JOIN roles r ON u.role_id = r.id WHERE m.ticket_id = :ticket_id ORDER BY m.sent_at ASC");
    $stmt_messages->execute(['ticket_id' => $ticket_id]);
    $messages = $stmt_messages->fetchAll();

} catch (PDOException $e) {
    error_log("Erreur lors du chargement du ticket ou des messages: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du chargement du ticket.');
    redirect(has_role('admin') ? 'tickets_list.php' : 'dashboard_user.php');
}

// Traitement des actions (changement de statut, assignation, fermeture, suppression)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_message') {
        $message_content = trim($_POST['message']);
        if (!empty($message_content)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO messages (ticket_id, user_id, message) VALUES (:ticket_id, :user_id, :message)");
                $stmt->execute(['ticket_id' => $ticket_id, 'user_id' => $user_id, 'message' => $message_content]);

                // Si un utilisateur envoie un message à un ticket fermé/résolu, rouvrir en "in_progress"
                if (has_role('user') && ($ticket['status'] === 'resolved' || $ticket['status'] === 'closed')) {
                    $stmt_update_status = $pdo->prepare("UPDATE tickets SET status = 'in_progress', updated_at = NOW() WHERE id = :ticket_id");
                    $stmt_update_status->execute(['ticket_id' => $ticket_id]);
                } else if (has_role('admin') && ($ticket['status'] === 'open')) { // Si admin répond à un ticket ouvert
                    $stmt_update_status = $pdo->prepare("UPDATE tickets SET status = 'in_progress', updated_at = NOW() WHERE id = :ticket_id");
                    $stmt_update_status->execute(['ticket_id' => $ticket_id]);
                }
                set_flash_message('success', 'Message envoyé.');
            } catch (PDOException $e) {
                error_log("Erreur lors de l'ajout du message: " . $e->getMessage());
                set_flash_message('error', 'Erreur lors de l\'envoi du message.');
            }
        } else {
            set_flash_message('error', 'Le message ne peut pas être vide.');
        }
    } elseif (has_role('admin')) { // Actions spécifiques à l'admin
        if (isset($_POST['action']) && $_POST['action'] === 'update_ticket') {
            $new_status = $_POST['status'] ?? $ticket['status'];
            $assigned_to = $_POST['assigned_to'] ?? $ticket['assigned_to'];

            if (!in_array($new_status, ['open', 'in_progress', 'resolved', 'closed'])) {
                set_flash_message('error', 'Statut invalide.');
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE tickets SET status = :status, assigned_to = :assigned_to, updated_at = NOW() WHERE id = :ticket_id");
                    $stmt->execute([
                        'status' => $new_status,
                        'assigned_to' => ($assigned_to === 'none') ? null : $assigned_to,
                        'ticket_id' => $ticket_id
                    ]);
                    set_flash_message('success', 'Ticket mis à jour avec succès.');
                } catch (PDOException $e) {
                    error_log("Erreur lors de la mise à jour du ticket par l'admin: " . $e->getMessage());
                    set_flash_message('error', 'Erreur lors de la mise à jour du ticket.');
                }
            }
        }
    }
    // Recharger la page pour refléter les changements
    redirect('tickets_view.php?id=' . $ticket_id);
} elseif (isset($_GET['action'])) {
    if (has_role('user') && $ticket['user_id'] == $user_id) { // Actions de l'utilisateur sur son propre ticket
        if ($_GET['action'] === 'close') {
            try {
                $stmt = $pdo->prepare("UPDATE tickets SET status = 'closed', updated_at = NOW() WHERE id = :ticket_id AND user_id = :user_id");
                if ($stmt->execute(['ticket_id' => $ticket_id, 'user_id' => $user_id])) {
                    set_flash_message('success', 'Ticket fermé avec succès.');
                } else {
                    set_flash_message('error', 'Erreur lors de la fermeture du ticket.');
                }
            } catch (PDOException $e) {
                error_log("Erreur lors de la fermeture du ticket par l'utilisateur: " . $e->getMessage());
                set_flash_message('error', 'Une erreur est survenue lors de la fermeture.');
            }
        }
    }
    // Recharger la page pour refléter les changements
    redirect('tickets_view.php?id=' . $ticket_id);
}

// Recharger le ticket après les opérations POST/GET pour afficher les données à jour
try {
    $stmt = $pdo->prepare("SELECT t.*, u.username as creator_username, a.username as assigned_admin_username FROM tickets t JOIN users u ON t.user_id = u.id LEFT JOIN users a ON t.assigned_to = a.id WHERE t.id = :ticket_id");
    $stmt->execute(['ticket_id' => $ticket_id]);
    $ticket = $stmt->fetch();

    $stmt_messages = $pdo->prepare("SELECT m.*, u.username as sender_username, r.name as sender_role FROM messages m JOIN users u ON m.user_id = u.id JOIN roles r ON u.role_id = r.id WHERE m.ticket_id = :ticket_id ORDER BY m.sent_at ASC");
    $stmt_messages->execute(['ticket_id' => $ticket_id]);
    $messages = $stmt_messages->fetchAll();

} catch (PDOException $e) {
    error_log("Erreur lors du rechargement du ticket: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du rechargement des informations du ticket.');
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo htmlspecialchars($ticket['id']); ?> - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
       
:root {
    --primary: #2962ff;
    --secondary: #ff6f61;
    --info: #40739e;
    --success: #44bd32;
    --warning: #e1b12c;
    --danger: #e84118;
    --grey: #718093;
    --bg-light: #f8f9fa;
    --bg-gradient: linear-gradient(135deg, #ff0000ff 0%, #095ec0ff 100%);
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
}

body {
    min-height: 100vh;
    position: relative;
    background: var(--bg-gradient);
}

body::before {
    content: '';
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: radial-gradient(circle at 40% 70%, #2962ff 0%, #041dffff 80%);
    opacity: 0.12;
    z-index: 0;
}

.container {
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.sidebar {
    width: 220px;
    background: linear-gradient(180deg, #273c75 0%, #40739e 100%);
    padding: 20px 0;
    flex-shrink: 0;
    box-shadow: 2px 0 12px rgba(0,0,0,0.2);
}

.sidebar nav ul {
    list-style: none;
}

.sidebar nav ul li {
    margin: 10px 0;
}

.sidebar nav ul li a {
    display: block;
    padding: 10px 20px;
    color: #ffffffff;
    border-radius: 8px;
    transition: all 0.3s;
}

.sidebar nav ul li a.active,
.sidebar nav ul li a:hover {
    background: linear-gradient(120deg, var(--secondary), var(--primary));
    transform: translateX(5px);
}

/* Main content */
.content {
    flex: 1;
    padding: 40px;
    position: relative;
    z-index: 1;
}

/* Ticket container */
.ticket-view-container {
    max-width: 700px;
    margin: 40px auto;
    background: linear-gradient(135deg, #f71f1fff 0%, #0e8fffff 100%);
    border-radius: 20px;
    box-shadow: 0 12px 32px rgba(41,98,255,0.15);
    padding: 36px 28px;
    animation: fadeIn 0.6s ease-in-out;
}

.ticket-view-title {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--primary);
    margin-bottom: 16px;
    text-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.ticket-view-meta p {
    font-size: 0.95rem;
    margin-bottom: 10px;
    color: var(--info);
    font-weight: 500;
}

/* Status badges */
.status {
    padding: 5px 14px;
    border-radius: 12px;
    font-weight: 600;
    color: #830000ff;
    text-transform: capitalize;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.status-open { background: var(--warning); }
.status-closed { background: var(--grey); }
.status-resolved { background: var(--success); }
.status-in_progress { background: var(--primary); }

/* Messages */
.message-list {
    max-height: 400px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 20px;
}

.message-item {
    border-radius: 12px;
    padding: 14px 18px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: transform 0.2s, box-shadow 0.3s;
}

.message-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
}

.my-message {
    background: linear-gradient(120deg, #26dbdbff 0%, #81ecec 100%);
    align-self: flex-end;
}

.other-message {
    background: linear-gradient(120deg, #0020a1ff 0%, #001b86ff 100%);
    align-self: flex-start;
}

.message-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.8rem;
    color: #0e458dff;
    margin-bottom: 6px;
}

/* Buttons */
.btn {
    padding: 10px 22px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    display: inline-block;
    color: #500000ff;
    transition: all 0.3s;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--secondary), var(--primary));
    transform: translateY(-2px);
}

.btn-warning {
    background: var(--warning);
}

.btn-warning:hover {
    background: #fbc531;
    transform: translateY(-2px);
}

/* Forms */
form .form-group {
    margin-bottom: 18px;
}

input, select, textarea {
    width: 100%;
    padding: 12px 14px;
    border-radius: 8px;
    border: 1px solid #dcdde1;
    font-size: 0.95rem;
    transition: all 0.3s;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 8px rgba(41,98,255,0.2);
}

/* Responsive */
@media (max-width: 768px) {
    .container {
        flex-direction: column;
    }
    .sidebar {
        width: 100%;
    }
    .content {
        padding: 20px;
    }
    .admin-ticket-actions .form-inline {
        flex-direction: column;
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
            <div class="ticket-view-container">
                <h2 class="ticket-view-title">Ticket #<?php echo htmlspecialchars($ticket['id']); ?>: <?php echo htmlspecialchars($ticket['subject']); ?></h2>
                <?php echo get_flash_message(); ?>

                <div class="ticket-details">
                    <p><strong>Créateur:</strong> <?php echo htmlspecialchars($ticket['creator_username']); ?></p>
                    <p><strong>Statut:</strong> <span class="status status-<?php echo htmlspecialchars($ticket['status']); ?>"><?php echo htmlspecialchars($ticket['status']); ?></span></p>
                    <p><strong>Assigné à:</strong> <?php echo htmlspecialchars($ticket['assigned_admin_username'] ?: 'Non assigné'); ?></p>
                    <p><strong>Date de création:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($ticket['created_at']))); ?></p>
                    <p><strong>Dernière mise à jour:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($ticket['updated_at']))); ?></p>
                </div>

                <?php if (has_role('admin')): ?>
                    <section class="admin-ticket-actions">
                        <h3>Actions Administrateur</h3>
                        <form action="tickets_view.php?id=<?php echo $ticket_id; ?>" method="post" class="form-inline">
                            <input type="hidden" name="action" value="update_ticket">
                            <div class="form-group">
                                <label for="status">Statut:</label>
                                <select id="status" name="status">
                                    <option value="open" <?php echo ($ticket['status'] === 'open') ? 'selected' : ''; ?>>Ouvert</option>
                                    <option value="in_progress" <?php echo ($ticket['status'] === 'in_progress') ? 'selected' : ''; ?>>En cours</option>
                                    <option value="resolved" <?php echo ($ticket['status'] === 'resolved') ? 'selected' : ''; ?>>Résolu</option>
                                    <option value="closed" <?php echo ($ticket['status'] === 'closed') ? 'selected' : ''; ?>>Fermé</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="assigned_to">Assigner à:</label>
                                <select id="assigned_to" name="assigned_to">
                                    <option value="none" <?php echo (is_null($ticket['assigned_to'])) ? 'selected' : ''; ?>>Non assigné</option>
                                    <?php foreach ($admins as $admin): ?>
                                        <option value="<?php echo htmlspecialchars($admin['id']); ?>" <?php echo ($ticket['assigned_to'] == $admin['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($admin['username']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Mettre à jour le Ticket</button>
                        </form>
                    </section>
                <?php else: // User actions ?>
                    <?php if ($ticket['status'] !== 'closed' && $ticket['status'] !== 'resolved'): ?>
                        <div class="user-ticket-actions">
                            <a href="tickets_view.php?id=<?php echo $ticket['id']; ?>&action=close" class="btn btn-warning" onclick="return confirm('Êtes-vous sûr de vouloir fermer ce ticket ?')">Fermer mon Ticket</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <section class="ticket-messages">
                    <h3>Conversation</h3>
                    <div class="message-list">
                        <?php if (empty($messages)): ?>
                            <p>Aucun message pour ce ticket.</p>
                        <?php else: ?>
                            <?php foreach ($messages as $message): ?>
                                <div class="message-item <?php echo ($message['user_id'] == $user_id) ? 'my-message' : 'other-message'; ?>">
                                    <div class="message-meta">
                                        <strong><?php echo htmlspecialchars($message['sender_username']); ?> (<?php echo htmlspecialchars($message['sender_role']); ?>)</strong>
                                        <span class="message-time"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($message['sent_at']))); ?></span>
                                    </div>
                                    <div class="message-content">
                                        <p><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="message-form">
                        <h3>Ajouter un Message</h3>
                        <form action="tickets_view.php?id=<?php echo $ticket_id; ?>" method="post">
                            <input type="hidden" name="action" value="add_message">
                            <div class="form-group">
                                <textarea id="message" name="message" rows="5" required placeholder="Votre message..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Envoyer le Message</button>
                        </form>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>