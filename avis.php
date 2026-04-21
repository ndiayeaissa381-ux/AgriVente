<?php
session_start();
include('config.php');
include('fonctions.php');

$agriculteur_id = $_GET['agriculteur_id'] ?? null;
$produit_id = $_GET['produit_id'] ?? null;
$message = '';
$error = '';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$client_id = $_SESSION['user_id'];

// Récupérer les informations de l'agriculteur
$agriculteur_info = [];
$produit_info = [];
$avis_existants = [];

if ($pdo && $agriculteur_id) {
    // Récupérer les infos de l'agriculteur
    $stmt = $pdo->prepare("SELECT a.*, u.nom as agriculteur_nom, u.prenom as agriculteur_prenom 
                           FROM agriculteurs a 
                           JOIN utilisateurs u ON a.utilisateur_id = u.id 
                           WHERE a.id = ?");
    $stmt->execute([$agriculteur_id]);
    $agriculteur_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les infos du produit si spécifié
    if ($produit_id) {
        $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
        $stmt->execute([$produit_id]);
        $produit_info = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Récupérer les avis existants
    $stmt = $pdo->prepare("SELECT av.*, u.nom as client_nom, p.nom as produit_nom 
                           FROM avis av 
                           JOIN utilisateurs u ON av.client_id = u.id 
                           LEFT JOIN produits p ON av.produit_id = p.id 
                           WHERE av.agriculteur_id = ? 
                           ORDER BY av.created_at DESC");
    $stmt->execute([$agriculteur_id]);
    $avis_existants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Vérifier si le client a déjà donné un avis
    $stmt = $pdo->prepare("SELECT * FROM avis WHERE agriculteur_id = ? AND client_id = ?");
    $stmt->execute([$agriculteur_id, $client_id]);
    $avis_deja_donne = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Traitement du formulaire d'avis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter_avis') {
    $note = intval($_POST['note']);
    $commentaire = trim($_POST['commentaire']);
    $agriculteur_id = intval($_POST['agriculteur_id']);
    $produit_id = !empty($_POST['produit_id']) ? intval($_POST['produit_id']) : null;
    
    if ($note >= 1 && $note <= 5 && !empty($commentaire) && $agriculteur_id) {
        // Vérifier si le client a déjà donné un avis
        $stmt = $pdo->prepare("SELECT id FROM avis WHERE agriculteur_id = ? AND client_id = ?");
        $stmt->execute([$agriculteur_id, $client_id]);
        
        if ($stmt->fetch()) {
            $error = "Vous avez déjà donné un avis à cet agriculteur.";
        } else {
            // Ajouter l'avis
            $stmt = $pdo->prepare("INSERT INTO avis (agriculteur_id, client_id, produit_id, note, commentaire) 
                                  VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$agriculteur_id, $client_id, $produit_id, $note, $commentaire])) {
                // Mettre à jour la note moyenne de l'agriculteur
                $stmt = $pdo->prepare("SELECT AVG(note) as moyenne, COUNT(*) as nb_avis FROM avis WHERE agriculteur_id = ?");
                $stmt->execute([$agriculteur_id]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $stmt = $pdo->prepare("UPDATE agriculteurs SET note_moyenne = ?, nb_ventes = nb_ventes + 1 WHERE id = ?");
                $stmt->execute([$stats['moyenne'], $agriculteur_id]);
                
                $message = "Votre avis a été ajouté avec succès!";
                header("Location: avis.php?agriculteur_id=$agriculteur_id&success=1");
                exit();
            } else {
                $error = "Une erreur est survenue. Veuillez réessayer.";
            }
        }
    } else {
        $error = "Veuillez remplir tous les champs correctement.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis - <?php echo htmlspecialchars($agriculteur_info['nom_ferme'] ?? 'Agriculteur'); ?> | AgriVente</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'DM Sans', 'Segoe UI', sans-serif; background: #f8f9fa; }
        .avis-container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .header-section { background: white; border-radius: 16px; padding: 30px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .agriculteur-info { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; }
        .agriculteur-avatar { width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; font-weight: 700; }
        .section-card { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .section-title { font-size: 1.3rem; font-weight: 600; margin-bottom: 20px; color: #333; }
        .avis-form { margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; resize: vertical; }
        .form-group textarea:focus { outline: none; border-color: #667eea; }
        .rating-input { display: flex; gap: 10px; font-size: 24px; }
        .star { cursor: pointer; color: #ddd; transition: color 0.3s ease; }
        .star:hover, .star.active { color: #ffc107; }
        .avis-list { margin-top: 30px; }
        .avis-item { border: 1px solid #eee; border-radius: 12px; padding: 20px; margin-bottom: 15px; }
        .avis-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .avis-client { display: flex; align-items: center; gap: 10px; }
        .client-avatar { width: 40px; height: 40px; border-radius: 50%; background: #e0e0e0; display: flex; align-items: center; justify-content: center; font-weight: 600; color: #666; }
        .avis-rating { color: #ffc107; font-size: 18px; }
        .avis-date { color: #666; font-size: 14px; }
        .avis-commentaire { line-height: 1.6; color: #333; }
        .avis-produit { background: #f8f9fa; padding: 8px 12px; border-radius: 6px; font-size: 14px; color: #666; margin-top: 10px; }
        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .success-message { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .error-message { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin: 20px 0; }
        .stat-card { text-align: center; padding: 20px; background: #f8f9fa; border-radius: 12px; }
        .stat-number { font-size: 2rem; font-weight: 700; color: #667eea; }
        .stat-label { color: #666; font-size: 14px; }
        .empty-state { text-align: center; padding: 40px; color: #666; }
        @media (max-width: 768px) { .agriculteur-info { flex-direction: column; text-align: center; } }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🌿 Agri<span>Vente</span></div>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="<?php echo $_SESSION['role'] === 'agriculteur' ? 'agriculteur_dashboard.php' : 'client_dashboard.php'; ?>">Mon Dashboard</a></li>
                <li><a href="logout.php" class="btn-login">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="avis-container">
        <?php if ($agriculteur_info): ?>
            <div class="header-section">
                <div class="agriculteur-info">
                    <div class="agriculteur-avatar">
                        <?php echo strtoupper(substr($agriculteur_info['agriculteur_nom'], 0, 1)); ?>
                    </div>
                    <div>
                        <h1><?php echo htmlspecialchars($agriculteur_info['nom_ferme']); ?></h1>
                        <p style="color: #666; margin-top: 5px;"><?php echo htmlspecialchars($agriculteur_info['agriculteur_prenom'] . ' ' . $agriculteur_info['agriculteur_nom']); ?></p>
                        <p style="color: #666; margin-top: 5px;">📍 <?php echo htmlspecialchars($agriculteur_info['localisation'] ?? 'Non spécifié'); ?></p>
                    </div>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number">⭐ <?php echo number_format($agriculteur_info['note_moyenne'] ?? 0, 1); ?></div>
                        <div class="stat-label">Note moyenne</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($avis_existants); ?></div>
                        <div class="stat-label">Avis reçus</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $agriculteur_info['nb_ventes'] ?? 0; ?></div>
                        <div class="stat-label">Ventes réalisées</div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="header-section">
                <h1>📝 Avis des Agriculteurs</h1>
                <p style="color: #666; margin-top: 10px;">Découvrez les avis sur nos agriculteurs partenaires</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="success-message">✅ Votre avis a été ajouté avec succès!</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($agriculteur_info): ?>
            <div class="section-card">
                <h2 class="section-title">📝 Donner votre avis</h2>
                <?php if (!isset($avis_deja_donne) || !$avis_deja_donne): ?>
                    <form method="POST" class="avis-form">
                        <input type="hidden" name="action" value="ajouter_avis">
                        <input type="hidden" name="agriculteur_id" value="<?php echo $agriculteur_id; ?>">
                        <?php if ($produit_info): ?>
                            <input type="hidden" name="produit_id" value="<?php echo $produit_id; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Note *</label>
                            <div class="rating-input">
                                <span class="star" data-rating="1">⭐</span>
                                <span class="star" data-rating="2">⭐</span>
                                <span class="star" data-rating="3">⭐</span>
                                <span class="star" data-rating="4">⭐</span>
                                <span class="star" data-rating="5">⭐</span>
                            </div>
                            <input type="hidden" id="note" name="note" value="5" required>
                        </div>

                        <div class="form-group">
                            <label for="commentaire">Votre avis *</label>
                            <textarea id="commentaire" name="commentaire" rows="4" placeholder="Partagez votre expérience avec cet agriculteur..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">📝 Publier mon avis</button>
                    </form>
                <?php else: ?>
                    <div class="empty-state">
                        <p>✅ Vous avez déjà donné votre avis à cet agriculteur.</p>
                        <p>Merci pour votre contribution!</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="section-card">
            <h2 class="section-title">💬 Avis des clients</h2>
            <?php if (!empty($avis_existants)): ?>
                <div class="avis-list">
                    <?php foreach ($avis_existants as $avis): ?>
                        <div class="avis-item">
                            <div class="avis-header">
                                <div class="avis-client">
                                    <div class="client-avatar">
                                        <?php echo strtoupper(substr($avis['client_nom'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong>Client Anonyme</strong>
                                        <div class="avis-date"><?php echo date('d/m/Y', strtotime($avis['created_at'])); ?></div>
                                    </div>
                                </div>
                                <div class="avis-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php echo $i <= $avis['note'] ? '⭐' : '☆'; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="avis-commentaire">
                                <?php echo nl2br(htmlspecialchars($avis['commentaire'])); ?>
                            </div>
                            <?php if ($avis['produit_nom']): ?>
                                <div class="avis-produit">
                                    📦 Produit concerné: <?php echo htmlspecialchars($avis['produit_nom']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>💬 Aucun avis pour le moment.</p>
                    <p>Soyez le premier à donner votre avis!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const stars = document.querySelectorAll('.star');
            const noteInput = document.getElementById('note');
            
            stars.forEach(star => {
                star.addEventListener('click', function() {
                    const rating = parseInt(this.dataset.rating);
                    noteInput.value = rating;
                    
                    stars.forEach((s, index) => {
                        if (index < rating) {
                            s.classList.add('active');
                        } else {
                            s.classList.remove('active');
                        }
                    });
                });
                
                star.addEventListener('mouseenter', function() {
                    const rating = parseInt(this.dataset.rating);
                    
                    stars.forEach((s, index) => {
                        if (index < rating) {
                            s.style.color = '#ffc107';
                        } else {
                            s.style.color = '#ddd';
                        }
                    });
                });
            });
            
            document.querySelector('.rating-input').addEventListener('mouseleave', function() {
                const currentRating = parseInt(noteInput.value);
                
                stars.forEach((s, index) => {
                    if (index < currentRating) {
                        s.style.color = '#ffc107';
                    } else {
                        s.style.color = '#ddd';
                    }
                });
            });
            
            // Initialiser les étoiles
            const initialRating = parseInt(noteInput.value);
            stars.forEach((s, index) => {
                if (index < initialRating) {
                    s.classList.add('active');
                    s.style.color = '#ffc107';
                }
            });
        });
    </script>
</body>
</html>
