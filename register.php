<?php
// register.php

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
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = 'Veuillez remplir tous les champs.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Adresse e-mail invalide.';
    } else {
        // Hacher le mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            // Vérifier si l'utilisateur ou l'email existe déjà
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username OR email = :email");
            $stmt->execute(['username' => $username, 'email' => $email]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = 'Ce nom d\'utilisateur ou cette adresse e-mail est déjà utilisé(e).';
            } else {
                // Insérer le nouvel utilisateur
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role_id) VALUES (:username, :email, :password, 2)"); // role_id 2 pour utilisateur par défaut
                if ($stmt->execute(['username' => $username, 'email' => $email, 'password' => $hashed_password])) {
                    set_flash_message('success', 'Inscription réussie ! Vous pouvez maintenant vous connecter.');
                    redirect('login.php');
                } else {
                    $error_message = 'Erreur lors de l\'inscription. Veuillez réessayer.';
                }
            }
        } catch (PDOException $e) {
            error_log("Erreur d'inscription: " . $e->getMessage());
            $error_message = 'Une erreur est survenue lors de l\'inscription. Veuillez réessayer.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Gestion de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* style.css pour pages d'auth (login/register) et uniforme */

/* Reset rapide */
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body.auth-page {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    background-color: #f5f6fa;
    color: #2f3640;
}

/* Container auth */
.auth-container {
    background-color: #fff;
    padding: 30px 40px;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    width: 100%;
    max-width: 400px;
    text-align: center;
}

.auth-container h2 {
    margin-bottom: 25px;
    font-size: 1.8rem;
    color: #192a56;
}

/* Flash & error messages */
.alert {
    padding: 12px 20px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.alert-error {
    background-color: #e84118;
    color: #fff;
}

.alert-success {
    background-color: #44bd32;
    color: #fff;
}

/* Forms */
form .form-group {
    margin-bottom: 15px;
    text-align: left;
}

label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
}

input[type="text"], input[type="email"], input[type="password"] {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #dcdde1;
    border-radius: 6px;
    font-size: 0.95rem;
    transition: border-color 0.3s;
}

input[type="text"]:focus,
input[type="email"]:focus,
input[type="password"]:focus {
    outline: none;
    border-color: #40739e;
}

/* Buttons */
.btn {
    padding: 10px 18px;
    border-radius: 6px;
    font-size: 0.95rem;
    font-weight: 600;
    display: inline-block;
    margin-top: 10px;
    transition: background 0.3s;
    color: #fff;
    background-color: #40739e;
    border: none;
    cursor: pointer;
}

.btn:hover {
    background-color: #487eb0;
}

/* Links */
.auth-container p {
    margin-top: 15px;
    font-size: 0.9rem;
}

.auth-container a {
    color: #40739e;
    text-decoration: none;
}

.auth-container a:hover {
    text-decoration: underline;
}

/* Responsive */
@media (max-width: 480px) {
    .auth-container {
        padding: 20px;
    }
}

    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <h2>Inscription</h2>
        <?php echo get_flash_message(); ?>
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <form action="register.php" method="post">
            <div class="form-group">
                <label for="username">Nom d'utilisateur:</label>
                <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($username ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Mot de passe:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirmer le mot de passe:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-primary">S'inscrire</button>
        </form>
        <p>Déjà un compte ? <a href="login.php">Connectez-vous ici</a>.</p>
    </div>
    <script src="assets/js/main.js"></script>
</body>
</html>