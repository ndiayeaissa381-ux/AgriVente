<?php 
session_start();
include('config.php'); 
include('fonctions.php');

redirectIfNotLoggedIn();

$agriculteur_id = $_GET['agriculteur_id'] ?? null;
$produit_id = $_GET['produit_id'] ?? null;
$messages = [];
$agriculteur_info = null;

if ($pdo && $agriculteur_id) {
    // Récupérer les informations de l'agriculteur
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom, u.prenom 
        FROM agriculteurs a 
        JOIN utilisateurs u ON a.utilisateur_id = u.id 
        WHERE a.id = :agriculteur_id
    ");
    $stmt->bindParam(':agriculteur_id', $agriculteur_id);
    $stmt->execute();
    $agriculteur_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($agriculteur_info) {
        // Récupérer les messages entre l'utilisateur et l'agriculteur
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   CASE WHEN m.expediteur_id = :user_id THEN 'sent' ELSE 'received' END as direction,
                   u_exp.nom as expediteur_nom, u_exp.prenom as expediteur_prenom
            FROM messages m 
            JOIN utilisateurs u_exp ON m.expediteur_id = u_exp.id
            WHERE (m.expediteur_id = :user_id AND m.destinataire_id = :agriculteur_user_id)
               OR (m.expediteur_id = :agriculteur_user_id AND m.destinataire_id = :user_id)
            ORDER BY m.date_envoi ASC
        ");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':agriculteur_user_id', $agriculteur_info['utilisateur_id']);
        $stmt->execute();
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Marquer les messages comme lus
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_lu = TRUE 
            WHERE destinataire_id = :user_id AND expediteur_id = :agriculteur_user_id
        ");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':agriculteur_user_id', $agriculteur_info['utilisateur_id']);
        $stmt->execute();
    }
}

// Traitement de l'envoi de message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $agriculteur_info) {
    $contenu = $_POST['contenu'] ?? '';
    $sujet = $_POST['sujet'] ?? 'Message concernant un produit';
    
    if (!empty(trim($contenu))) {
        $stmt = $pdo->prepare("
            INSERT INTO messages (expediteur_id, destinataire_id, produit_id, sujet, contenu) 
            VALUES (:expediteur_id, :destinataire_id, :produit_id, :sujet, :contenu)
        ");
        $stmt->bindParam(':expediteur_id', $_SESSION['user_id']);
        $stmt->bindParam(':destinataire_id', $agriculteur_info['utilisateur_id']);
        $stmt->bindParam(':produit_id', $produit_id);
        $stmt->bindParam(':sujet', $sujet);
        $stmt->bindParam(':contenu', $contenu);
        
        if ($stmt->execute()) {
            header('Location: message.php?agriculteur_id=' . $agriculteur_id . ($produit_id ? '&produit_id=' . $produit_id : ''));
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie | AgriVente</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'DM Sans', 'Segoe UI', sans-serif; } </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">Agri<span>Vente</span></div>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="panier.php">Panier</a></li>
                <li><a href="<?php echo getUserRole() === 'admin' ? 'admin_dashboard.php' : (getUserRole() === 'agriculteur' ? 'agriculteur_dashboard.php' : 'client_dashboard.php'); ?>">Mon compte</a></li>
                <li><a href="logout.php" class="btn-login">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <main style="padding: 2rem 5%; max-width: 1000px; margin: 0 auto;">
        <?php if ($agriculteur_info): ?>
            <div class="message-header">
                <h2>Conversation avec <?php echo htmlspecialchars($agriculteur_info['prenom'] . ' ' . $agriculteur_info['nom']); ?></h2>
                <p class="farm-name">Ferme: <?php echo htmlspecialchars($agriculteur_info['nom_ferme'] ?: 'Non spécifiée'); ?></p>
            </div>

            <div class="chat-container">
                <div class="messages-container">
                    <?php if (!empty($messages)): ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message <?php echo $msg['direction']; ?>">
                                <div class="message-content">
                                    <p><?php echo nl2br(htmlspecialchars($msg['contenu'])); ?></p>
                                    <span class="message-time">
                                        <?php echo date('d/m à H:i', strtotime($msg['date_envoi'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-messages">
                            <p>Aucun message dans cette conversation. Soyez le premier à écrire !</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="message-form">
                    <form method="POST" class="chat-form">
                        <div class="form-group">
                            <input type="text" name="sujet" placeholder="Sujet du message" 
                                   value="Message concernant un produit" class="message-subject">
                        </div>
                        <div class="form-group">
                            <textarea name="contenu" placeholder="Tapez votre message ici..." 
                                      rows="3" required class="message-input"></textarea>
                        </div>
                        <button type="submit" class="send-btn">
                            <span>Envoyer</span>
                            <span class="send-icon">></span>
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="error-container">
                <h2>Agriculteur non trouvé</h2>
                <p>L'agriculteur que vous cherchez n'existe pas ou n'est pas disponible.</p>
                <a href="index.php" class="btn-primary">Retour à l'accueil</a>
            </div>
        <?php endif; ?>
    </main>

    <style>
        .message-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .message-header h2 {
            margin: 0 0 0.5rem;
            color: var(--primary);
        }

        .farm-name {
            color: #666;
            margin: 0;
            font-style: italic;
        }

        .chat-container {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 600px;
        }

        .messages-container {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            background: #f8f9fa;
        }

        .message {
            margin-bottom: 1rem;
            display: flex;
            max-width: 70%;
        }

        .message.sent {
            margin-left: auto;
            flex-direction: column;
            align-items: flex-end;
        }

        .message.received {
            margin-right: auto;
        }

        .message-content {
            background: white;
            padding: 1rem;
            border-radius: var(--radius);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: relative;
        }

        .message.sent .message-content {
            background: var(--primary);
            color: white;
        }

        .message-content p {
            margin: 0 0 0.5rem;
            line-height: 1.4;
        }

        .message-time {
            font-size: 0.75rem;
            color: #999;
            display: block;
        }

        .message.sent .message-time {
            color: rgba(255,255,255,0.7);
        }

        .no-messages {
            text-align: center;
            padding: 3rem;
            color: #666;
        }

        .message-form {
            padding: 1.5rem;
            background: white;
            border-top: 1px solid #eee;
        }

        .chat-form {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }

        .form-group {
            flex: 1;
        }

        .message-subject {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .message-input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: var(--radius);
            resize: none;
            font-family: inherit;
            font-size: 1rem;
        }

        .message-input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .send-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: var(--radius);
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.2s;
            white-space: nowrap;
        }

        .send-btn:hover {
            background: var(--primary-dark);
        }

        .send-icon {
            font-size: 1.2rem;
            font-weight: bold;
        }

        .error-container {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .error-container h2 {
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .btn-primary {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: background 0.2s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        @media (max-width: 768px) {
            .chat-container {
                height: 500px;
            }

            .message {
                max-width: 85%;
            }

            .chat-form {
                flex-direction: column;
                gap: 0.75rem;
            }

            .send-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <script>
        // Auto-scroll vers le dernier message
        document.addEventListener('DOMContentLoaded', function() {
            const messagesContainer = document.querySelector('.messages-container');
            if (messagesContainer) {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            }
        });

        // Auto-refresh des messages toutes les 30 secondes
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
