<?php
// login.php

require_once 'includes/functions.php';

// Si déjà connecté, rediriger vers le tableau de bord approprié
if (is_logged_in()) {
    if (has_role('admin')) {
        redirect('dashboard_admin.php');
    } else {
        redirect('dashboard_user.php');
    }
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error_message = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT u.id, u.username, u.password, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.username = :username");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Régénérer l'ID de session pour la sécurité
                regenerate_session_id();

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role_name'] = $user['role_name'];

                // Mettre à jour la date de dernière connexion
                $update_stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
                $update_stmt->execute(['id' => $user['id']]);

                set_flash_message('success', 'Connexion réussie !');
                if (has_role('admin')) {
                    redirect('dashboard_admin.php');
                } else {
                    redirect('dashboard_user.php');
                }
            } else {
                $error_message = 'Nom d\'utilisateur ou mot de passe incorrect.';
            }
        } catch (PDOException $e) {
            error_log("Erreur de connexion: " . $e->getMessage());
            $error_message = 'Une erreur est survenue lors de la connexion. Veuillez réessayer.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* assets/css/style.css */

/* Reset et base */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background-color: #f4f6f8;
    color: #333;
}

/* Conteneur central pour login/register */
.auth-page {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.auth-container {
    background-color: #fff;
    padding: 40px 30px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 400px;
}

.auth-container h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #1f3c88;
}

.auth-container form {
    display: flex;
    flex-direction: column;
}

.form-group {
    margin-bottom: 20px;
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 5px;
    font-weight: 600;
    color: #555;
}

.form-group input,
.form-group textarea,
.form-group select {
    padding: 10px 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
    transition: border-color 0.2s ease;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #1f3c88;
    outline: none;
}

textarea {
    resize: vertical;
}

button.btn {
    padding: 12px;
    background-color: #1f3c88;
    color: #fff;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.2s ease;
}

button.btn:hover {
    background-color: #1551a2;
}

a {
    color: #1f3c88;
    text-decoration: none;
}

a:hover {
    text-decoration: underline;
}

/* Alert messages */
.alert {
    padding: 12px 15px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert-error {
    background-color: #fde2e2;
    color: #b80000;
    border: 1px solid #f5c2c2;
}

.alert-success {
    background-color: #e6f7e6;
    color: #2d7a2d;
    border: 1px solid #b8e0b8;
}

/* Paragraphs under forms */
.auth-container p {
    text-align: center;
    margin-top: 15px;
    font-size: 14px;
    color: #555;
}

/* Responsive */
@media (max-width: 480px) {
    .auth-container {
        padding: 30px 20px;
    }
}
/* Reset et base */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    height: 100vh;
    background: linear-gradient(135deg, #74ebd5 0%, #ACB6E5 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    color: #333;
}

.auth-container {
    background: linear-gradient(145deg, #ffffff 0%, #e6f0ff 100%);
    padding: 40px 30px;
    border-radius: 15px;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
    width: 100%;
    max-width: 400px;
    position: relative;
    animation: popIn 0.5s ease forwards;
}

@keyframes popIn {
    0% { transform: translateY(-30px); opacity: 0; }
    100% { transform: translateY(0); opacity: 1; }
}

.auth-container h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #1f3c88;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
}

/* Form inputs */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    margin-bottom: 5px;
    font-weight: 600;
    color: #555;
}

.form-group input {
    padding: 12px 14px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
    transition: all 0.3s;
}

.form-group input:focus {
    border-color: #1f3c88;
    box-shadow: 0 0 10px rgba(31,60,136,0.3);
    outline: none;
}

/* Button styles */
button.btn {
    padding: 12px;
    font-size: 16px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    background: linear-gradient(135deg, #1f3c88, #2962ff);
    color: #fff;
    transition: all 0.3s ease;
}

button.btn:hover {
    background: linear-gradient(135deg, #2962ff, #1f3c88);
    transform: translateY(-2px);
    box-shadow: 0 8px 15px rgba(41,98,255,0.3);
}

/* Links */
a {
    color: #1f3c88;
    text-decoration: none;
    font-weight: 500;
}

a:hover {
    text-decoration: underline;
}

/* Alert messages */
.alert {
    padding: 12px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    font-weight: 500;
}

.alert-error {
    background: linear-gradient(135deg, #ffd3d3, #ff7a7a);
    color: #900000;
    border: 1px solid #ff4d4d;
}

.alert-success {
    background: linear-gradient(135deg, #d4fddf, #76ff7a);
    color: #0b6000;
    border: 1px solid #2ddc3b;
}

/* Paragraphs */
.auth-container p {
    text-align: center;
    margin-top: 15px;
    font-size: 14px;
    color: #555;
}

/* Responsive */
@media (max-width: 480px) {
    .auth-container {
        padding: 30px 20px;
    }
}

    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <h2>Connexion</h2>
        <?php echo get_flash_message(); ?>
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <form action="login.php" method="post">
            <div class="form-group">
                <label for="username">Nom d'utilisateur:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary">Se connecter</button>
        </form>
        <p>Pas encore de compte ? <a href="register.php">Inscrivez-vous ici</a>.</p>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>