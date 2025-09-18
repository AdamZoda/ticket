<?php
// profile.php

require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role_name = $_SESSION['role_name'];

$user_info = null;
$error_message = '';
$success_message = '';

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT u.username, u.email, u.created_at, u.last_login, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $user_info = $stmt->fetch();

    if (!$user_info) {
        set_flash_message('error', 'Impossible de charger les informations du profil.');
        redirect(has_role('admin') ? 'dashboard_admin.php' : 'dashboard_user.php');
    }

} catch (PDOException $e) {
    error_log("Erreur lors du chargement du profil: " . $e->getMessage());
    set_flash_message('error', 'Erreur lors du chargement du profil.');
    redirect(has_role('admin') ? 'dashboard_admin.php' : 'dashboard_user.php');
}

// Traitement de la mise à jour du profil (uniquement username et email, le mot de passe est dans settings.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);

    if (empty($new_username) || empty($new_email)) {
        $error_message = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Adresse e-mail invalide.';
    } else {
        try {
            // Vérifier si le nouveau nom d'utilisateur ou email est déjà pris par un autre utilisateur
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = :new_username OR email = :new_email) AND id != :user_id");
            $stmt->execute(['new_username' => $new_username, 'new_email' => $new_email, 'user_id' => $user_id]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = 'Ce nom d\'utilisateur ou cette adresse e-mail est déjà utilisé(e) par un autre compte.';
            } else {
                $stmt_update = $pdo->prepare("UPDATE users SET username = :new_username, email = :new_email WHERE id = :user_id");
                if ($stmt_update->execute(['new_username' => $new_username, 'new_email' => $new_email, 'user_id' => $user_id])) {
                    $_SESSION['username'] = $new_username; // Mettre à jour la session
                    set_flash_message('success', 'Votre profil a été mis à jour avec succès !');
                    // Recharger les infos du profil après mise à jour
                    redirect('profile.php'); // Redirige pour effacer les données POST et afficher le message flash
                } else {
                    $error_message = 'Erreur lors de la mise à jour du profil. Veuillez réessayer.';
                }
            }
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour du profil: " . $e->getMessage());
            $error_message = 'Une erreur est survenue lors de la mise à jour du profil.';
        }
    }
}

// Récupérer les informations mises à jour si le POST a échoué pour pré-remplir le formulaire
if ($user_info && $_SERVER['REQUEST_METHOD'] === 'POST' && $error_message) {
    $user_info['username'] = $_POST['username'];
    $user_info['email'] = $_POST['email'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
/* ===============================
   VARIABLES
================================ */
:root {
    --primary: #1a73e8;
    --primary-dark: #1557b0;
    --primary-light: #4285f4;
    --primary-gradient: linear-gradient(145deg, #1a73e8 0%, #4285f4 100%);
    --primary-gradient-hover: linear-gradient(145deg, #1557b0 0%, #1a73e8 100%);
    
    --secondary: #3c4043;
    --secondary-dark: #202124;
    --secondary-light: #5f6368;
    
    --accent: #4285f4;
    --accent-dark: #1a73e8;
    --accent-light: #8ab4f8;
    
    --success: #34a853;
    --danger: #ea4335;
    --warning: #fbbc04;
    --info: #4285f4;
    
    --background: #f8f9fa;
    --surface: #ffffff;
    --surface-hover: #f1f3f4;
    
    --text-primary: #202124;
    --text-secondary: #5f6368;
    --text-light: #80868b;
    
    --border-color: #dadce0;
    --shadow-color: rgba(60, 64, 67, 0.15);
    
    --card-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.1), 
                   0 2px 6px 2px rgba(60, 64, 67, 0.05);
    --hover-shadow: 0 4px 8px 0 rgba(60, 64, 67, 0.1),
                    0 8px 16px 8px rgba(60, 64, 67, 0.05);
}

/* ===============================
   GLOBAL STYLES
================================ */
body {
    margin: 0;
    background: var(--background);
    font-family: 'Segoe UI', Roboto, Arial, sans-serif;
    color: var(--text-primary);
    min-height: 100vh;
    position: relative;
}

body::before {
    content: '';
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: var(--primary-gradient);
    opacity: 0.05;
    z-index: -1;
}
}

.container {
    display: flex;
    min-height: 100vh;
}

.content {
    flex: 1;
    padding: 2rem;
    margin-left: 250px;
}

.profile-container {
    max-width: 900px;
    margin: 2rem auto;
    animation: fadeIn 0.5s ease-out;
}

.profile-header {
    background: var(--surface);
    padding: 2rem;
    border-radius: 28px;
    margin-bottom: 2rem;
    box-shadow: var(--card-shadow);
    position: relative;
    border: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.profile-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--primary-gradient);
    border-radius: 28px 28px 0 0;
}

.profile-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
    pointer-events: none;
}

.profile-title {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.profile-title i {
    font-size: 1.8rem;
}

.role-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    background: rgba(255, 255, 255, 0.2);
    color: white;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.profile-card {
    background: var(--surface);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 24px var(--shadow-color);
    margin-bottom: 2rem;
}

.profile-section {
    margin-bottom: 2rem;
}

.profile-section-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--border-color);
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.profile-section-title i {
    color: var(--primary);
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    font-weight: 500;
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
}

.form-control {
    width: 100%;
    padding: 0.75rem 1rem;
    font-size: 1rem;
    border: 2px solid var(--border-color);
    border-radius: 10px;
    background: var(--surface);
    color: var(--text-primary);
    transition: all 0.2s;
}

