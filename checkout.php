<?php 
session_start();
include('config.php'); 
include('fonctions.php');

redirectIfNotLoggedIn();

$panier_items = [];
$total_panier = 0;

if ($pdo) {
    $panier_items = getPanier($pdo, $_SESSION['user_id']);
    $total_panier = getPanierTotal($pdo, $_SESSION['user_id']);
    
    if (empty($panier_items)) {
        header('Location: panier.php');
        exit();
    }
}

// Traitement du formulaire de commande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $methode_livraison = $_POST['methode_livraison'] ?? 'retrait';
    $adresse_livraison = $_POST['adresse_livraison'] ?? '';
    $date_livraison_souhaitee = $_POST['date_livraison_souhaitee'] ?? '';
    $instructions_livraison = $_POST['instructions_livraison'] ?? '';
    $methode_paiement = $_POST['methode_paiement'] ?? '';
    
    // Générer une référence de commande unique
    $reference = 'CMD-' . date('Y') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    try {
        $pdo->beginTransaction();
        
        // Insérer la commande
        $stmt = $pdo->prepare("
            INSERT INTO commandes (client_id, reference, montant_total, methode_livraison, adresse_livraison, 
                                  frais_livraison, date_livraison_souhaitee, instructions_livraison) 
            VALUES (:client_id, :reference, :montant_total, :methode_livraison, :adresse_livraison, 
                   0, :date_livraison_souhaitee, :instructions_livraison)
        ");
        
        $stmt->bindParam(':client_id', $_SESSION['user_id']);
        $stmt->bindParam(':reference', $reference);
        $stmt->bindParam(':montant_total', $total_panier);
        $stmt->bindParam(':methode_livraison', $methode_livraison);
        $stmt->bindParam(':adresse_livraison', $adresse_livraison);
        $stmt->bindParam(':date_livraison_souhaitee', $date_livraison_souhaitee);
        $stmt->bindParam(':instructions_livraison', $instructions_livraison);
        $stmt->execute();
        
        $commande_id = $pdo->lastInsertId();
        
        // Insérer les détails de commande
        foreach ($panier_items as $item) {
            $stmt = $pdo->prepare("
                INSERT INTO commande_details (commande_id, produit_id, quantite, prix_unitaire, total_ligne) 
                VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire, :total_ligne)
            ");
            
            $total_ligne = $item['quantite'] * $item['prix_unitaire'];
            $stmt->bindParam(':commande_id', $commande_id);
            $stmt->bindParam(':produit_id', $item['produit_id']);
            $stmt->bindParam(':quantite', $item['quantite']);
            $stmt->bindParam(':prix_unitaire', $item['prix_unitaire']);
            $stmt->bindParam(':total_ligne', $total_ligne);
            $stmt->execute();
            
            // Mettre à jour le stock
            $stmt = $pdo->prepare("
                UPDATE produits SET stock_disponible = stock_disponible - :quantite 
                WHERE id = :produit_id
            ");
            $stmt->bindParam(':quantite', $item['quantite']);
            $stmt->bindParam(':produit_id', $item['produit_id']);
            $stmt->execute();
        }
        
        // Vider le panier
        $stmt = $pdo->prepare("DELETE FROM panier WHERE client_id = :client_id");
        $stmt->bindParam(':client_id', $_SESSION['user_id']);
        $stmt->execute();
        
        $pdo->commit();
        
        // Rediriger vers la page de confirmation
        header('Location: commande_confirmation.php?id=' . $commande_id);
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Une erreur est survenue lors de la commande. Veuillez réessayer.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finaliser la commande | AgriVente</title>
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

    <main style="padding: 2rem 5%; max-width: 1200px; margin: 0 auto;">
        <h1>Finaliser ma commande</h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" class="checkout-form">
            <div class="checkout-container">
                <!-- Récapitulatif de la commande -->
                <div class="order-summary">
                    <h3>Récapitulatif de la commande</h3>
                    <div class="summary-items">
                        <?php foreach ($panier_items as $item): ?>
                            <div class="summary-item">
                                <div class="item-info">
                                    <strong><?php echo htmlspecialchars($item['nom']); ?></strong>
                                    <p><?php echo htmlspecialchars($item['nom_ferme']); ?></p>
                                    <span><?php echo $item['quantite']; ?> × <?php echo formatPrix($item['prix_unitaire']); ?></span>
                                </div>
                                <div class="item-total">
                                    <?php echo formatPrix($item['quantite'] * $item['prix_unitaire']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="total-line">
                            <span>Sous-total:</span>
                            <span><?php echo formatPrix($total_panier); ?></span>
                        </div>
                        <div class="total-line">
                            <span>Frais de livraison:</span>
                            <span>Gratuit</span>
                        </div>
                        <div class="total-final">
                            <span>Total:</span>
                            <span><?php echo formatPrix($total_panier); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Informations de livraison -->
                <div class="delivery-info">
                    <h3>Informations de livraison</h3>
                    
                    <div class="form-group">
                        <label>Mode de livraison:</label>
                        <div class="radio-group">
                            <label class="radio-option">
                                <input type="radio" name="methode_livraison" value="retrait" checked onchange="toggleDeliveryAddress()">
                                <span>Retrait sur place</span>
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="methode_livraison" value="livraison" onchange="toggleDeliveryAddress()">
                                <span>Livraison à domicile</span>
                            </label>
                        </div>
                    </div>
                    
                    <div id="address-section" style="display: none;">
                        <div class="form-group">
                            <label for="adresse_livraison">Adresse de livraison:</label>
                            <textarea name="adresse_livraison" id="adresse_livraison" rows="3" placeholder="Entrez votre adresse complète"></textarea>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_livraison_souhaitee">Date de livraison souhaitée:</label>
                        <input type="date" name="date_livraison_souhaitee" id="date_livraison_souhaitee" min="<?php echo date('Y-m-d', strtotime('+2 days')); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="instructions_livraison">Instructions particulières:</label>
                        <textarea name="instructions_livraison" id="instructions_livraison" rows="2" placeholder="Instructions pour la livraison (optionnel)"></textarea>
                    </div>
                </div>
                
                <!-- Méthode de paiement -->
                <div class="payment-info">
                    <h3>Méthode de paiement</h3>
                    <div class="payment-methods">
                        <label class="payment-option">
                            <input type="radio" name="methode_paiement" value="orange_money" checked>
                            <span class="payment-icon">Orange Money</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="methode_paiement" value="wave">
                            <span class="payment-icon">Wave</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="methode_paiement" value="especes">
                            <span class="payment-icon">Espèces (à la livraison)</span>
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="checkout-actions">
                <a href="panier.php" class="btn-back">Retour au panier</a>
                <button type="submit" class="btn-confirm">Confirmer la commande</button>
            </div>
        </form>
    </main>

    <style>
        .checkout-form {
            max-width: 1000px;
            margin: 0 auto;
        }

        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .order-summary, .delivery-info, .payment-info {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .order-summary {
            grid-row: span 2;
        }

        .order-summary h3, .delivery-info h3, .payment-info h3 {
            margin: 0 0 1.5rem;
            color: var(--dark);
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .item-info strong {
            display: block;
            margin-bottom: 0.25rem;
        }

        .item-info p {
            margin: 0 0 0.25rem;
            color: #666;
            font-size: 0.9rem;
        }

        .item-info span {
            color: #999;
            font-size: 0.85rem;
        }

        .item-total {
            font-weight: 600;
            color: var(--primary);
        }

        .summary-totals {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 2px solid #eee;
        }

        .total-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            color: #666;
        }

        .total-final {
            display: flex;
            justify-content: space-between;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group input, .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: var(--radius);
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
        }

        .radio-group, .payment-methods {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .radio-option, .payment-option {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            padding: 0.75rem;
            border: 2px solid #e0e0e0;
            border-radius: var(--radius);
            transition: all 0.2s;
        }

        .radio-option:hover, .payment-option:hover {
            border-color: var(--primary);
            background: #f8f9fa;
        }

        .radio-option input[type="radio"], .payment-option input[type="radio"] {
            width: auto;
        }

        .checkout-actions {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
        }

        .btn-back, .btn-confirm {
            padding: 1rem 2rem;
            border: none;
            border-radius: var(--radius);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s;
        }

        .btn-back {
            background: #f8f9fa;
            color: var(--dark);
            border: 2px solid #e0e0e0;
        }

        .btn-back:hover {
            background: #e9ecef;
        }

        .btn-confirm {
            background: var(--primary);
            color: white;
        }

        .btn-confirm:hover {
            background: var(--primary-dark);
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }

            .order-summary {
                grid-row: auto;
            }

            .checkout-actions {
                flex-direction: column;
            }

            .btn-back, .btn-confirm {
                width: 100%;
            }
        }
    </style>

    <script>
        function toggleDeliveryAddress() {
            const deliveryRadio = document.querySelector('input[name="methode_livraison"][value="livraison"]');
            const addressSection = document.getElementById('address-section');
            
            addressSection.style.display = deliveryRadio.checked ? 'block' : 'none';
        }

        // Set minimum date to tomorrow
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.getElementById('date_livraison_souhaitee');
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 2);
            dateInput.min = tomorrow.toISOString().split('T')[0];
        });
    </script>
</body>
</html>
