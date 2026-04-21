<?php
session_start();
include('config.php');
include('fonctions.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: login.php");
    exit();
}

$nom = $_SESSION['nom'] ?? 'Client';
$client_id = $_SESSION['user_id'];

// Récupérer les informations du client
$client_info = [];
$mes_commandes = [];
$mes_favoris = [];
$panier_items = [];
$suggestions = [];

if ($pdo) {
    // Récupérer les infos du client
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$client_id]);
    $client_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les commandes du client
    $stmt = $pdo->prepare("SELECT c.*, COUNT(cd.id) as nb_produits FROM commandes c LEFT JOIN commande_details cd ON c.id = cd.commande_id WHERE c.client_id = ? GROUP BY c.id ORDER BY c.created_at DESC LIMIT 10");
    $stmt->execute([$client_id]);
    $mes_commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les favoris du client
    $stmt = $pdo->prepare("SELECT f.*, p.nom as produit_nom, p.prix_unitaire, p.image_url, a.nom_ferme, u.nom as agriculteur_nom 
                          FROM favoris f 
                          JOIN produits p ON f.produit_id = p.id 
                          JOIN agriculteurs a ON p.agriculteur_id = a.id 
                          JOIN utilisateurs u ON a.utilisateur_id = u.id 
                          WHERE f.client_id = ? ORDER BY f.created_at DESC");
    $stmt->execute([$client_id]);
    $mes_favoris = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer le panier
    $panier_items = getPanier($pdo, $client_id);
    
    // Suggestions de produits (produits populaires)
    $stmt = $pdo->prepare("SELECT p.*, a.nom_ferme, c.nom as categorie_nom 
                          FROM produits p 
                          JOIN agriculteurs a ON p.agriculteur_id = a.id 
                          JOIN categories c ON p.categorie_id = c.id 
                          WHERE p.statut = 'disponible' AND p.stock_disponible > 0 
                          ORDER BY p.created_at DESC LIMIT 6");
    $stmt->execute();
    $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Traitement des actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter_favori':
                $produit_id = intval($_POST['produit_id']);
                $stmt = $pdo->prepare("INSERT IGNORE INTO favoris (client_id, produit_id) VALUES (?, ?)");
                if ($stmt->execute([$client_id, $produit_id])) {
                    $message = 'Produit ajouté aux favoris!';
                    header("Location: client_dashboard_new.php?success=1");
                    exit();
                }
                break;
                
            case 'supprimer_favori':
                $produit_id = intval($_POST['produit_id']);
                $stmt = $pdo->prepare("DELETE FROM favoris WHERE client_id = ? AND produit_id = ?");
                if ($stmt->execute([$client_id, $produit_id])) {
                    $message = 'Produit retiré des favoris!';
                }
                break;
                
            case 'annuler_commande':
                $commande_id = intval($_POST['commande_id']);
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'annulee' WHERE id = ? AND client_id = ? AND statut = 'en_attente'");
                if ($stmt->execute([$commande_id, $client_id])) {
                    $message = 'Commande annulée avec succès!';
                }
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Client | AgriVente</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'DM Sans', 'Segoe UI', sans-serif; background: #f8f9fa; }
        .dashboard-container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header-section { background: white; border-radius: 16px; padding: 30px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2rem; font-weight: 700; color: #667eea; margin-bottom: 5px; }
        .stat-label { color: #666; font-size: 0.9rem; }
        .section-card { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .section-title { font-size: 1.3rem; font-weight: 600; margin-bottom: 20px; color: #333; }
        .nav-tabs { display: flex; gap: 10px; margin-bottom: 25px; border-bottom: 2px solid #eee; flex-wrap: wrap; }
        .tab-btn { padding: 12px 20px; background: none; border: none; font-weight: 600; color: #666; cursor: pointer; border-bottom: 3px solid transparent; }
        .tab-btn.active { color: #667eea; border-bottom-color: #667eea; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .panier-item { display: flex; align-items: center; gap: 15px; padding: 15px; border: 1px solid #eee; border-radius: 8px; margin-bottom: 10px; }
        .panier-item img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
        .panier-info { flex: 1; }
        .panier-price { font-weight: 600; color: #667eea; }
        .commande-card { border: 1px solid #eee; border-radius: 12px; padding: 20px; margin-bottom: 15px; }
        .commande-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .statut-badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .statut-en_attente { background: #fff3cd; color: #856404; }
        .statut-confirmee { background: #d1ecf1; color: #0c5460; }
        .statut-prete { background: #d4edda; color: #155724; }
        .statut-livree { background: #cce5ff; color: #004085; }
        .statut-annulee { background: #f8d7da; color: #721c24; }
        .favori-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }
        .favori-card { border: 1px solid #eee; border-radius: 12px; padding: 15px; text-align: center; }
        .favori-card img { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; }
        .suggestion-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .suggestion-card { border: 1px solid #eee; border-radius: 12px; padding: 15px; }
        .suggestion-card img { width: 100%; height: 150px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; display: inline-block; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-outline { background: white; border: 2px solid #667eea; color: #667eea; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .success-message { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .empty-state { text-align: center; padding: 40px; color: #666; }
        .etape-livraison { display: flex; justify-content: space-between; margin: 20px 0; }
        .etape { text-align: center; flex: 1; }
        .etape-number { width: 30px; height: 30px; border-radius: 50%; background: #e0e0e0; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: 600; }
        .etape.active .etape-number { background: #667eea; color: white; }
        .etape.completed .etape-number { background: #28a745; color: white; }
        .etape-label { font-size: 12px; color: #666; }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🌿 Agri<span>Vente</span></div>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="panier.php">🛒 Panier (<?php echo count($panier_items); ?>)</a></li>
                <li><a href="client_dashboard_new.php">Mon Dashboard</a></li>
                <li><a href="logout.php" class="btn-login">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="dashboard-container">
        <div class="header-section">
            <h1>🛒 Dashboard de <?php echo htmlspecialchars($nom); ?></h1>
            <p style="color: #666; margin-top: 10px;">Gérez vos commandes et découvrez les meilleurs produits locaux</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="success-message">✅ Opération réalisée avec succès!</div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($mes_commandes); ?></div>
                <div class="stat-label">Commandes passées</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($mes_favoris); ?></div>
                <div class="stat-label">Favoris</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($panier_items); ?></div>
                <div class="stat-label">Articles dans le panier</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo formatPrix(getPanierTotal($pdo, $client_id)); ?></div>
                <div class="stat-label">Total panier</div>
            </div>
        </div>

        <div class="nav-tabs">
            <button class="tab-btn active" onclick="showTab('commandes')">📦 Mes Commandes</button>
            <button class="tab-btn" onclick="showTab('panier')">🛒 Mon Panier</button>
            <button class="tab-btn" onclick="showTab('favoris')">❤️ Mes Favoris</button>
            <button class="tab-btn" onclick="showTab('suggestions')">💡 Suggestions</button>
            <button class="tab-btn" onclick="showTab('profil')">⚙️ Mon Profil</button>
        </div>

        <div id="commandes" class="tab-content active">
            <div class="section-card">
                <h2 class="section-title">📦 Historique des Commandes</h2>
                <?php if (empty($mes_commandes)): ?>
                    <div class="empty-state">
                        <p>📦 Vous n'avez pas encore passé de commande.</p>
                        <p style="margin-top: 10px;"><a href="index.php" class="btn btn-primary">Découvrir les produits</a></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($mes_commandes as $commande): ?>
                        <div class="commande-card">
                            <div class="commande-header">
                                <div>
                                    <strong>Commande #<?php echo $commande['id']; ?></strong>
                                    <span style="margin-left: 15px; color: #666;"><?php echo date('d/m/Y', strtotime($commande['created_at'])); ?></span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="statut-badge statut-<?php echo $commande['statut']; ?>">
                                        <?php 
                                        $statuts = [
                                            'en_attente' => 'En attente',
                                            'confirmee' => 'Confirmée', 
                                            'preparation' => 'En préparation',
                                            'prete' => 'Prête',
                                            'livree' => 'Livrée',
                                            'annulee' => 'Annulée'
                                        ];
                                        echo $statuts[$commande['statut']] ?? $commande['statut'];
                                        ?>
                                    </span>
                                    <strong><?php echo formatPrix($commande['montant_total']); ?></strong>
                                </div>
                            </div>
                            
                            <div class="etape-livraison">
                                <div class="etape <?php echo in_array($commande['statut'], ['en_attente', 'confirmee', 'preparation', 'prete', 'livree']) ? 'completed' : ''; ?>">
                                    <div class="etape-number">✓</div>
                                    <div class="etape-label">Commande</div>
                                </div>
                                <div class="etape <?php echo in_array($commande['statut'], ['confirmee', 'preparation', 'prete', 'livree']) ? 'completed' : ''; ?>">
                                    <div class="etape-number">✓</div>
                                    <div class="etape-label">Confirmée</div>
                                </div>
                                <div class="etape <?php echo in_array($commande['statut'], ['preparation', 'prete', 'livree']) ? 'completed' : ''; ?>">
                                    <div class="etape-number">✓</div>
                                    <div class="etape-label">Préparation</div>
                                </div>
                                <div class="etape <?php echo in_array($commande['statut'], ['prete', 'livree']) ? 'completed' : ''; ?>">
                                    <div class="etape-number">✓</div>
                                    <div class="etape-label">Prête</div>
                                </div>
                                <div class="etape <?php echo $commande['statut'] === 'livree' ? 'completed' : ''; ?>">
                                    <div class="etape-number">✓</div>
                                    <div class="etape-label">Livrée</div>
                                </div>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span><?php echo $commande['nb_produits']; ?> produit(s) • <?php echo $commande['methode_livraison'] === 'retrait' ? 'Retrait sur place' : 'Livraison à domicile'; ?></span>
                                <?php if ($commande['statut'] === 'en_attente'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Annuler cette commande?');">
                                        <input type="hidden" name="action" value="annuler_commande">
                                        <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div id="panier" class="tab-content">
            <div class="section-card">
                <h2 class="section-title">🛒 Mon Panier</h2>
                <?php if (empty($panier_items)): ?>
                    <div class="empty-state">
                        <p>🛒 Votre panier est vide.</p>
                        <p style="margin-top: 10px;"><a href="index.php" class="btn btn-primary">Découvrir les produits</a></p>
                    </div>
                <?php else: ?>
                    <?php 
                    $total = 0;
                    foreach ($panier_items as $item): 
                        $total += $item['quantite'] * $item['prix_unitaire'];
                    ?>
                        <div class="panier-item">
                            <?php if ($item['image_url']): ?>
                                <img src="<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['nom']); ?>">
                            <?php endif; ?>
                            <div class="panier-info">
                                <h4><?php echo htmlspecialchars($item['nom']); ?></h4>
                                <p style="color: #666; font-size: 14px;"><?php echo htmlspecialchars($item['nom_ferme']); ?></p>
                                <p>Quantité: <?php echo $item['quantite']; ?> <?php echo htmlspecialchars($item['unite'] ?? ''); ?></p>
                            </div>
                            <div class="panier-price">
                                <?php echo formatPrix($item['prix_unitaire']); ?> / <?php echo htmlspecialchars($item['unite'] ?? ''); ?><br>
                                <strong><?php echo formatPrix($item['quantite'] * $item['prix_unitaire']); ?></strong>
                            </div>
                            <form method="POST" action="ajax_remove_panier.php" style="display: inline;">
                                <input type="hidden" name="produit_id" value="<?php echo $item['produit_id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    
                    <div style="border-top: 2px solid #eee; padding-top: 20px; margin-top: 20px; text-align: right;">
                        <h3>Total: <?php echo formatPrix($total); ?></h3>
                        <a href="checkout.php" class="btn btn-primary" style="margin-top: 10px;">Valider la commande</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="favoris" class="tab-content">
            <div class="section-card">
                <h2 class="section-title">❤️ Mes Favoris</h2>
                <?php if (empty($mes_favoris)): ?>
                    <div class="empty-state">
                        <p>❤️ Vous n'avez pas encore de favoris.</p>
                        <p style="margin-top: 10px;"><a href="index.php" class="btn btn-primary">Découvrir les produits</a></p>
                    </div>
                <?php else: ?>
                    <div class="favori-grid">
                        <?php foreach ($mes_favoris as $favori): ?>
                            <div class="favori-card">
                                <?php if ($favori['image_url']): ?>
                                    <img src="<?php echo $favori['image_url']; ?>" alt="<?php echo htmlspecialchars($favori['produit_nom']); ?>">
                                <?php endif; ?>
                                <h4><?php echo htmlspecialchars($favori['produit_nom']); ?></h4>
                                <p style="color: #666; font-size: 14px;"><?php echo htmlspecialchars($favori['nom_ferme']); ?></p>
                                <p style="color: #667eea; font-weight: 600;"><?php echo formatPrix($favori['prix_unitaire']); ?></p>
                                <form method="POST" style="margin-top: 10px;">
                                    <input type="hidden" name="action" value="supprimer_favori">
                                    <input type="hidden" name="produit_id" value="<?php echo $favori['produit_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Retirer</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="suggestions" class="tab-content">
            <div class="section-card">
                <h2 class="section-title">💡 Suggestions pour vous</h2>
                <div class="suggestion-grid">
                    <?php foreach ($suggestions as $produit): ?>
                        <div class="suggestion-card">
                            <?php if ($produit['image_url']): ?>
                                <img src="<?php echo $produit['image_url']; ?>" alt="<?php echo htmlspecialchars($produit['nom']); ?>">
                            <?php endif; ?>
                            <h4><?php echo htmlspecialchars($produit['nom']); ?></h4>
                            <p style="color: #666; font-size: 14px;"><?php echo htmlspecialchars($produit['nom_ferme']); ?></p>
                            <p style="color: #667eea; font-weight: 600;"><?php echo formatPrix($produit['prix_unitaire']); ?></p>
                            <div style="display: flex; gap: 10px; margin-top: 10px;">
                                <form method="POST" action="ajax_add_panier.php" style="flex: 1;">
                                    <input type="hidden" name="produit_id" value="<?php echo $produit['id']; ?>">
                                    <input type="hidden" name="quantite" value="1">
                                    <button type="submit" class="btn btn-primary btn-sm" style="width: 100%;">🛒 Ajouter</button>
                                </form>
                                <form method="POST" style="flex: 1;">
                                    <input type="hidden" name="action" value="ajouter_favori">
                                    <input type="hidden" name="produit_id" value="<?php echo $produit['id']; ?>">
                                    <button type="submit" class="btn btn-outline btn-sm" style="width: 100%;">❤️</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div id="profil" class="tab-content">
            <div class="section-card">
                <h2 class="section-title">⚙️ Mon Profil</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <div>
                        <h4>Informations personnelles</h4>
                        <p><strong>Nom:</strong> <?php echo htmlspecialchars($client_info['nom'] ?? ''); ?></p>
                        <p><strong>Prénom:</strong> <?php echo htmlspecialchars($client_info['prenom'] ?? ''); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($client_info['email'] ?? ''); ?></p>
                        <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($client_info['telephone'] ?? ''); ?></p>
                        <p><strong>Adresse:</strong> <?php echo htmlspecialchars($client_info['adresse'] ?? 'Non renseignée'); ?></p>
                    </div>
                    <div>
                        <h4>Préférences</h4>
                        <p><strong>Produits bio préférés:</strong> 🌿 Oui</p>
                        <p><strong>Type de livraison:</strong> Retrait sur place</p>
                        <p><strong>Notifications:</strong> Activées</p>
                        <p><strong>Compte créé le:</strong> <?php echo date('d/m/Y', strtotime($client_info['created_at'] ?? 'now')); ?></p>
                    </div>
                </div>
                <div style="margin-top: 30px;">
                    <a href="#" class="btn btn-primary">📝 Modifier mes informations</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
