-- Script pour mettre à jour les produits avec les images organisées
-- AgriVente - Images des produits

-- Insertion de produits avec leurs images
INSERT INTO produits (agriculteur_id, categorie_id, nom, description, prix_unitaire, unite, stock_disponible, image_url, is_bio, is_saisonnier, statut) VALUES
-- Légumes
(1, 1, 'Tomates fraîches', 'Tomates locales cultivées sans pesticides', 800.00, 'kg', 50.0, 'images/legumes/tomates_fraiches.jpeg', TRUE, TRUE, 'disponible'),
(1, 1, 'Carottes fraîches', 'Carottes croquantes et sucrées', 600.00, 'kg', 30.0, 'images/legumes/carottes_fraiches.jpeg', TRUE, TRUE, 'disponible'),
(1, 1, 'Oignons frais', 'Oignons blancs de qualité supérieure', 400.00, 'kg', 40.0, 'images/legumes/oignons_frais.jpeg', FALSE, TRUE, 'disponible'),
(1, 1, 'Poivrons frais', 'Poivrons colorés et juteux', 1200.00, 'kg', 25.0, 'images/legumes/poivrons_frais.jpeg', TRUE, TRUE, 'disponible'),
(1, 1, 'Aubergines fraîches', 'Aubergines fermes et savoureuses', 1000.00, 'kg', 20.0, 'images/legumes/aubergines_fraiches.jpeg', TRUE, TRUE, 'disponible'),
(1, 1, 'Courgettes fraîches', 'Jeunes courgettes tendres', 700.00, 'kg', 35.0, 'images/legumes/courgettes_fraiches.jpeg', TRUE, TRUE, 'disponible'),
(1, 1, 'Chou frais', 'Chou vert croquant', 500.00, 'pièce', 15.0, 'images/legumes/chou_frais.jpeg', TRUE, TRUE, 'disponible'),
(1, 1, 'Salade fraîche', 'Laitue verte croustillante', 300.00, 'pièce', 20.0, 'images/legumes/salade_fraiche.jpeg', TRUE, TRUE, 'disponible'),

-- Fruits
(2, 2, 'Oranges juteuses', 'Oranges douces et juteuses du Sénégal', 1500.00, 'kg', 40.0, 'images/fruits/oranges_juteuses.jpeg', TRUE, TRUE, 'disponible'),
(2, 2, 'Bananes mûres', 'Bananes douces et parfumées', 1200.00, 'kg', 50.0, 'images/fruits/bananes_mures.jpeg', FALSE, TRUE, 'disponible'),
(2, 2, 'Mangues mûres', 'Mangues sucrées et juteuses', 2500.00, 'kg', 30.0, 'images/fruits/mangues_mures.jpeg', TRUE, TRUE, 'disponible'),
(2, 2, 'Ananas frais', 'Ananas sucrés et parfumés', 2000.00, 'pièce', 25.0, 'images/fruits/ananas_frais.jpeg', TRUE, TRUE, 'disponible'),
(2, 2, 'Pastèques juteuses', 'Pastèques sucrées et rafraîchissantes', 3000.00, 'pièce', 15.0, 'images/fruits/pasteques_juteuses.jpeg', FALSE, TRUE, 'disponible'),
(2, 2, 'Papayes mûres', 'Papayes douces et parfumées', 1800.00, 'pièce', 20.0, 'images/fruits/papayes_mures.jpeg', TRUE, TRUE, 'disponible'),
(2, 2, 'Ananas mûrs', 'Ananas bien mûrs et sucrés', 2200.00, 'pièce', 18.0, 'images/fruits/ananas_murs2.jpeg', TRUE, TRUE, 'disponible'),

-- Volailles
(3, 5, 'Poulet fermier', 'Poulet élevé en plein air', 5000.00, 'pièce', 20.0, 'images/volailles/poulet_fermier.jpeg', TRUE, FALSE, 'disponible'),
(3, 5, 'Pintade fraîche', 'Pintade de qualité supérieure', 6000.00, 'pièce', 15.0, 'images/volailles/pintade_fraiche.jpeg', TRUE, FALSE, 'disponible'),
(3, 5, 'Poulet bio', 'Poulet certifié biologique', 7000.00, 'pièce', 12.0, 'images/volailles/poulet_bio.jpeg', TRUE, FALSE, 'disponible'),
(3, 5, 'Pintade fermière', 'Pintade élevée en ferme', 6500.00, 'pièce', 10.0, 'images/volailles/pintade_fermiere.jpeg', TRUE, FALSE, 'disponible'),

-- Céréales
(4, 3, 'Riz local', 'Riz blanc de qualité locale', 800.00, 'kg', 100.0, 'images/cereales/riz_local.jpeg', FALSE, FALSE, 'disponible'),
(4, 3, 'Mil local', 'Mil traditionnel sénégalais', 600.00, 'kg', 80.0, 'images/cereales/mil_local.jpeg', TRUE, FALSE, 'disponible');

-- Note: Assurez-vous que les agriculteurs (1, 2, 3, 4) existent dans la table agriculteurs
-- et que les catégories correspondent bien aux IDs dans la table categories
