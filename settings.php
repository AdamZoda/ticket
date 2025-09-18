<?php
// settings.php

require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté et est un user (les admins peuvent aussi changer leur mot de passe via cette page)
if (!is_logged_in()) {
    redirect('login.php');
}

// Cette page est principalement pour les utilisateurs pour changer leur mot de passe et d'autres paramètres futurs.
// Les admins peuvent aussi utiliser cette page pour changer leur mot de passe.
// Pas de `require_user()` ici pour permettre aux admins d'y accéder.

$user_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Traitement du changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        $error_message = 'Veuillez remplir tous les champs de mot de passe.';
    } elseif ($new_password !== $confirm_new_password) {
        $error_message = 'Le nouveau mot de passe et sa confirmation ne correspondent pas.';
    } elseif (strlen($new_password) < 6) {
        $error_message = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
    } else {
        try {
            // Récupérer le mot de passe haché actuel de l'utilisateur
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :user_id");
            $stmt->execute(['user_id' => $user_id]);
            $user = $stmt->fetch();

            if ($user && password_verify($current_password, $user['password'])) {
                // L'ancien mot de passe est correct, hacher le nouveau mot de passe
                $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);

                $stmt_update = $pdo->prepare("UPDATE users SET password = :new_password WHERE id = :user_id");
                if ($stmt_update->execute(['new_password' => $hashed_new_password, 'user_id' => $user_id])) {
                    set_flash_message('success', 'Votre mot de passe a été mis à jour avec succès !');
                    // Rediriger pour effacer les données POST
                    redirect('settings.php');
                } else {
                    $error_message = 'Erreur lors de la mise à jour du mot de passe. Veuillez réessayer.';
                }
            } else {
                $error_message = 'Le mot de passe actuel est incorrect.';
            }
        } catch (PDOException $e) {
            error_log("Erreur lors du changement de mot de passe: " . $e->getMessage());
            $error_message = 'Une erreur est survenue lors du changement de mot de passe.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
      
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
/* settings.css amélioré */

body {
    background: linear-gradient(120deg, #1a85ffff 0%, #04cdffff 100%);
    min-height: 100vh;
    font-family: 'Montserrat', 'Segoe UI', 'Roboto', Arial, sans-serif;
    position: relative;
}

body::before {
    content: '';
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: radial-gradient(circle at 80% 60%, #2962ff 0%, #ffecd2 80%);
    opacity: 0.18;
    z-index: 0;
}

.settings-container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 40px 32px;
    background: linear-gradient(135deg, #fff 0%, #e3f0ff 100%);
    border-radius: 24px;
    box-shadow: 0 16px 48px rgba(41,98,255,0.18);
    display: flex;
    flex-direction: column; /* tu peux passer à row pour desktop plus tard */
    gap: 40px;
    position: relative;
    z-index: 1;
    animation: fadeIn 0.7s;
}

.settings-title {
    font-size: 2.5rem;
    font-weight: 900;
    color: #222;
    margin-bottom: 32px;
    text-shadow: 0 2px 16px #e3f0ff;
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

/* formulaire mot de passe */
.settings-form-group label {
    color: #2962ff;
    font-weight: 600;
    margin-bottom: 4px;
    display: block;
}

.settings-form-group input {
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid #e3f0ff;
    background: #f8f9fa;
    font-size: 1rem;
    color: #444;
    box-shadow: 0 1px 4px rgba(41,98,255,0.07);
    transition: border-color 0.2s, box-shadow 0.2s;
    width: 100%;
}

.settings-form-group input:focus {
    border-color: #2962ff;
    outline: none;
    box-shadow: 0 0 8px rgba(41,98,255,0.2);
}

/* bouton */
.btn-update-settings {
    background: linear-gradient(135deg, #2962ff 0%, #ff6f61 100%);
    color: #fff;
    font-weight: 700;
    padding: 12px 28px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    transition: background 0.3s, transform 0.2s;
}

.btn-update-settings:hover {
    background: linear-gradient(135deg, #ff6f61 0%, #2962ff 100%);
    transform: translateY(-2px);
}

/* responsive */
@media (max-width: 900px) {
    .settings-container {
        padding: 18px 4px;
    }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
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
                        <li><a href="profile.php">Mon Profil</a></li>
                        <li><a href="settings.php" class="active">Paramètres</a></li>
                    <?php else: // Admin ?>
                        <li><a href="tickets_list.php">Gérer les Tickets</a></li>
                        <li><a href="profile.php">Mon Profil</a></li>
                        <li><a href="notifications.php">Notifications</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        <main class="content">
            <div class="settings-container">
                <h2 class="settings-title">Paramètres</h2>
                <?php echo get_flash_message(); ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h3>Changer mon mot de passe</h3>
                        <div class="card-header-icon">
                            <i class="fas fa-key"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="settings.php" method="post" class="settings-form">
                            <input type="hidden" name="action" value="change_password">
                            <div class="form-group">
                                <label for="current_password">
                                    <i class="fas fa-lock"></i>
                                    Mot de passe actuel
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           id="current_password" 
                                           name="current_password" 
                                           class="form-control"
                                           required
                                           placeholder="Entrez votre mot de passe actuel">
                                    <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">
                                    <i class="fas fa-key"></i>
                                    Nouveau mot de passe
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           id="new_password" 
                                           name="new_password" 
                                           class="form-control"
                                           required
                                           placeholder="Minimum 6 caractères">
                                    <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_new_password">
                                    <i class="fas fa-check-circle"></i>
                                    Confirmer le nouveau mot de passe
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           id="confirm_new_password" 
                                           name="confirm_new_password" 
                                           class="form-control"
                                           required
                                           placeholder="Confirmez votre nouveau mot de passe">
                                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_new_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Mettre à jour le mot de passe
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (has_role('user')): ?>
                    <section class="user-preferences-section mt-40">
                        <h3>Préférences Utilisateur (à développer)</h3>
                        <p>Cette section pourrait contenir des options de notification, de thème, etc.</p>
                        <div class="form-group">
                            <label for="email_notifications">Notifications par email:</label>
                            <input type="checkbox" id="email_notifications" name="email_notifications" disabled>
                            <small>(Fonctionnalité future)</small>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>