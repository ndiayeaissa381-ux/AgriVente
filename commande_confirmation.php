<?php 
session_start();
include('config.php'); 
include('fonctions.php');

redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header('Location: panier.php');
    exit();
}

$commande_id = (int)$_GET['id'];
$commande = null;
$commande_details = [];

if ($pdo) {
    // Récupérer les informations de la commande
    $stmt = $pdo->prepare("
        SELECT c.*, u.nom, u.prenom, u.email, u.telephone 
        FROM commandes c 
        JOIN utilisateurs u ON c.client_id = u.id 
        WHERE c.id = :id AND c.client_id = :client_id
    ");
    $stmt->bindParam(':id', $commande_id);
    $stmt->bindParam(':client_id', $_SESSION['user_id']);
    $stmt->execute();
    $commande = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($commande) {
        // Récupérer les détails de la commande
        $stmt = $pdo->prepare("
            SELECT cd.*, p.nom, p.image_url, a.nom_ferme 
            FROM commande_details cd 
            JOIN produits p ON cd.produit_id = p.id 
            JOIN agriculteurs a ON p.agriculteur_id = a.id 
            WHERE cd.commande_id = :commande_id
        ");
        $stmt->bindParam(':commande_id', $commande_id);
        $stmt->execute();
        $commande_details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!$commande) {
    header('Location: panier.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande confirmée | AgriVente</title>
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

    <main style="padding: 2rem 5%; max-width: 800px; margin: 0 auto;">
        <div class="confirmation-container">
            <div class="success-icon">
                <div class="checkmark-circle">
                    <div class="checkmark"></div>
                </div>
            </div>
            
            <h1>Merci pour votre commande !</h1>
            <p class="confirmation-message">
                Votre commande a été confirmée avec succès. Vous recevrez bientôt un email de confirmation avec tous les détails.
            </p>
            
            <div class="order-info">
                <div class="info-card">
                    <h3>Informations de commande</h3>
                    <div class="info-row">
                        <span><strong>Numéro de commande:</strong></span>
                        <span><?php echo htmlspecialchars($commande['reference']); ?></span>
                    </div>
                    <div class="info-row">
                        <span><strong>Date:</strong></span>
                        <span><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span><strong>Statut:</strong></span>
                        <span class="status status-<?php echo $commande['statut']; ?>"><?php echo ucfirst($commande['statut']); ?></span>
                    </div>
                    <div class="info-row">
                        <span><strong>Mode de livraison:</strong></span>
                        <span><?php echo $commande['methode_livraison'] === 'retrait' ? 'Retrait sur place' : 'Livraison à domicile'; ?></span>
                    </div>
                    <?php if ($commande['date_livraison_souhaitee']): ?>
                        <div class="info-row">
                            <span><strong>Date de livraison souhaitée:</strong></span>
                            <span><?php echo date('d/m/Y', strtotime($commande['date_livraison_souhaitee'])); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="info-row total">
                        <span><strong>Total:</strong></span>
                        <span><?php echo formatPrix($commande['montant_total']); ?></span>
                    </div>
                </div>
                
                <div class="info-card">
                    <h3>Détails de la commande</h3>
                    <div class="order-items">
                        <?php foreach ($commande_details as $item): ?>
                            <div class="order-item">
                                <div class="item-details">
                                    <strong><?php echo htmlspecialchars($item['nom']); ?></strong>
                                    <p><?php echo htmlspecialchars($item['nom_ferme']); ?></p>
                                    <span><?php echo $item['quantite']; ?> × <?php echo formatPrix($item['prix_unitaire']); ?></span>
                                </div>
                                <div class="item-total">
                                    <?php echo formatPrix($item['total_ligne']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <?php if ($commande['adresse_livraison']): ?>
                    <div class="info-card">
                        <h3>Adresse de livraison</h3>
                        <p><?php echo nl2br(htmlspecialchars($commande['adresse_livraison'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($commande['instructions_livraison']): ?>
                    <div class="info-card">
                        <h3>Instructions de livraison</h3>
                        <p><?php echo nl2br(htmlspecialchars($commande['instructions_livraison'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="next-steps">
                <h3>Prochaines étapes</h3>
                <div class="steps-timeline">
                    <div class="step completed">
                        <div class="step-icon">1</div>
                        <div class="step-content">
                            <strong>Commande confirmée</strong>
                            <p>Votre commande a été enregistrée</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-icon">2</div>
                        <div class="step-content">
                            <strong>Préparation</strong>
                            <p>Les agriculteurs préparent vos produits</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-icon">3</div>
                        <div class="step-content">
                            <strong>Livraison</strong>
                            <p>Vos produits sont livrés ou prêts pour retrait</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="action-buttons">
                <a href="index.php" class="btn-primary">Continuer mes achats</a>
                <a href="client_dashboard.php" class="btn-secondary">Voir mes commandes</a>
            </div>
        </div>
    </main>

    <style>
        .confirmation-container {
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
        }

        .success-icon {
            margin-bottom: 2rem;
        }

        .checkmark-circle {
            width: 80px;
            height: 80px;
            margin: 0 auto;
            background: #28a745;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .checkmark {
            width: 25px;
            height: 45px;
            border: solid white;
            border-width: 0 4px 4px 0;
            transform: rotate(45deg);
            margin-left: -8px;
        }

        h1 {
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .confirmation-message {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .order-info {
            text-align: left;
            margin-bottom: 2rem;
        }

        .info-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }

        .info-card h3 {
            margin: 0 0 1rem;
            color: var(--dark);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-row.total {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
            padding-top: 1rem;
            border-top: 2px solid #eee;
            margin-top: 0.5rem;
        }

        .status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-en_attente { background: #fff3cd; color: #856404; }

        .order-items {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: var(--radius);
        }

        .item-details strong {
            display: block;
            margin-bottom: 0.25rem;
        }

        .item-details p {
            margin: 0 0 0.25rem;
            color: #666;
            font-size: 0.9rem;
        }

        .item-details span {
            color: #999;
            font-size: 0.85rem;
        }

        .item-total {
            font-weight: 600;
            color: var(--primary);
        }

        .next-steps {
            text-align: left;
            margin-bottom: 2rem;
        }

        .next-steps h3 {
            margin-bottom: 1.5rem;
            color: var(--dark);
        }

        .steps-timeline {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .step {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .step-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            flex-shrink: 0;
        }

        .step.completed .step-icon {
            background: var(--primary);
            color: white;
        }

        .step-content strong {
            display: block;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }

        .step-content p {
            margin: 0;
            color: #666;
            font-size: 0.9rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary, .btn-secondary {
            padding: 1rem 2rem;
            border: none;
            border-radius: var(--radius);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .btn-secondary {
            background: #f8f9fa;
            color: var(--dark);
            border: 2px solid #e0e0e0;
        }

        .btn-secondary:hover {
            background: #e9ecef;
        }

        @media (max-width: 768px) {
            .confirmation-container {
                padding: 1rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-primary, .btn-secondary {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</body>
</html>
