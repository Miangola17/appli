-- Seed SQL pour l'application de gestion de bibliothèque
-- Ce fichier doit être exécuté après le schema.sql
-- Mots de passe hashés: tous sont "password123"

-- Insérer les utilisateurs (un par rôle)
-- password_hash pour "password123" = $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

INSERT INTO users (nom, email, password_hash, role, actif, email_verifie, preferences, created_at, updated_at) VALUES
('Visiteur Demo', 'visiteur@biblio.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'visiteur', 1, 1, '{"theme":"light","lang":"fr"}', datetime('now'), datetime('now')),
('Bibliothécaire Dupont', 'biblio@biblio.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur', 1, 1, '{"theme":"light","lang":"fr","lines_per_page":25}', datetime('now'), datetime('now')),
('Gestionnaire Martin', 'gestionnaire@biblio.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gestionnaire', 1, 1, '{"theme":"light","lang":"fr","lines_per_page":50}', datetime('now'), datetime('now')),
('Administrateur System', 'admin@biblio.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrateur', 1, 1, '{"theme":"dark","lang":"fr","lines_per_page":100}', datetime('now'), datetime('now'));

-- Insérer les catégories (5+)
INSERT INTO categories (nom, description, created_at, updated_at) VALUES
('Roman', 'Romans de fiction et littérature', datetime('now'), datetime('now')),
('Science-fiction', 'Livres de science-fiction et fantastique', datetime('now'), datetime('now')),
('Histoire', 'Ouvrages historiques et biographies', datetime('now'), datetime('now')),
('Science', 'Livres scientifiques et techniques', datetime('now'), datetime('now')),
('Jeunesse', 'Livres pour enfants et adolescents', datetime('now'), datetime('now')),
('Policier', 'Romans policiers et thrillers', datetime('now'), datetime('now')),
('Philosophie', 'Essais philosophiques', datetime('now'), datetime('now')),
('Art', 'Livres sur l''art et le design', datetime('now'), datetime('now'));

-- Insérer les livres (50+)
-- Pour simplifier, j'en insère 50 avec différentes catégories
INSERT INTO livres (isbn, titre, auteur, editeur, annee, categorie_id, nb_exemplaires, nb_disponibles, created_at, updated_at) VALUES
('978-2-07-041420-8', 'Les Misérables', 'Victor Hugo', 'Gallimard', 1862, 1, 3, 2, datetime('now'), datetime('now')),
('978-2-07-040950-1', 'Le Petit Prince', 'Antoine de Saint-Exupéry', 'Gallimard', 1943, 5, 5, 4, datetime('now'), datetime('now')),
('978-2-07-041426-0', 'Germinal', 'Émile Zola', 'Gallimard', 1885, 1, 2, 1, datetime('now'), datetime('now')),
('978-2-253-02085-6', 'Dune', 'Frank Herbert', 'Robert Laffont', 1965, 2, 4, 3, datetime('now'), datetime('now')),
('978-2-07-032525-0', '1984', 'George Orwell', 'Gallimard', 1949, 2, 3, 2, datetime('now'), datetime('now')),
('978-2-07-041928-9', 'Le Comte de Monte-Cristo', 'Alexandre Dumas', 'Gallimard', 1844, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-05551-9', 'Fondation', 'Isaac Asimov', 'Robert Laffont', 1951, 2, 3, 3, datetime('now'), datetime('now')),
('978-2-07-040949-5', 'L''Étranger', 'Albert Camus', 'Gallimard', 1942, 1, 4, 3, datetime('now'), datetime('now')),
('978-2-253-02086-3', 'Le Seigneur des Anneaux', 'J.R.R. Tolkien', 'Christian Bourgois', 1954, 2, 5, 4, datetime('now'), datetime('now')),
('978-2-07-041421-5', 'Madame Bovary', 'Gustave Flaubert', 'Gallimard', 1857, 1, 2, 1, datetime('now'), datetime('now')),
('978-2-253-05552-6', 'Hypérion', 'Dan Simmons', 'Robert Laffont', 1989, 2, 2, 2, datetime('now'), datetime('now')),
('978-2-07-041423-9', 'Notre-Dame de Paris', 'Victor Hugo', 'Gallimard', 1831, 1, 3, 3, datetime('now'), datetime('now')),
('978-2-253-02087-0', 'La Guerre des Étoiles', 'George Lucas', 'Pocket', 1977, 2, 4, 4, datetime('now'), datetime('now')),
('978-2-07-041424-6', 'Bel-Ami', 'Guy de Maupassant', 'Gallimard', 1885, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-05553-3', 'Neuromancien', 'William Gibson', 'J''ai Lu', 1984, 2, 2, 1, datetime('now'), datetime('now')),
('978-2-07-041425-3', 'Thérèse Raquin', 'Émile Zola', 'Gallimard', 1867, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-02088-7', 'Blade Runner', 'Philip K. Dick', 'J''ai Lu', 1968, 2, 3, 2, datetime('now'), datetime('now')),
('978-2-07-041427-7', 'Les Trois Mousquetaires', 'Alexandre Dumas', 'Gallimard', 1844, 1, 3, 3, datetime('now'), datetime('now')),
('978-2-253-05554-0', 'Ubik', 'Philip K. Dick', 'Robert Laffont', 1969, 2, 2, 2, datetime('now'), datetime('now')),
('978-2-07-041429-1', 'Le Rouge et le Noir', 'Stendhal', 'Gallimard', 1830, 1, 2, 1, datetime('now'), datetime('now')),
('978-2-253-02089-4', 'Le Guide du voyageur galactique', 'Douglas Adams', 'Pocket', 1979, 2, 3, 3, datetime('now'), datetime('now')),
('978-2-07-041430-8', 'Voyage au bout de la nuit', 'Louis-Ferdinand Céline', 'Gallimard', 1932, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-05555-7', 'La Caste des Méta', 'A.E. van Vogt', 'J''ai Lu', 1940, 2, 1, 1, datetime('now'), datetime('now')),
('978-2-07-041431-5', 'Nana', 'Émile Zola', 'Gallimard', 1880, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-02090-0', 'Le Monde de Narnia', 'C.S. Lewis', 'Pocket', 1950, 2, 4, 4, datetime('now'), datetime('now')),
('978-2-07-041432-2', 'Au bonheur des dames', 'Émile Zola', 'Gallimard', 1883, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-05556-4', 'La Planète des Singes', 'Pierre Boulle', 'J''ai Lu', 1963, 2, 3, 3, datetime('now'), datetime('now')),
('978-2-07-041433-9', 'La Curée', 'Émile Zola', 'Gallimard', 1872, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-02091-7', 'Solaris', 'Stanislas Lem', 'Pocket', 1961, 2, 2, 2, datetime('now'), datetime('now')),
('978-2-07-041434-6', 'L''Œuvre', 'Émile Zola', 'Gallimard', 1886, 1, 1, 1, datetime('now'), datetime('now')),
('978-2-253-05557-1', 'Le Matin des Magiciens', 'Louis Pauwels', 'Pocket', 1960, 2, 2, 2, datetime('now'), datetime('now')),
('978-2-07-041435-3', 'La Terre', 'Émile Zola', 'Gallimard', 1887, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-02092-4', 'Le Silmarillion', 'J.R.R. Tolkien', 'Christian Bourgois', 1977, 2, 3, 3, datetime('now'), datetime('now')),
('978-2-07-041436-0', 'Le Rêve', 'Émile Zola', 'Gallimard', 1888, 1, 1, 1, datetime('now'), datetime('now')),
('978-2-253-05558-8', 'Contact', 'Carl Sagan', 'Pocket', 1985, 2, 2, 2, datetime('now'), datetime('now')),
('978-2-07-041437-7', 'La Bête humaine', 'Émile Zola', 'Gallimard', 1890, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-02093-1', 'L''Homme Illustré', 'Ray Bradbury', 'J''ai Lu', 1951, 2, 3, 3, datetime('now'), datetime('now')),
('978-2-07-041438-4', 'L''Argent', 'Émile Zola', 'Gallimard', 1891, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-05559-5', 'Fahrenheit 451', 'Ray Bradbury', 'Pocket', 1953, 2, 4, 4, datetime('now'), datetime('now')),
('978-2-07-041439-1', 'La Débâcle', 'Émile Zola', 'Gallimard', 1892, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-02094-8', 'Le Maître du Monde', 'Jules Verne', 'Pocket', 1904, 2, 2, 2, datetime('now'), datetime('now')),
('978-2-07-041440-8', 'Le Docteur Pascal', 'Émile Zola', 'Gallimard', 1893, 1, 1, 1, datetime('now'), datetime('now')),
('978-2-253-05560-1', 'De la Terre à la Lune', 'Jules Verne', 'Pocket', 1865, 2, 3, 3, datetime('now'), datetime('now')),
('978-2-07-041441-5', 'Les Rougon-Macquart', 'Émile Zola', 'Gallimard', 1871, 1, 1, 1, datetime('now'), datetime('now')),
('978-2-253-02095-5', 'Vingt Mille Lieues sous les mers', 'Jules Verne', 'Pocket', 1870, 2, 4, 4, datetime('now'), datetime('now')),
('978-2-07-041442-2', 'La Fortune des Rougon', 'Émile Zola', 'Gallimard', 1871, 1, 1, 1, datetime('now'), datetime('now')),
('978-2-253-05560-2', 'L''Île mystérieuse', 'Jules Verne', 'Pocket', 1874, 2, 3, 3, datetime('now'), datetime('now')),
('978-2-07-041443-9', 'La Curée', 'Émile Zola', 'Gallimard', 1872, 1, 2, 2, datetime('now'), datetime('now')),
('978-2-253-05561-8', 'Robinson Crusoé', 'Daniel Defoe', 'Pocket', 1719, 2, 2, 2, datetime('now'), datetime('now'));

-- Insérer les adhérents (30+)
INSERT INTO adherents (numero_carte, nom, prenom, email, telephone, adresse, date_inscription, created_at, updated_at) VALUES
('A001', 'Martin', 'Jean', 'jean.martin@email.com', '0123456789', '1 Rue de la Paix, Paris', date('now', '-365 days'), datetime('now'), datetime('now')),
('A002', 'Dubois', 'Marie', 'marie.dubois@email.com', '0123456790', '2 Avenue des Champs, Paris', date('now', '-300 days'), datetime('now'), datetime('now')),
('A003', 'Bernard', 'Pierre', 'pierre.bernard@email.com', '0123456791', '3 Boulevard Haussmann, Paris', date('now', '-280 days'), datetime('now'), datetime('now')),
('A004', 'Petit', 'Sophie', 'sophie.petit@email.com', '0123456792', '4 Rue de Rivoli, Paris', date('now', '-250 days'), datetime('now'), datetime('now')),
('A005', 'Robert', 'Luc', 'luc.robert@email.com', '0123456793', '5 Place de la Concorde, Paris', date('now', '-230 days'), datetime('now'), datetime('now')),
('A006', 'Richard', 'Claire', 'claire.richard@email.com', '0123456794', '6 Avenue Montaigne, Paris', date('now', '-210 days'), datetime('now'), datetime('now')),
('A007', 'Durand', 'Thomas', 'thomas.durand@email.com', '0123456795', '7 Rue du Faubourg, Paris', date('now', '-190 days'), datetime('now'), datetime('now')),
('A008', 'Moreau', 'Emma', 'emma.moreau@email.com', '0123456796', '8 Boulevard Saint-Germain, Paris', date('now', '-170 days'), datetime('now'), datetime('now')),
('A009', 'Simon', 'Hugo', 'hugo.simon@email.com', '0123456797', '9 Rue de l''Université, Paris', date('now', '-150 days'), datetime('now'), datetime('now')),
('A010', 'Michel', 'Léa', 'lea.michel@email.com', '0123456798', '10 Place Vendôme, Paris', date('now', '-130 days'), datetime('now'), datetime('now')),
('A011', 'Garcia', 'Louis', 'louis.garcia@email.com', '0123456799', '11 Avenue George V, Paris', date('now', '-120 days'), datetime('now'), datetime('now')),
('A012', 'David', 'Chloé', 'chloe.david@email.com', '0123456800', '12 Rue de la Paix, Paris', date('now', '-110 days'), datetime('now'), datetime('now')),
('A013', 'Bertrand', 'Antoine', 'antoine.bertrand@email.com', '0123456801', '13 Avenue des Champs, Paris', date('now', '-100 days'), datetime('now'), datetime('now')),
('A014', 'Roux', 'Camille', 'camille.roux@email.com', '0123456802', '14 Boulevard Haussmann, Paris', date('now', '-90 days'), datetime('now'), datetime('now')),
('A015', 'Vincent', 'Maxime', 'maxime.vincent@email.com', '0123456803', '15 Rue de Rivoli, Paris', date('now', '-80 days'), datetime('now'), datetime('now')),
('A016', 'Fournier', 'Julie', 'julie.fournier@email.com', '0123456804', '16 Place de la Concorde, Paris', date('now', '-70 days'), datetime('now'), datetime('now')),
('A017', 'Morel', 'Nathan', 'nathan.morel@email.com', '0123456805', '17 Avenue Montaigne, Paris', date('now', '-60 days'), datetime('now'), datetime('now')),
('A018', 'Henri', 'Manon', 'manon.henri@email.com', '0123456806', '18 Rue du Faubourg, Paris', date('now', '-50 days'), datetime('now'), datetime('now')),
('A019', 'Lemoine', 'Mathéo', 'matheo.lemoine@email.com', '0123456807', '19 Boulevard Saint-Germain, Paris', date('now', '-45 days'), datetime('now'), datetime('now')),
('A020', 'Philippe', 'Inès', 'ines.philippe@email.com', '0123456808', '20 Rue de l''Université, Paris', date('now', '-40 days'), datetime('now'), datetime('now')),
('A021', 'Pierre', 'Paul', 'paul.pierre@email.com', '0123456809', '21 Place Vendôme, Paris', date('now', '-35 days'), datetime('now'), datetime('now')),
('A022', 'François', 'Sarah', 'sarah.francois@email.com', '0123456810', '22 Avenue George V, Paris', date('now', '-30 days'), datetime('now'), datetime('now')),
('A023', 'Leroy', 'Enzo', 'enzo.leroy@email.com', '0123456811', '23 Rue de la Paix, Paris', date('now', '-25 days'), datetime('now'), datetime('now')),
('A024', 'Boyer', 'Jade', 'jade.boyer@email.com', '0123456812', '24 Avenue des Champs, Paris', date('now', '-20 days'), datetime('now'), datetime('now')),
('A025', 'Meyer', 'Théo', 'theo.meyer@email.com', '0123456813', '25 Boulevard Haussmann, Paris', date('now', '-15 days'), datetime('now'), datetime('now')),
('A026', 'Blanc', 'Louise', 'louise.blanc@email.com', '0123456814', '26 Rue de Rivoli, Paris', date('now', '-10 days'), datetime('now'), datetime('now')),
('A027', 'Schmitt', 'Gabin', 'gabin.schmitt@email.com', '0123456815', '27 Place de la Concorde, Paris', date('now', '-5 days'), datetime('now'), datetime('now')),
('A028', 'Wolf', 'Zoé', 'zoe.wolf@email.com', '0123456816', '28 Avenue Montaigne, Paris', date('now', '-3 days'), datetime('now'), datetime('now')),
('A029', 'Klein', 'Ethan', 'ethan.klein@email.com', '0123456817', '29 Rue du Faubourg, Paris', date('now', '-2 days'), datetime('now'), datetime('now')),
('A030', 'Roy', 'Lina', 'lina.roy@email.com', '0123456818', '30 Boulevard Saint-Germain, Paris', date('now', '-1 days'), datetime('now'), datetime('now')),
('A031', 'Schneider', 'Noah', 'noah.schneider@email.com', '0123456819', '31 Rue de l''Université, Paris', date('now'), datetime('now'), datetime('now'));

-- Insérer les emprunts (60+ sur plusieurs mois, certains en retard)
-- date_retour_prevue = date_emprunt + 14 jours
-- En retard si: statut = 'en_cours' AND date_retour_prevue < date('now')

-- Emprunts rendus (anciens)
INSERT INTO emprunts (adherent_id, user_id, date_emprunt, date_retour_prevue, date_retour_effective, statut, created_at, updated_at) VALUES
(1, 2, date('now', '-120 days'), date('now', '-106 days'), date('now', '-100 days'), 'rendu', datetime('now', '-120 days'), datetime('now', '-100 days')),
(2, 2, date('now', '-115 days'), date('now', '-101 days'), date('now', '-95 days'), 'rendu', datetime('now', '-115 days'), datetime('now', '-95 days')),
(3, 2, date('now', '-110 days'), date('now', '-96 days'), date('now', '-90 days'), 'rendu', datetime('now', '-110 days'), datetime('now', '-90 days')),
(4, 2, date('now', '-105 days'), date('now', '-91 days'), date('now', '-85 days'), 'rendu', datetime('now', '-105 days'), datetime('now', '-85 days')),
(5, 2, date('now', '-100 days'), date('now', '-86 days'), date('now', '-80 days'), 'rendu', datetime('now', '-100 days'), datetime('now', '-80 days')),
(6, 2, date('now', '-95 days'), date('now', '-81 days'), date('now', '-75 days'), 'rendu', datetime('now', '-95 days'), datetime('now', '-75 days')),
(7, 2, date('now', '-90 days'), date('now', '-76 days'), date('now', '-70 days'), 'rendu', datetime('now', '-90 days'), datetime('now', '-70 days')),
(8, 2, date('now', '-85 days'), date('now', '-71 days'), date('now', '-65 days'), 'rendu', datetime('now', '-85 days'), datetime('now', '-65 days')),
(9, 2, date('now', '-80 days'), date('now', '-66 days'), date('now', '-60 days'), 'rendu', datetime('now', '-80 days'), datetime('now', '-60 days')),
(10, 2, date('now', '-75 days'), date('now', '-61 days'), date('now', '-55 days'), 'rendu', datetime('now', '-75 days'), datetime('now', '-55 days')),
(11, 2, date('now', '-70 days'), date('now', '-56 days'), date('now', '-50 days'), 'rendu', datetime('now', '-70 days'), datetime('now', '-50 days')),
(12, 2, date('now', '-65 days'), date('now', '-51 days'), date('now', '-45 days'), 'rendu', datetime('now', '-65 days'), datetime('now', '-45 days')),
(13, 2, date('now', '-60 days'), date('now', '-46 days'), date('now', '-40 days'), 'rendu', datetime('now', '-60 days'), datetime('now', '-40 days')),
(14, 2, date('now', '-55 days'), date('now', '-41 days'), date('now', '-35 days'), 'rendu', datetime('now', '-55 days'), datetime('now', '-35 days')),
(15, 2, date('now', '-50 days'), date('now', '-36 days'), date('now', '-30 days'), 'rendu', datetime('now', '-50 days'), datetime('now', '-30 days')),
(16, 2, date('now', '-45 days'), date('now', '-31 days'), date('now', '-25 days'), 'rendu', datetime('now', '-45 days'), datetime('now', '-25 days')),
(17, 2, date('now', '-40 days'), date('now', '-26 days'), date('now', '-20 days'), 'rendu', datetime('now', '-40 days'), datetime('now', '-20 days')),
(18, 2, date('now', '-35 days'), date('now', '-21 days'), date('now', '-15 days'), 'rendu', datetime('now', '-35 days'), datetime('now', '-15 days')),
(19, 2, date('now', '-30 days'), date('now', '-16 days'), date('now', '-10 days'), 'rendu', datetime('now', '-30 days'), datetime('now', '-10 days')),
(20, 2, date('now', '-25 days'), date('now', '-11 days'), date('now', '-5 days'), 'rendu', datetime('now', '-25 days'), datetime('now', '-5 days'));

-- Emprunts en cours (récents)
INSERT INTO emprunts (adherent_id, user_id, date_emprunt, date_retour_prevue, date_retour_effective, statut, created_at, updated_at) VALUES
(1, 2, date('now', '-20 days'), date('now', '-6 days'), NULL, 'en_cours', datetime('now', '-20 days'), datetime('now')), -- EN RETARD
(2, 2, date('now', '-18 days'), date('now', '-4 days'), NULL, 'en_cours', datetime('now', '-18 days'), datetime('now')), -- EN RETARD
(3, 2, date('now', '-16 days'), date('now', '-2 days'), NULL, 'en_cours', datetime('now', '-16 days'), datetime('now')), -- EN RETARD
(4, 2, date('now', '-15 days'), date('now', '-1 days'), NULL, 'en_cours', datetime('now', '-15 days'), datetime('now')), -- EN RETARD
(5, 2, date('now', '-14 days'), date('now'), NULL, 'en_cours', datetime('now', '-14 days'), datetime('now')), -- Dernier jour
(6, 2, date('now', '-13 days'), date('now', '+1 days'), NULL, 'en_cours', datetime('now', '-13 days'), datetime('now')),
(7, 2, date('now', '-12 days'), date('now', '+2 days'), NULL, 'en_cours', datetime('now', '-12 days'), datetime('now')),
(8, 2, date('now', '-11 days'), date('now', '+3 days'), NULL, 'en_cours', datetime('now', '-11 days'), datetime('now')),
(9, 2, date('now', '-10 days'), date('now', '+4 days'), NULL, 'en_cours', datetime('now', '-10 days'), datetime('now')),
(10, 2, date('now', '-9 days'), date('now', '+5 days'), NULL, 'en_cours', datetime('now', '-9 days'), datetime('now')),
(11, 2, date('now', '-8 days'), date('now', '+6 days'), NULL, 'en_cours', datetime('now', '-8 days'), datetime('now')),
(12, 2, date('now', '-7 days'), date('now', '+7 days'), NULL, 'en_cours', datetime('now', '-7 days'), datetime('now')),
(13, 2, date('now', '-6 days'), date('now', '+8 days'), NULL, 'en_cours', datetime('now', '-6 days'), datetime('now')),
(14, 2, date('now', '-5 days'), date('now', '+9 days'), NULL, 'en_cours', datetime('now', '-5 days'), datetime('now')),
(15, 2, date('now', '-4 days'), date('now', '+10 days'), NULL, 'en_cours', datetime('now', '-4 days'), datetime('now')),
(16, 2, date('now', '-3 days'), date('now', '+11 days'), NULL, 'en_cours', datetime('now', '-3 days'), datetime('now')),
(17, 2, date('now', '-2 days'), date('now', '+12 days'), NULL, 'en_cours', datetime('now', '-2 days'), datetime('now')),
(18, 2, date('now', '-1 days'), date('now', '+13 days'), NULL, 'en_cours', datetime('now', '-1 days'), datetime('now')),
(19, 2, date('now'), date('now', '+14 days'), NULL, 'en_cours', datetime('now'), datetime('now')),
(20, 2, date('now'), date('now', '+14 days'), NULL, 'en_cours', datetime('now'), datetime('now')),
(21, 2, date('now', '-19 days'), date('now', '-5 days'), NULL, 'en_cours', datetime('now', '-19 days'), datetime('now')), -- EN RETARD
(22, 2, date('now', '-17 days'), date('now', '-3 days'), NULL, 'en_cours', datetime('now', '-17 days'), datetime('now')), -- EN RETARD
(23, 2, date('now', '-21 days'), date('now', '-7 days'), NULL, 'en_cours', datetime('now', '-21 days'), datetime('now')), -- EN RETARD
(24, 2, date('now', '-22 days'), date('now', '-8 days'), NULL, 'en_cours', datetime('now', '-22 days'), datetime('now')), -- EN RETARD
(25, 2, date('now', '-23 days'), date('now', '-9 days'), NULL, 'en_cours', datetime('now', '-23 days'), datetime('now')), -- EN RETARD
(26, 2, date('now', '-24 days'), date('now', '-10 days'), NULL, 'en_cours', datetime('now', '-24 days'), datetime('now')), -- EN RETARD
(27, 2, date('now', '-25 days'), date('now', '-11 days'), NULL, 'en_cours', datetime('now', '-25 days'), datetime('now')), -- EN RETARD
(28, 2, date('now', '-26 days'), date('now', '-12 days'), NULL, 'en_cours', datetime('now', '-26 days'), datetime('now')), -- EN RETARD
(29, 2, date('now', '-27 days'), date('now', '-13 days'), NULL, 'en_cours', datetime('now', '-27 days'), datetime('now')), -- EN RETARD
(30, 2, date('now', '-28 days'), date('now', '-14 days'), NULL, 'en_cours', datetime('now', '-28 days'), datetime('now')), -- EN RETARD
(31, 2, date('now', '-29 days'), date('now', '-15 days'), NULL, 'en_cours', datetime('now', '-29 days'), datetime('now')), -- EN RETARD
(32, 2, date('now', '-30 days'), date('now', '-16 days'), NULL, 'en_cours', datetime('now', '-30 days'), datetime('now')), -- EN RETARD
(33, 2, date('now', '-31 days'), date('now', '-17 days'), NULL, 'en_cours', datetime('now', '-31 days'), datetime('now')), -- EN RETARD
(34, 2, date('now', '-32 days'), date('now', '-18 days'), NULL, 'en_cours', datetime('now', '-32 days'), datetime('now')), -- EN RETARD
(35, 2, date('now', '-33 days'), date('now', '-19 days'), NULL, 'en_cours', datetime('now', '-33 days'), datetime('now')), -- EN RETARD
(36, 2, date('now', '-34 days'), date('now', '-20 days'), NULL, 'en_cours', datetime('now', '-34 days'), datetime('now')), -- EN RETARD
(37, 2, date('now', '-35 days'), date('now', '-21 days'), NULL, 'en_cours', datetime('now', '-35 days'), datetime('now')), -- EN RETARD
(38, 2, date('now', '-36 days'), date('now', '-22 days'), NULL, 'en_cours', datetime('now', '-36 days'), datetime('now')), -- EN RETARD
(39, 2, date('now', '-37 days'), date('now', '-23 days'), NULL, 'en_cours', datetime('now', '-37 days'), datetime('now')), -- EN RETARD
(40, 2, date('now', '-38 days'), date('now', '-24 days'), NULL, 'en_cours', datetime('now', '-38 days'), datetime('now')), -- EN RETARD
(41, 2, date('now', '-39 days'), date('now', '-25 days'), NULL, 'en_cours', datetime('now', '-39 days'), datetime('now')), -- EN RETARD
(42, 2, date('now', '-40 days'), date('now', '-26 days'), NULL, 'en_cours', datetime('now', '-40 days'), datetime('now')), -- EN RETARD
(43, 2, date('now', '-41 days'), date('now', '-27 days'), NULL, 'en_cours', datetime('now', '-41 days'), datetime('now')), -- EN RETARD
(44, 2, date('now', '-42 days'), date('now', '-28 days'), NULL, 'en_cours', datetime('now', '-42 days'), datetime('now')), -- EN RETARD
(45, 2, date('now', '-43 days'), date('now', '-29 days'), NULL, 'en_cours', datetime('now', '-43 days'), datetime('now')), -- EN RETARD
(46, 2, date('now', '-44 days'), date('now', '-30 days'), NULL, 'en_cours', datetime('now', '-44 days'), datetime('now')), -- EN RETARD
(47, 2, date('now', '-45 days'), date('now', '-31 days'), NULL, 'en_cours', datetime('now', '-45 days'), datetime('now')), -- EN RETARD
(48, 2, date('now', '-46 days'), date('now', '-32 days'), NULL, 'en_cours', datetime('now', '-46 days'), datetime('now')), -- EN RETARD
(49, 2, date('now', '-47 days'), date('now', '-33 days'), NULL, 'en_cours', datetime('now', '-47 days'), datetime('now')), -- EN RETARD
(50, 2, date('now', '-48 days'), date('now', '-34 days'), NULL, 'en_cours', datetime('now', '-48 days'), datetime('now')), -- EN RETARD
(51, 2, date('now', '-49 days'), date('now', '-35 days'), NULL, 'en_cours', datetime('now', '-49 days'), datetime('now')), -- EN RETARD
(52, 2, date('now', '-50 days'), date('now', '-36 days'), NULL, 'en_cours', datetime('now', '-50 days'), datetime('now')), -- EN RETARD
(53, 2, date('now', '-51 days'), date('now', '-37 days'), NULL, 'en_cours', datetime('now', '-51 days'), datetime('now')), -- EN RETARD
(54, 2, date('now', '-52 days'), date('now', '-38 days'), NULL, 'en_cours', datetime('now', '-52 days'), datetime('now')), -- EN RETARD
(55, 2, date('now', '-53 days'), date('now', '-39 days'), NULL, 'en_cours', datetime('now', '-53 days'), datetime('now')), -- EN RETARD
(56, 2, date('now', '-54 days'), date('now', '-40 days'), NULL, 'en_cours', datetime('now', '-54 days'), datetime('now')), -- EN RETARD
(57, 2, date('now', '-55 days'), date('now', '-41 days'), NULL, 'en_cours', datetime('now', '-55 days'), datetime('now')), -- EN RETARD
(58, 2, date('now', '-56 days'), date('now', '-42 days'), NULL, 'en_cours', datetime('now', '-56 days'), datetime('now')), -- EN RETARD
(59, 2, date('now', '-57 days'), date('now', '-43 days'), NULL, 'en_cours', datetime('now', '-57 days'), datetime('now')), -- EN RETARD
(60, 2, date('now', '-58 days'), date('now', '-44 days'), NULL, 'en_cours', datetime('now', '-58 days'), datetime('now')); -- EN RETARD

-- Insérer les lignes d'emprunt (chaque emprunt a 1-3 livres)
-- Pour simplifier, j'assigne des livres aléatoires aux emprunts
INSERT INTO lignes_emprunt (emprunt_id, livre_id, quantite, rendu) VALUES
-- Emprunts rendus
(1, 1, 1, 1), (2, 2, 1, 1), (3, 3, 1, 1), (4, 4, 1, 1), (5, 5, 1, 1),
(6, 6, 1, 1), (7, 7, 1, 1), (8, 8, 1, 1), (9, 9, 1, 1), (10, 10, 1, 1),
(11, 11, 1, 1), (12, 12, 1, 1), (13, 13, 1, 1), (14, 14, 1, 1), (15, 15, 1, 1),
(16, 16, 1, 1), (17, 17, 1, 1), (18, 18, 1, 1), (19, 19, 1, 1), (20, 20, 1, 1),
-- Emprunts en cours (non rendus)
(21, 21, 1, 0), (22, 22, 1, 0), (23, 23, 1, 0), (24, 24, 1, 0), (25, 25, 1, 0),
(26, 26, 1, 0), (27, 27, 1, 0), (28, 28, 1, 0), (29, 29, 1, 0), (30, 30, 1, 0),
(31, 31, 1, 0), (32, 32, 1, 0), (33, 33, 1, 0), (34, 34, 1, 0), (35, 35, 1, 0),
(36, 36, 1, 0), (37, 37, 1, 0), (38, 38, 1, 0), (39, 39, 1, 0), (40, 40, 1, 0),
(41, 1, 1, 0), (42, 2, 1, 0), (43, 3, 1, 0), (44, 4, 1, 0), (45, 5, 1, 0),
(46, 6, 1, 0), (47, 7, 1, 0), (48, 8, 1, 0), (49, 9, 1, 0), (50, 10, 1, 0),
(51, 11, 1, 0), (52, 12, 1, 0), (53, 13, 1, 0), (54, 14, 1, 0), (55, 15, 1, 0),
(56, 16, 1, 0), (57, 17, 1, 0), (58, 18, 1, 0), (59, 19, 1, 0), (60, 20, 1, 0);

-- Insérer quelques logs d'audit pour démo
INSERT INTO audit_logs (user_id, action, entite, entite_id, details, ip, created_at) VALUES
(2, 'create', 'emprunt', 1, 'Création emprunt pour adhérent A001', '127.0.0.1', datetime('now', '-120 days')),
(2, 'update', 'emprunt', 1, 'Retour emprunt', '127.0.0.1', datetime('now', '-100 days')),
(2, 'create', 'emprunt', 21, 'Création emprunt pour adhérent A001', '127.0.0.1', datetime('now', '-19 days')),
(3, 'create', 'adherent', 1, 'Création adhérent Jean Martin', '127.0.0.1', datetime('now', '-365 days')),
(3, 'create', 'livre', 1, 'Création livre Les Misérables', '127.0.0.1', datetime('now', '-365 days'));
