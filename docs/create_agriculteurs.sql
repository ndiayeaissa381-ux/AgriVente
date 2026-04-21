-- Script pour créer des agriculteurs exemples
-- AgriVente - Création des agriculteurs

-- Insertion d'utilisateurs agriculteurs
INSERT INTO utilisateurs (nom, prenom, email, password, telephone, role, adresse, is_active) VALUES
('Diop', 'Moussa', 'moussa.diop@agrivente.sn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '771234567', 'agriculteur', 'Pikine, Dakar', TRUE),
('Sarr', 'Fatou', 'fatou.sarr@agrivente.sn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '772345678', 'agriculteur', 'Thiaroye, Dakar', TRUE),
('Ndiaye', 'Ibrahim', 'ibrahim.ndiaye@agrivente.sn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '773456789', 'agriculteur', 'Guédiawaye, Dakar', TRUE),
('Ba', 'Aminata', 'aminata.ba@agrivente.sn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '774567890', 'agriculteur', 'Mermoz, Dakar', TRUE);

-- Insertion des informations des agriculteurs
INSERT INTO agriculteurs (utilisateur_id, nom_ferme, description, localisation, coordonnees_lat, coordonnees_lng, certifications, note_moyenne, nb_ventes) VALUES
(2, 'Ferme Moussa Diop', 'Production de légumes frais et bio', 'Pikine, Dakar', 14.7167, -17.4677, '["bio", "local"]', 4.5, 120),
(3, 'Ferme Fatou Sarr', 'Fruits tropicaux de qualité', 'Thiaroye, Dakar', 14.7500, -17.4500, '["local", "saisonnier"]', 4.8, 200),
(4, 'Ferme Ibrahim Ndiaye', 'Volailles élevées en plein air', 'Guédiawaye, Dakar', 14.7833, -17.4333, '["bio", "fermier"]', 4.6, 85),
(5, 'Ferme Aminata Ba', 'Céréales traditionnelles sénégalaises', 'Mermoz, Dakar', 14.6833, -17.4833, '["local", "traditionnel"]', 4.7, 150);
