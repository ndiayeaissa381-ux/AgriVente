<?php
include('config.php');
$registerError = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($pdo) && $pdo) {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 6) {
        $registerError = 'Le mot de passe doit faire au moins 6 caractères.';
    } else {
        $password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO utilisateurs (prenom, nom, adresse, telephone, password, role) VALUES (?, ?, ?, ?, ?, 'client')";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$prenom, $nom, $adresse, $contact, $password])) {
            echo "<script>alert('Compte client créé ! Connectez-vous.'); window.location='login.php';</script>";
            exit;
        }
        $registerError = 'Ce numéro est peut-être déjà utilisé.';
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
    $registerError = 'Base de données indisponible.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Client | AgriVente</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-box">
        <h2>🧺 Créer un compte client</h2>
        <?php if ($registerError): ?><p class="error-msg"><?php echo htmlspecialchars($registerError); ?></p><?php endif; ?>
        <form method="POST">
            <input type="text" name="prenom" placeholder="Votre prénom" required>
            <input type="text" name="nom" placeholder="Votre nom" required>
            <input type="text" name="adresse" placeholder="Votre adresse de livraison" required>
            <input type="text" name="contact" placeholder="Numéro de téléphone" required>
            <input type="password" name="password" placeholder="Mot de passe (6 caractères min)" required minlength="6">
            <button type="submit" class="btn btn-primary">Créer mon compte</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;">
            <a href="login.php" style="color: var(--primary); font-weight: 600;">Déjà inscrit ? Se connecter</a>
        </p>
        <p style="text-align: center; margin-top: 0.5rem;">
            <a href="register.php" style="color: #666; font-size: 0.9rem;">Agriculteur ? Créer un stand</a>
        </p>
        <p style="text-align: center; margin-top: 0.5rem;">
            <a href="index.php" style="color: #666; font-size: 0.9rem;">← Retour à l'accueil</a>
        </p>
    </div>
</body>
</html>
