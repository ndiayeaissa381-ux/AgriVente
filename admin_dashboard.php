<?php
session_start();
include('config.php');
include('fonctions.php');

redirectIfNotAdmin();

$nom = $_SESSION['nom'] ?? $_SESSION['prenom'] ?? 'Administrateur';

// Statistiques
$stats = [];
$recent_orders = [];
$recent_users = [];
$recent_products = [];

if ($pdo) {
    // Statistiques générales
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) as count FROM utilisateurs")->fetch(PDO::FETCH_ASSOC)['count'];
    $stats['total_agriculteurs'] = $pdo->query("SELECT COUNT(*) as count FROM agriculteurs")->fetch(PDO::FETCH_ASSOC)['count'];
    $stats['total_clients'] = $pdo->query("SELECT COUNT(*) as count FROM utilisateurs WHERE role = 'client'")->fetch(PDO::FETCH_ASSOC)['count'];
    $stats['total_produits'] = $pdo->query("SELECT COUNT(*) as count FROM produits")->fetch(PDO::FETCH_ASSOC)['count'];
    $stats['total_commandes'] = $pdo->query("SELECT COUNT(*) as count FROM commandes")->fetch(PDO::FETCH_ASSOC)['count'];
    $stats['chiffre_affaires'] = $pdo->query("SELECT SUM(montant_total) as total FROM commandes WHERE statut = 'livree'")->fetch(PDO::FETCH_ASSOC)['total'] ?: 0;
    
    // Commandes récentes
    $stmt = $pdo->query("SELECT c.*, u.nom, u.prenom FROM commandes c JOIN utilisateurs u ON c.client_id = u.id ORDER BY c.created_at DESC LIMIT 5");
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Utilisateurs récents
    $stmt = $pdo->query("SELECT * FROM utilisateurs ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Produits récents
    $stmt = $pdo->query("SELECT p.*, a.nom_ferme FROM produits p JOIN agriculteurs a ON p.agriculteur_id = a.id ORDER BY p.created_at DESC LIMIT 5");
    $recent_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration | AgriVente</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'DM Sans', 'Segoe UI', sans-serif; } </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🌿 Espace <span>Admin</span></div>
            <ul>
                <li><a href="index.php">Site</a></li>
                <li><a href="admin_dashboard.php">Tableau de bord</a></li>
                <li><a href="admin_users.php">Utilisateurs</a></li>
                <li><a href="admin_products.php">Produits</a></li>
                <li><a href="admin_orders.php">Commandes</a></li>
                <li><a href="logout.php" class="btn-login">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <main style="padding: 2rem 5%; max-width: 1400px; margin: 0 auto;">
        <div class="admin-header">
            <h2>Bienvenue, <?php echo htmlspecialchars($nom); ?> ! ⚙️</h2>
            <p class="admin-subtitle">Panneau de contrôle de la plateforme AgriVente</p>
        </div>
        
        <!-- Statistiques -->
        <section class="stats-section">
            <h3>📊 Vue d'ensemble</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h4><?php echo $stats['total_users']; ?></h4>
                        <p>Utilisateurs totaux</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🌾</div>
                    <div class="stat-content">
                        <h4><?php echo $stats['total_agriculteurs']; ?></h4>
                        <p>Agriculteurs</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🛒</div>
                    <div class="stat-content">
                        <h4><?php echo $stats['total_clients']; ?></h4>
                        <p>Clients</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🥬</div>
                    <div class="stat-content">
                        <h4><?php echo $stats['total_produits']; ?></h4>
                        <p>Produits</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-content">
                        <h4><?php echo $stats['total_commandes']; ?></h4>
                        <p>Commandes</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <h4><?php echo formatPrix($stats['chiffre_affaires']); ?></h4>
                        <p>Chiffre d'affaires</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="dashboard-grid">
            <!-- Commandes récentes -->
            <div class="dashboard-card recent-orders">
                <h3>📦 Commandes récentes</h3>
                <div class="recent-list">
                    <?php if (!empty($recent_orders)): ?>
                        <?php foreach ($recent_orders as $order): ?>
                            <div class="recent-item">
                                <div class="item-info">
                                    <strong>Commande #<?php echo $order['id']; ?></strong>
                                    <p><?php echo htmlspecialchars($order['prenom'] . ' ' . $order['nom']); ?></p>
                                    <span class="status status-<?php echo $order['statut']; ?>"><?php echo ucfirst($order['statut']); ?></span>
                                </div>
                                <div class="item-amount">
                                    <strong><?php echo formatPrix($order['montant_total']); ?></strong>
                                    <small><?php echo date('d/m', strtotime($order['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Aucune commande récente</p>
                    <?php endif; ?>
                </div>
                <a href="admin_orders.php" class="view-all">Voir tout →</a>
            </div>

            <!-- Utilisateurs récents -->
            <div class="dashboard-card recent-users">
                <h3>👤 Utilisateurs récents</h3>
                <div class="recent-list">
                    <?php if (!empty($recent_users)): ?>
                        <?php foreach ($recent_users as $user): ?>
                            <div class="recent-item">
                                <div class="item-info">
                                    <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
                                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                                    <span class="role role-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                                </div>
                                <div class="item-date">
                                    <small><?php echo date('d/m', strtotime($user['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Aucun utilisateur récent</p>
                    <?php endif; ?>
                </div>
                <a href="admin_users.php" class="view-all">Voir tout →</a>
            </div>

            <!-- Produits récents -->
            <div class="dashboard-card recent-products">
                <h3>🥬 Produits récents</h3>
                <div class="recent-list">
                    <?php if (!empty($recent_products)): ?>
                        <?php foreach ($recent_products as $product): ?>
                            <div class="recent-item">
                                <div class="item-info">
                                    <strong><?php echo htmlspecialchars($product['nom']); ?></strong>
                                    <p><?php echo htmlspecialchars($product['nom_ferme']); ?></p>
                                    <span class="status status-<?php echo $product['statut']; ?>"><?php echo ucfirst($product['statut']); ?></span>
                                </div>
                                <div class="item-price">
                                    <strong><?php echo formatPrix($product['prix_unitaire']); ?></strong>
                                    <small><?php echo date('d/m', strtotime($product['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Aucun produit récent</p>
                    <?php endif; ?>
                </div>
                <a href="admin_products.php" class="view-all">Voir tout →</a>
            </div>

            <!-- Actions rapides -->
            <div class="dashboard-card quick-actions">
                <h3>⚡ Actions rapides</h3>
                <div class="actions-grid">
                    <a href="admin_add_user.php" class="action-btn">
                        <span class="action-icon">➕</span>
                        <span>Ajouter un utilisateur</span>
                    </a>
                    <a href="admin_add_category.php" class="action-btn">
                        <span class="action-icon">📁</span>
                        <span>Ajouter une catégorie</span>
                    </a>
                    <a href="admin_settings.php" class="action-btn">
                        <span class="action-icon">⚙️</span>
                        <span>Paramètres</span>
                    </a>
                    <a href="admin_reports.php" class="action-btn">
                        <span class="action-icon">📈</span>
                        <span>Rapports</span>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <style>
        .admin-header {
            margin-bottom: 2rem;
        }
        
        .admin-header h2 {
            margin: 0 0 0.5rem;
            color: var(--primary);
        }
        
        .admin-subtitle {
            color: #666;
            margin: 0;
            font-size: 1.1rem;
        }
        
        .stats-section {
            margin-bottom: 2rem;
        }
        
        .stats-section h3 {
            margin-bottom: 1.5rem;
            color: var(--dark);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        
        .stat-icon {
            font-size: 2rem;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
        }
        
        .stat-content h4 {
            margin: 0;
            font-size: 1.8rem;
            color: var(--primary);
        }
        
        .stat-content p {
            margin: 0.25rem 0 0;
            color: #666;
            font-weight: 500;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .dashboard-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .dashboard-card h3 {
            margin: 0 0 1.5rem;
            color: var(--dark);
            font-size: 1.2rem;
        }
        
        .recent-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .recent-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #eee;
            transition: background 0.2s;
        }
        
        .recent-item:hover {
            background: #f8f9fa;
        }
        
        .recent-item:last-child {
            border-bottom: none;
        }
        
        .item-info strong {
            display: block;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }
        
        .item-info p {
            margin: 0 0 0.5rem;
            color: #666;
            font-size: 0.9rem;
        }
        
        .item-amount, .item-price, .item-date {
            text-align: right;
        }
        
        .item-amount strong, .item-price strong {
            display: block;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .item-amount small, .item-price small, .item-date small {
            color: #999;
            font-size: 0.8rem;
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
        .status-confirmee { background: #d4edda; color: #155724; }
        .status-preparation { background: #cce5ff; color: #004085; }
        .status-prete { background: #e2e3e5; color: #383d41; }
        .status-livree { background: #d1ecf1; color: #0c5460; }
        .status-annulee { background: #f8d7da; color: #721c24; }
        .status-disponible { background: #d4edda; color: #155724; }
        .status-rupture { background: #f8d7da; color: #721c24; }
        .status-indisponible { background: #e2e3e5; color: #383d41; }
        
        .role {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-admin { background: #f8d7da; color: #721c24; }
        .role-agriculteur { background: #d4edda; color: #155724; }
        .role-client { background: #cce5ff; color: #004085; }
        
        .view-all {
            display: inline-block;
            margin-top: 1rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }
        
        .view-all:hover {
            color: var(--primary-dark);
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: var(--radius);
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .action-icon {
            font-size: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .recent-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .item-amount, .item-price, .item-date {
                text-align: left;
            }
        }
    </style>
</body>
</html>