.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--shadow-color);
    outline: none;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1.5rem;
    font-size: 1rem;
    font-weight: 600;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn i {
    font-size: 1.1rem;
}

.btn-primary {
    background: var(--primary-gradient);
    color: white;
    box-shadow: 0 4px 12px var(--shadow-color);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px var(--shadow-color);
    background: var(--primary-gradient-hover);
}

.btn-secondary {
    background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-light) 100%);
    color: white;
    box-shadow: 0 4px 12px var(--shadow-color);
}

.btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px var(--shadow-color);
    background: linear-gradient(135deg, var(--secondary-dark) 0%, var(--secondary) 100%);
}

.profile-info-item {
    background: var(--surface);
    padding: 1.25rem;
    border-radius: 16px;
    margin-bottom: 1rem;
    border: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: all 0.2s ease;
}

.profile-info-item:hover {
    background: var(--surface-hover);
    border-color: var(--primary-light);
    box-shadow: var(--card-shadow);
    transform: translateY(-1px);
}

.profile-info-label {
    color: var(--text-secondary);
    font-weight: 500;
    min-width: 180px;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.profile-info-label i {
    color: var(--primary);
    font-size: 1.1rem;
}

.profile-info-value {
    color: var(--text-primary);
    font-weight: 600;
    flex: 1;
    font-size: 1.05rem;
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    animation: fadeIn 0.3s ease-out;
}

.alert i {
    font-size: 1.25rem;
}

.alert-success {
    background: linear-gradient(135deg, var(--success) 0%, var(--accent) 100%);
    color: white;
}

.alert-error {
    background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
    color: white;
}

.form-actions {
    margin-top: 2rem;
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Responsive Design */
@media (max-width: 768px) {
    .content {
        margin-left: 0;
        padding: 1rem;
    }
    
    .profile-container {
        margin: 1rem;
    }
    
    .profile-header {
        padding: 1.5rem;
    }
    
    .profile-title {
        font-size: 1.5rem;
    }
    
    .profile-card {
        padding: 1.5rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}

    border-radius: 8px;
    border: 1px solid #e3f0ff;
    background: #0079f1ff;
    font-size: 1rem;
    color: #444;
    box-shadow: 0 1px 4px rgba(41,98,255,0.07);
    transition: border-color 0.2s, box-shadow 0.2s;
}

.profile-form input:focus {
    border-color: #2962ff;
    outline: none;
    box-shadow: 0 0 8px rgba(41,98,255,0.2);
}

/* bouton */
.btn-update-profile {
    background: linear-gradient(135deg, #2962ff 0%, #12c0a3ff 100%);
    color: #fff;
    font-weight: 700;
    padding: 12px 28px;
    border-radius: 8px;
    border: none;
    box-shadow: 0 2px 8px rgba(41,98,255,0.10);
    cursor: pointer;
    transition: background 0.3s, transform 0.2s;
}

.btn-update-profile:hover {
    background: linear-gradient(135deg, #ff6f61 0%, #2962ff 100%);
    transform: translateY(-2px);
}

/* alertes */
.alert {
    padding: 12px 20px;
    border-radius: 12px;
    margin-bottom: 16px;
    animation: fadeIn 0.5s ease-out;
}
.alert-success { background: #27ae60; color: #fff; }
.alert-error { background: #e74c3c; color: #fff; }

/* animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* responsive */
@media (min-width: 900px) {
    .profile-container {
        flex-direction: row; /* infos et formulaire côte à côte */
    }
    .profile-details, .profile-edit-form {
        flex: 1;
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
  background: #2e63ccff;
  overflow-y: auto;
}

/* Dashboard Container */
.user-dashboard-container {
  background: #af1111ff;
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
  border-bottom: 2px solid #af2a2aff;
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
  background: #8a0f0fff;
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
  background: #bd1919ff;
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
                        <li><a href="tickets_list.php">Mes Tickets</a></li>
                        <li><a href="profile.php" class="active">Mon Profil</a></li>
                        <li><a href="settings.php">Paramètres</a></li>
                    <?php else: // Admin ?>
                        <li><a href="tickets_list.php">Gérer les Tickets</a></li>
                        <li><a href="profile.php" class="active">Mon Profil</a></li>
                        <li><a href="notifications.php">Notifications</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        <main class="content">
            <div class="profile-container">
                <h2 class="profile-title">Mon Profil</h2>
                <?php echo get_flash_message(); ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <section class="profile-details">
                    <p><strong>Nom d'utilisateur:</strong> <?php echo htmlspecialchars($user_info['username']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user_info['email']); ?></p>
                    <p><strong>Rôle:</strong> <?php echo htmlspecialchars($user_info['role_name']); ?></p>
                    <p><strong>Membre depuis:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($user_info['created_at']))); ?></p>
                    <p><strong>Dernière connexion:</strong> <?php echo $user_info['last_login'] ? htmlspecialchars(date('d/m/Y H:i', strtotime($user_info['last_login']))) : 'Jamais'; ?></p>
                </section>

                <section class="profile-edit-form">
                    <h3>Mettre à jour les informations du profil</h3>
                    <form action="profile.php" method="post">
                        <div class="form-group">
                            <label for="username">Nom d'utilisateur:</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_info['username']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_info['email']); ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-update-profile">Mettre à jour le Profil</button>
                    </form>
                    <p class="mt-20 profile-note">Pour changer votre mot de passe, allez à la page <a href="settings.php">Paramètres</a>.</p>
                </section>
            </div>
        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>