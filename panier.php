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
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier | AgriVente</title>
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
                <li><a href="panier.php" class="btn-panier">Panier (<?php echo count($panier_items); ?>)</a></li>
                <li><a href="<?php echo getUserRole() === 'admin' ? 'admin_dashboard.php' : (getUserRole() === 'agriculteur' ? 'agriculteur_dashboard.php' : 'client_dashboard.php'); ?>">Mon compte</a></li>
                <li><a href="logout.php" class="btn-login">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <main style="padding: 2rem 5%; max-width: 1200px; margin: 0 auto;">
        <h1>Mon panier</h1>
        
        <?php if (empty($panier_items)): ?>
            <div class="empty-cart">
                <div style="text-align: center; padding: 3rem; background: white; border-radius: var(--radius); box-shadow: var(--shadow);">
                    <h2> Votre panier est vide</h2>
                    <p>Découvrez nos produits frais de saison !</p>
                    <a href="index.php#produits" class="btn-continue">Continuer mes achats</a>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items">
                    <?php foreach ($panier_items as $item): ?>
                        <div class="cart-item" data-item-id="<?php echo $item['id']; ?>">
                            <img src="<?php echo $item['image_url'] ?: 'https://images.pexels.com/photos/1327838/pexels-photo-1327838.jpeg?auto=compress&w=100'; ?>" alt="<?php echo htmlspecialchars($item['nom']); ?>">
                            <div class="item-details">
                                <h3><?php echo htmlspecialchars($item['nom']); ?></h3>
                                <p class="ferme">Producteur: <?php echo htmlspecialchars($item['nom_ferme']); ?></p>
                                <p class="price-unit"><?php echo formatPrix($item['prix_unitaire']); ?> / unité</p>
                            </div>
                            <div class="item-quantity">
                                <div class="quantity-controls">
                                    <button onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                                    <span class="quantity"><?php echo $item['quantite']; ?></span>
                                    <button onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                                </div>
                                <p class="item-total"><?php echo formatPrix($item['quantite'] * $item['prix_unitaire']); ?></p>
                            </div>
                            <button class="remove-item" onclick="removeItem(<?php echo $item['id']; ?>)">×</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-card">
                        <h3>Récapitulatif</h3>
                        <div class="summary-line">
                            <span>Sous-total:</span>
                            <span><?php echo formatPrix($total_panier); ?></span>
                        </div>
                        <div class="summary-line">
                            <span>Frais de livraison:</span>
                            <span>Gratuit</span>
                        </div>
                        <div class="summary-total">
                            <span>Total:</span>
                            <span><?php echo formatPrix($total_panier); ?></span>
                        </div>
                        <button class="btn-checkout" onclick="proceedToCheckout()">Commander</button>
                        <a href="index.php#produits" class="btn-continue">Continuer mes achats</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <p>© <?php echo date('Y'); ?> AgriVente</p>
    </footer>

    <style>
        .cart-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
            margin-top: 2rem;
        }

        .cart-items {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 80px 1fr auto auto;
            gap: 1rem;
            align-items: center;
            background: white;
            padding: 1rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            position: relative;
        }

        .cart-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-details h3 {
            margin: 0 0 0.5rem;
            font-size: 1.1rem;
        }

        .ferme {
            color: var(--secondary);
            font-size: 0.9rem;
            margin: 0.25rem 0 !important;
        }

        .price-unit {
            color: #666;
            font-size: 0.9rem;
            margin: 0 !important;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .quantity-controls button {
            width: 30px;
            height: 30px;
            border: 2px solid var(--primary);
            background: white;
            color: var(--primary);
            border-radius: 50%;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s;
        }

        .quantity-controls button:hover {
            background: var(--primary);
            color: white;
        }

        .quantity {
            min-width: 30px;
            text-align: center;
            font-weight: 600;
        }

        .item-total {
            font-weight: 600;
            color: var(--primary);
            margin: 0 !important;
        }

        .remove-item {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 30px;
            height: 30px;
            border: none;
            background: #ff4444;
            color: white;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            line-height: 1;
            transition: background 0.2s;
        }

        .remove-item:hover {
            background: #cc0000;
        }

        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            position: sticky;
            top: 100px;
        }

        .summary-card h3 {
            margin: 0 0 1.5rem;
            color: var(--dark);
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            color: #666;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
            margin: 1.5rem 0;
            padding-top: 1rem;
            border-top: 2px solid #eee;
        }

        .btn-checkout {
            width: 100%;
            padding: 1rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 1rem;
            transition: background 0.2s;
        }

        .btn-checkout:hover {
            background: var(--primary-dark);
        }

        .btn-continue {
            display: block;
            width: 100%;
            padding: 0.8rem;
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
            border-radius: var(--radius);
            text-align: center;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-continue:hover {
            background: var(--primary);
            color: white;
        }

        @media (max-width: 768px) {
            .cart-container {
                grid-template-columns: 1fr;
            }

            .cart-item {
                grid-template-columns: 60px 1fr;
                gap: 0.75rem;
            }

            .cart-item img {
                width: 60px;
                height: 60px;
            }

            .item-quantity {
                grid-column: 1 / -1;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .summary-card {
                position: static;
            }
        }
    </style>

    <script>
        function updateQuantity(itemId, change) {
            const itemElement = document.querySelector(`[data-item-id="${itemId}"]`);
            const quantityElement = itemElement.querySelector('.quantity');
            const currentQuantity = parseFloat(quantityElement.textContent);
            const newQuantity = currentQuantity + change;

            if (newQuantity <= 0) {
                removeItem(itemId);
                return;
            }

            fetch('ajax_update_panier.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'item_id=' + itemId + '&quantite=' + newQuantity
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    quantityElement.textContent = newQuantity;
                    location.reload();
                } else {
                    alert(data.message || 'Erreur lors de la mise à jour');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur technique, veuillez réessayer');
            });
        }

        function removeItem(itemId) {
            if (!confirm('Supprimer cet article du panier ?')) return;

            fetch('ajax_remove_panier.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'item_id=' + itemId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Erreur lors de la suppression');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur technique, veuillez réessayer');
            });
        }

        function proceedToCheckout() {
            window.location.href = 'checkout.php';
        }
    </script>
</body>
</html>
