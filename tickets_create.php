<?php
// tickets_create.php

require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté et est un user
if (!is_logged_in() || !has_role('user')) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);

    if (empty($subject) || empty($description)) {
        $error_message = 'Veuillez remplir le sujet et la description du ticket.';
    } else {
        try {
            $pdo->beginTransaction();

            // Insérer le ticket
            $stmt = $pdo->prepare("INSERT INTO tickets (user_id, subject, description) VALUES (:user_id, :subject, :description)");
            $stmt->execute([
                'user_id' => $user_id,
                'subject' => $subject,
                'description' => $description
            ]);
            $new_ticket_id = $pdo->lastInsertId();

            // Ajouter le premier message (description du ticket)
            $stmt_msg = $pdo->prepare("INSERT INTO messages (ticket_id, user_id, message) VALUES (:ticket_id, :user_id, :message)");
            $stmt_msg->execute([
                'ticket_id' => $new_ticket_id,
                'user_id' => $user_id,
                'message' => $description
            ]);

            $pdo->commit();
            set_flash_message('success', 'Votre ticket a été créé avec succès !');
            redirect('tickets_view.php?id=' . $new_ticket_id);
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Erreur lors de la création du ticket: " . $e->getMessage());
            $error_message = 'Une erreur est survenue lors de la création de votre ticket. Veuillez réessayer.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un Ticket - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/ticket_create.css">
    <style>
        /* Reset & Base */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
  background: #f5f7fb;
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
  width: 280px;
  background: linear-gradient(180deg, #2962ff, #1a3eb1);
  color: #fff;
  min-height: 100vh;
  box-shadow: 2px 0 16px rgba(0,0,0,0.2);
  position: sticky;
  top: 0;
  transition: width 0.3s;
}

.sidebar nav ul {
  list-style: none;
  padding: 30px 0;
}

.sidebar nav ul li {
  margin: 15px 0;
}

.sidebar nav ul li a {
  display: block;
  padding: 16px 28px;
  color: #fff;
  font-weight: 600;
  font-size: 1.1rem;
  text-decoration: none;
  border-left: 6px solid transparent;
  border-radius: 8px 0 0 8px;
  transition: all 0.3s ease;
}

.sidebar nav ul li a:hover,
.sidebar nav ul li a.active {
  background: rgba(255, 255, 255, 0.2);
  border-left: 6px solid #ff6f61;
  transform: scale(1.02);
}

/* Main Content */
.content {
  flex: 1;
  padding: 40px;
  background: #f5f7fb;
  overflow-y: auto;
}

/* Containers (Dashboard & Notifications) */
.user-dashboard-container,
.notifications-container {
  background: #fff;
  padding: 50px;
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(0,0,0,0.1);
  animation: fadeIn 0.6s ease-in-out;
}

/* Titles */
.user-dashboard-title,
.notifications-title {
  font-size: 2.8rem;
  font-weight: 900;
  color: #222;
  margin-bottom: 30px;
  border-bottom: 3px solid #eee;
  padding-bottom: 12px;
}

/* Notifications & Forms */
.global-notifications,
.notification-form-section,
.notification-history {
  margin-bottom: 30px;
}

.alert {
  padding: 14px 18px;
  border-radius: 12px;
  margin-bottom: 15px;
  font-size: 1rem;
}

.alert-info {
  background: #e3f2fd;
  border-left: 6px solid #2962ff;
  color: #2962ff;
  font-weight: 600;
}

/* Tickets */
.user-tickets-list {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
}

.user-ticket-card {
  background: #b90000ff;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.12);
  padding: 24px;
  border-left: 8px solid #2962ff;
  transition: transform 0.3s, box-shadow 0.3s, border-left-color 0.3s;
}

.user-ticket-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 10px 30px rgba(0,0,0,0.15);
  border-left-color: #ff6f61;
}

.user-ticket-title {
  font-weight: 700;
  font-size: 1.3rem;
  color: #222;
  margin-bottom: 8px;
}

.user-ticket-meta {
  font-size: 1rem;
  color: #555;
  margin-bottom: 16px;
}

/* Status Labels */
.status {
  display: inline-block;
  padding: 6px 14px;
  font-size: 0.9rem;
  font-weight: 700;
  border-radius: 8px;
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
  padding: 12px 22px;
  border-radius: 10px;
  font-size: 1rem;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.3s, transform 0.2s;
  cursor: pointer;
  border: none;
}

.btn-info,
.btn-primary { background: #2962ff; color: #fff; }
.btn-info:hover,
.btn-primary:hover { background: #1a3eb1; transform: translateY(-2px); }

.btn-secondary { background: #f1f1f1; color: #333; }
.btn-secondary:hover { background: #ddd; transform: translateY(-2px); }

/* Tables */
table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
  background: #fff;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 6px 20px rgba(0,0,0,0.1);
}

table th, table td {
  padding: 16px 20px;
  border-bottom: 1px solid #eee;
  text-align: left;
  font-size: 1rem;
}

table th { background: linear-gradient(90deg, #2962ff, #5c8dff); color: #fff; font-weight: 700; }
table tr:hover { background: #f1f9ff; transition: 0.3s; }

/* Textarea */
textarea {
  width: 100%;
  border-radius: 14px;
  border: 2px solid #ddd;
  padding: 14px;
  font-size: 1rem;
  transition: 0.3s;
}
textarea:focus { border-color: #2962ff; outline: none; box-shadow: 0 0 16px rgba(41,98,255,0.4); }

/* Responsive */
@media (max-width: 900px) {
  .container { flex-direction: column; }
  .sidebar { width: 100%; display: flex; justify-content: center; position: relative; min-height: auto; }
  .sidebar nav ul { display: flex; gap: 10px; flex-wrap: wrap; padding: 10px 0; }
  .sidebar nav ul li a { padding: 12px 18px; font-size: 1rem; }
  .user-tickets-list { grid-template-columns: 1fr; gap: 16px; }
  .content { padding: 20px; }
}

/* Animations */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(15px); }
  to { opacity: 1; transform: translateY(0); }
}

        body {
    min-height: 100vh;
    margin: 0;
    font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
    overflow-x: hidden;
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

.create-ticket-container {
    max-width: 500px;
    margin: 40px auto;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    box-shadow: 0 16px 48px rgba(0,0,0,0.15);
    padding: 40px 32px;
    animation: fadeIn 0.8s ease-out;
    position: relative;
    z-index: 1;
}

.create-ticket-title {
    font-size: 2rem;
    font-weight: 900;
    margin-bottom: 24px;
    text-align: center;
    letter-spacing: 1px;
    background: linear-gradient(90deg, #ff6f61, #2962ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 2px 12px rgba(0,0,0,0.1);
}

.ticket-form-group label {
    color: #2962ff;
    font-weight: 600;
}

.ticket-form-group input,
.ticket-form-group textarea {
    width: 100%;
    padding: 12px 14px;
    border-radius: 10px;
    border: 2px solid #ddd;
    background: #f8f9fa;
    font-size: 1rem;
    color: #444;
    box-shadow: 0 2px 8px rgba(41,98,255,0.07);
    transition: border-color 0.3s, box-shadow 0.3s;
}

.ticket-form-group input:focus,
.ticket-form-group textarea:focus {
    border-color: #2962ff;
    outline: none;
    box-shadow: 0 0 14px rgba(41,98,255,0.3);
}

.btn-create-ticket {
    display: block;
    width: 100%;
    background: linear-gradient(135deg, #2962ff, #61ffd7ff);
    color: #fff;
    font-weight: 700;
    padding: 14px 0;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    margin-top: 16px;
}

.btn-create-ticket:hover {
    background: linear-gradient(135deg, #0bbaffff, #2962ff);
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 18px rgba(41,98,255,0.4);
}

/* Animation fadeIn */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(25px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Responsive */
@media (max-width: 600px) {
    .create-ticket-container {
        padding: 20px 16px;
    }
    .create-ticket-title {
        font-size: 1.6rem;
    }
}

    </style>
</head>
<body>
    <div class="container">
        <?php include_once 'includes/header.php'; ?>
        <aside class="sidebar">
            <nav>
                <ul>
                    <li><a href="dashboard_user.php">Tableau de Bord</a></li>
                    <li><a href="tickets_create.php" class="active">Créer un Ticket</a></li>
                    <li><a href="tickets_list.php">Mes Tickets</a></li>
                    <li><a href="profile.php">Mon Profil</a></li>
                    <li><a href="settings.php">Paramètres</a></li>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        <main class="content">
            <div class="create-ticket-container">
                <h2 class="create-ticket-title">Créer un Nouveau Ticket</h2>
                <?php echo get_flash_message(); ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>
                <form action="tickets_create.php" method="post">
                    <div class="form-group ticket-form-group">
                        <label for="subject">Sujet du Ticket:</label>
                        <input type="text" id="subject" name="subject" required value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                    </div>
                    <div class="form-group ticket-form-group">
                        <label for="description">Description:</label>
                        <textarea id="description" name="description" rows="8" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-create-ticket">Créer le Ticket</button>
                </form>
            </div>
        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>