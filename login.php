<?php
session_start();
include('config.php');

$error = '';
if (!isset($pdo) || $pdo === null) {
    $error = 'Base de données indisponible. Vérifiez la configuration.';
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'client';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? AND role = ?");
        $stmt->execute([$email, $user_type]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nom'] = $user['prenom'] ?? $user['nom'] ?? '';
            $_SESSION['email'] = $user['email'];

            $role = $user['role'];
            if ($role === 'admin') {
                header("Location: admin_dashboard.php");
            } elseif ($role === 'agriculteur') {
                header("Location: agriculteur_dashboard.php");
            } else {
                header("Location: client_dashboard.php");
            }
            exit();
        } else {
            $error = 'Identifiants incorrects. Vérifiez votre email et mot de passe.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | AgriVente</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'DM Sans', 'Segoe UI', sans-serif; }
        .auth-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .auth-box {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            width: 100%;
            max-width: 450px;
        }
        .user-type-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }
        .user-type-btn {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        .user-type-btn:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        .user-type-btn.active {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .user-type-btn .icon {
            font-size: 24px;
            margin-bottom: 5px;
            display: block;
        }
        .user-type-btn .label {
            font-weight: 600;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn-primary {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
        }
        .auth-links {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        .auth-links a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            margin: 0 10px;
        }
        .auth-links a:hover {
            text-decoration: underline;
        }
        .error-msg {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fcc;
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo h1 {
            font-size: 28px;
            margin: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="logo">
                <h1>🌿 AgriVente</h1>
            </div>
            
            <h2 style="text-align: center; margin-bottom: 25px; color: #333;">Je me connecte en tant que</h2>
            
            <?php if ($error): ?>
                <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            
            <form method="POST" id="loginForm">
                <div class="user-type-selector">
                    <div class="user-type-btn active" data-type="client">
                        <span class="icon">🛒</span>
                        <span class="label">Client</span>
                    </div>
                    <div class="user-type-btn" data-type="agriculteur">
                        <span class="icon">🌾</span>
                        <span class="label">Agriculteur</span>
                    </div>
                </div>
                
                <input type="hidden" name="user_type" id="userType" value="client">
                
                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <input type="email" id="email" name="email" placeholder="votre@email.com" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" placeholder="Votre mot de passe" required>
                </div>
                
                <button type="submit" class="btn-primary">Se connecter</button>
            </form>
            
            <div class="auth-links">
                <p>
                    <a href="register_client.php">👤 Nouveau client</a>
                    <a href="register.php">🌾 Nouvel agriculteur</a>
                </p>
                <p style="margin-top: 15px;">
                    <a href="index.php" style="color: #666; font-weight: normal;">← Retour à l'accueil</a>
                </p>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const userBtns = document.querySelectorAll('.user-type-btn');
            const userTypeInput = document.getElementById('userType');
            
            userBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    userBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    userTypeInput.value = this.dataset.type;
                });
            });
        });
    </script>
</body>
</html>
