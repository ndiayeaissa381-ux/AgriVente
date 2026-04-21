<?php
session_start();
include('config.php');
include('fonctions.php');

redirectIfNotAdmin();

$users = [];
$message = '';

if ($pdo) {
    $stmt = $pdo->query("SELECT u.*, a.nom_ferme FROM utilisateurs u LEFT JOIN agriculteurs a ON u.id = a.utilisateur_id ORDER BY u.created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Gestion des actions
    if (isset($_POST['action'])) {
        $user_id = (int)$_POST['user_id'];
        
        if ($_POST['action'] === 'toggle_status') {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET is_active = NOT is_active WHERE id = :id");
            $stmt->bindParam(':id', $user_id);
            if ($stmt->execute()) {
                $message = 'Statut utilisateur mis à jour avec succès';
                header('Location: admin_users.php?message=' . urlencode($message));
                exit();
            }
        }
        
        if ($_POST['action'] === 'delete_user') {
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :id AND role != 'admin'");
            $stmt->bindParam(':id', $user_id);
            if ($stmt->execute()) {
                $message = 'Utilisateur supprimé avec succès';
                header('Location: admin_users.php?message=' . urlencode($message));
                exit();
            }
        }
    }
}

if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs | AgriVente</title>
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
        <div class="page-header">
            <h2>Utilisateurs</h2>
            <a href="admin_add_user.php" class="btn-primary">+ Ajouter un utilisateur</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="users-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Rôle</th>
                        <th>Ferme</th>
                        <th>Date d'inscription</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>#<?php echo $user['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['telephone'] ?: 'N/A'); ?></td>
                            <td>
                                <span class="role role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($user['nom_ferme'] ?: 'N/A'); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <span class="status <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $user['is_active'] ? 'Actif' : 'Inactif'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions-dropdown">
                                    <button class="btn-actions" onclick="toggleActions(<?php echo $user['id']; ?>)">...</button>
                                    <div id="actions-<?php echo $user['id']; ?>" class="actions-menu" style="display: none;">
                                        <?php if ($user['role'] !== 'admin'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <button type="submit" class="action-btn">
                                                    <?php echo $user['is_active'] ? 'Désactiver' : 'Activer'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="delete_user">
                                                <button type="submit" class="action-btn danger">Supprimer</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-header h2 {
            margin: 0;
            color: var(--primary);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: background 0.2s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .users-table-container {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }

        .admin-table th,
        .admin-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .admin-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: var(--dark);
        }

        .admin-table tr:hover {
            background: #f8f9fa;
        }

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

        .status {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }

        .actions-dropdown {
            position: relative;
        }

        .btn-actions {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            cursor: pointer;
            font-weight: bold;
        }

        .actions-menu {
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            z-index: 10;
            min-width: 150px;
        }

        .action-btn {
            display: block;
            width: 100%;
            padding: 0.5rem 1rem;
            border: none;
            background: none;
            text-align: left;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        .action-btn:hover {
            background: #f8f9fa;
        }

        .action-btn.danger {
            color: #dc3545;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .admin-table {
                font-size: 0.9rem;
            }

            .admin-table th,
            .admin-table td {
                padding: 0.5rem;
            }
        }
    </style>

    <script>
        function toggleActions(userId) {
            const menu = document.getElementById('actions-' + userId);
            
            // Fermer tous les autres menus
            document.querySelectorAll('.actions-menu').forEach(m => {
                if (m.id !== 'actions-' + userId) {
                    m.style.display = 'none';
                }
            });
            
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Fermer les menus quand on clique ailleurs
        document.addEventListener('click', function(e) {
            if (!e.target.matches('.btn-actions')) {
                document.querySelectorAll('.actions-menu').forEach(m => {
                    m.style.display = 'none';
                });
            }
        });
    </script>
</body>
</html>
