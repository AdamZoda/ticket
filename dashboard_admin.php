<?php
// dashboard_admin.php

require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!is_logged_in() || !has_role('admin')) {
    redirect('login.php');
}

$admin_id = $_SESSION['user_id'];

// Récupérer les statistiques
try {
    // Nombre total d'administrateurs
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id = (SELECT id FROM roles WHERE name = 'admin')");
    $stmt->execute();
    $total_admins = $stmt->fetchColumn();

    // Nombre total d'utilisateurs (non-admin)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id = (SELECT id FROM roles WHERE name = 'user')");
    $stmt->execute();
    $total_users = $stmt->fetchColumn();

    // Nombre de tickets traités (résolus ou fermés)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('resolved', 'closed')");
    $stmt->execute();
    $treated_tickets = $stmt->fetchColumn();

    // Nombre de tickets non traités (ouverts ou en cours)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'in_progress')");
    $stmt->execute();
    $untreated_tickets = $stmt->fetchColumn();

    // Nombre d'utilisateurs en ligne (simulé par last_login dans les 15 dernières minutes)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE last_login >= (NOW() - INTERVAL 15 MINUTE)");
    $stmt->execute();
    $online_users = $stmt->fetchColumn();

    // Liste des tickets assignés à l'administrateur actuel
    $stmt = $pdo->prepare("SELECT t.*, u.username as creator_username FROM tickets t JOIN users u ON t.user_id = u.id WHERE t.assigned_to = :admin_id ORDER BY t.created_at DESC");
    $stmt->execute(['admin_id' => $admin_id]);
    $assigned_tickets = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques admin: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du chargement des statistiques.');
    $total_admins = $total_users = $treated_tickets = $untreated_tickets = $online_users = 0;
    $assigned_tickets = [];
}

// Récupérer la dernière notification active pour l'affichage dans le formulaire
$last_notification_message = '';
try {
    $stmt = $pdo->prepare("SELECT message FROM notifications WHERE is_active = 1 AND admin_id = :admin_id ORDER BY created_at DESC LIMIT 1");
    $stmt->execute(['admin_id' => $admin_id]);
    $last_notification = $stmt->fetch();
    if ($last_notification) {
        $last_notification_message = $last_notification['message'];
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération de la dernière notification: " . $e->getMessage());
}

?>

<?php $page_title = 'Tableau de Bord Administrateur'; ?>
<?php include 'includes/header.php'; ?>
    <style>/* ===============================
   VARIABLES
================================ */
:root {
  --primary: #0061f2;
  --primary-dark: #0044cc;
  --primary-light: #4d94ff;
  --primary-gradient: linear-gradient(135deg, #0061f2 0%, #00c6ff 100%);
  --primary-gradient-hover: linear-gradient(135deg, #005ae0 0%, #00b3e6 100%);
  
  --secondary: #5c7cfa;
  --secondary-dark: #4263eb;
  --secondary-light: #748ffc;
  
  --accent: #00c6ff;
  --accent-dark: #00b3e6;
  --accent-light: #33d1ff;
  
  --success: #0cce6b;
  --danger: #3b82f6;
  --warning: #4d94ff;
  --info: #00c6ff;
  
  --background: #f0f7ff;
  --surface: #ffffff;
  --surface-hover: #f8faff;
  
  --text-primary: #1a365d;
  --text-secondary: #2d5a9e;
  --text-light: #5a87d4;
  
  --border-color: rgba(0, 97, 242, 0.1);
  --shadow-color: rgba(0, 97, 242, 0.15);
}

/* ===============================
   GLOBAL STYLES
================================ */
body {
  margin: 0;
  font-family: "Segoe UI", Roboto, Arial, sans-serif;
  background: var(--background);
  color: var(--text-primary);
}

.container {
  display: flex;
  min-height: 100vh;
}

/* ===============================
   SIDEBAR
================================ */
.sidebar {
  width: 250px;
  background: linear-gradient(160deg, #0061f2 0%, #00c6ff 100%);
  color: var(--surface);
  position: fixed;
  top: 0; left: 0; bottom: 0;
  display: flex;
  flex-direction: column;
  padding-top: 20px;
  box-shadow: 4px 0 24px var(--shadow-color);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
}

.sidebar nav ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

.sidebar nav ul li {
  margin: 5px 10px;
}

.sidebar nav ul li a {
  display: flex;
  align-items: center;
  padding: 14px 20px;
  color: rgba(255, 255, 255, 0.95);
  text-decoration: none;
  font-weight: 500;
  transition: all 0.3s;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(5px);
  -webkit-backdrop-filter: blur(5px);
  gap: 10px;
}

.sidebar nav ul li a:hover,
.sidebar nav ul li a.active {
  background: rgba(255, 255, 255, 0.2);
  color: var(--surface);
  transform: translateX(5px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

/* ===============================
   MAIN CONTENT
================================ */
.content {
  margin-left: 250px;
  flex: 1;
  padding: 30px;
  background: var(--background);
}

.content h2 {
  font-size: 2rem;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 25px;
}

/* ===============================
   STATS CARDS
================================ */
.admin-stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 20px;
  margin-bottom: 40px;
}

.admin-stat-card {
  background: var(--primary-gradient);
  padding: 25px;
  border-radius: 20px;
  box-shadow: 0 8px 24px var(--shadow-color);
  text-align: center;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
  border: none;
  color: var(--surface);
}

.admin-stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(45deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 100%);
  opacity: 0;
  transition: opacity 0.3s ease;
}

.admin-stat-card:hover {
  transform: translateY(-5px) scale(1.02);
  box-shadow: 0 12px 28px var(--shadow-color);
}

.admin-stat-card:hover::before {
  opacity: 1;
}

.admin-stat-card h3 {
  font-size: 1.1rem;
  font-weight: 600;
  color: rgba(255, 255, 255, 0.9);
  margin-bottom: 15px;
  position: relative;
}

.admin-stat-number {
  font-size: 2.5rem;
  font-weight: 800;
  color: var(--surface);
  margin: 15px 0;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  position: relative;
}

.admin-stat-label {
  font-size: 0.95rem;
  color: rgba(255, 255, 255, 0.85);
  position: relative;
  font-weight: 500;
}

/* ===============================
   TICKETS LIST
================================ */
.admin-ticket-card {
  background: linear-gradient(135deg, var(--surface) 0%, var(--surface-hover) 100%);
  padding: 25px;
  border-radius: 16px;
  margin-bottom: 20px;
  box-shadow: 0 8px 24px var(--shadow-color);
  transition: all 0.3s ease;
  border: 1px solid var(--border-color);
  position: relative;
  overflow: hidden;
}

.admin-ticket-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 6px;
  height: 100%;
  background: var(--primary-gradient);
  border-radius: 3px;
}

.admin-ticket-card:hover {
  transform: translateY(-5px) scale(1.01);
  box-shadow: 0 12px 28px var(--shadow-color);
  border-color: var(--primary-light);
}

.admin-ticket-title {
  font-size: 1.2rem;
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 12px;
  padding-left: 15px;
}

.admin-ticket-meta {
  font-size: 0.95rem;
  color: var(--text-secondary);
  margin: 12px 0;
  display: flex;
  align-items: center;
  gap: 16px;
  padding-left: 15px;
}

.admin-ticket-meta i {
  color: var(--primary);
  font-size: 1.1rem;
}

.admin-ticket-actions {
  margin-top: 20px;
  display: flex;
  gap: 12px;
  padding-left: 15px;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 12px 24px;
  font-size: 0.95rem;
  font-weight: 600;
  border-radius: 12px;
  text-decoration: none;
  transition: all 0.3s ease;
  border: none;
  cursor: pointer;
  box-shadow: 0 4px 12px var(--shadow-color);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.btn i {
  font-size: 1.1rem;
}

.btn-primary {
  background: var(--primary-gradient);
  color: white;
}

.btn-primary:hover {
  background: var(--primary-gradient-hover);
  transform: translateY(-2px);
  box-shadow: 0 6px 16px var(--shadow-color);
}

.btn-secondary {
  background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-light) 100%);
  color: white;
}

.btn-secondary:hover {
  background: linear-gradient(135deg, var(--secondary-dark) 0%, var(--secondary) 100%);
  transform: translateY(-2px);
  box-shadow: 0 6px 16px var(--shadow-color);
}

.btn-info {
  background: linear-gradient(135deg, var(--info) 0%, var(--accent-light) 100%);
  color: white;
}

.btn-info:hover {
  background: linear-gradient(135deg, var(--accent-dark) 0%, var(--info) 100%);
  transform: translateY(-2px);
  box-shadow: 0 6px 16px var(--shadow-color);
}

/* Statuts des tickets */
.status {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  border-radius: 30px;
  font-size: 0.9rem;
  font-weight: 600;
  box-shadow: 0 2px 8px var(--shadow-color);
  transition: all 0.3s ease;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status i {
  font-size: 0.9rem;
}

.status-open {
  background: linear-gradient(135deg, #4d94ff 0%, #00c6ff 100%);
  color: white;
}

.status-in_progress {
  background: linear-gradient(135deg, #0061f2 0%, #4d94ff 100%);
  color: white;
}

.status-resolved {
  background: linear-gradient(135deg, #00c6ff 0%, #0cce6b 100%);
  color: white;
}

.status-closed {
  background: linear-gradient(135deg, #5c7cfa 0%, #4263eb 100%);
  color: white;
}

.status:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px var(--shadow-color);
}

/* ===============================
   NOTIFICATIONS FORM
================================ */
.global-notification {
  background: var(--surface);
  padding: 25px;
  border-radius: 14px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  margin-top: 40px;
  border: 1px solid rgba(0, 0, 0, 0.05);
}

.global-notification h3 {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.global-notification h3 i {
  color: var(--primary);
}

.form-group {
  margin-bottom: 20px;
}

.form-label {
  font-size: 0.95rem;
  font-weight: 500;
  color: var(--text-primary);
  display: block;
  margin-bottom: 8px;
}

.form-control {
  width: 100%;
  padding: 12px;
  border: 1px solid rgba(0, 0, 0, 0.1);
  border-radius: 8px;
  font-size: 0.95rem;
  transition: all 0.2s;
  background: var(--background);
  color: var(--text-primary);
}

.form-control:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
  outline: none;
}

.global-notification button {
  padding: 10px 18px;
  background: #3b82f6;
  color: #fff;
  font-weight: 600;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  transition: background 0.3s;
}

.global-notification button:hover {
  background: #2563eb;
}

/* ===============================
   RESPONSIVE
================================ */
@media (max-width: 900px) {
  .sidebar {
    width: 200px;
  }
  .content {
    margin-left: 200px;
    padding: 20px;
  }
}

@media (max-width: 700px) {
  .sidebar {
    position: fixed;
    width: 100%;
    height: auto;
    bottom: 0;
    flex-direction: row;
    justify-content: space-around;
    box-shadow: 0 -2px 6px rgba(0,0,0,0.15);
  }
  .content {
    margin-left: 0;
    padding: 20px;
  }
  .sidebar nav ul {
    display: flex;
    flex-direction: row;
    width: 100%;
    justify-content: space-around;
  }
  .sidebar nav ul li a {
    border-left: none;
    padding: 12px;
    font-size: 0.9rem;
  }
}

    </style>
</head>
<body>
    <div class="container">
        <?php include_once 'includes/header.php'; // Inclure le header pour la navigation ?>
        <aside class="sidebar">
            <nav>
                <ul><br><br>
                    <li><a href="dashboard_admin.php" class="active">Tableau de Bord</a></li>
                    <li><a href="tickets_list.php">Gérer les Tickets</a></li>
                    <li><a href="profile.php">Mon Profil</a></li>
                    <li><a href="notifications.php">Notifications</a></li>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        <main class="content">
            <h2>Tableau de Bord Administrateur</h2>
            <?php echo get_flash_message(); ?>

            <section class="admin-stats-grid">
                <div class="admin-stat-card">
                    <h3>Admins</h3>
                    <p class="admin-stat-number"><?php echo $total_admins; ?></p>
                    <p class="admin-stat-label">Total d'Admins</p>
                </div>
                <div class="admin-stat-card">
                    <h3>Utilisateurs</h3>
                    <p class="admin-stat-number"><?php echo $total_users; ?></p>
                    <p class="admin-stat-label">Total d'Utilisateurs</p>
                </div>
                <div class="admin-stat-card">
                    <h3>Tickets Traités</h3>
                    <p class="admin-stat-number"><?php echo $treated_tickets; ?></p>
                    <p class="admin-stat-label">Total de Tickets Traités</p>
                </div>
                <div class="admin-stat-card">
                    <h3>Tickets Non Traités</h3>
                    <p class="admin-stat-number"><?php echo $untreated_tickets; ?></p>
                    <p class="admin-stat-label">Total de Tickets Non Traités</p>
                </div>
                <div class="admin-stat-card">
                    <h3>Utilisateurs En Ligne</h3>
                    <p class="admin-stat-number"><?php echo $online_users; ?></p>
                    <p class="admin-stat-label">Utilisateurs Actuellement En Ligne</p>
                </div>
            </section>

            <section class="admin-ticket-list">
                <h3>Tickets Assignés à Moi</h3>
                <?php if (empty($assigned_tickets)): ?>
                    <p>Aucun ticket ne vous est actuellement assigné.</p>
                <?php else: ?>
                    <div class="admin-ticket-card">
                        <?php foreach ($assigned_tickets as $ticket): ?>
                            <div class="admin-ticket-item">
                                <div class="admin-ticket-title">
                                    <?php echo htmlspecialchars($ticket['subject']); ?>
                                </div>
                                <div class="admin-ticket-meta">
                                    Créé par <?php echo htmlspecialchars($ticket['creator_username']); ?> - 
                                    <span class="status status-<?php echo htmlspecialchars($ticket['status']); ?>"><?php echo htmlspecialchars($ticket['status']); ?></span>
                                </div>
                                <div class="admin-ticket-actions">
                                    <a href="tickets_view.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-info">Voir</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="global-notification">
                <h3>Envoyer une Notification Globale</h3>
                <form action="notifications.php" method="post">
                    <div class="form-group">
                        <label for="notification_message">Message:</label>
                        <textarea id="notification_message" name="notification_message" rows="4" required><?php echo htmlspecialchars($last_notification_message); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="is_active">Rendre active:</label>
                        <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                    </div>
                    <button type="submit" class="btn btn-primary">Envoyer la Notification</button>
                </form>
            </section>

        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>