-- ============================================================
-- BoutiqueGest — Schéma MySQL
-- Créez la base puis exécutez : mysql -u root -p boutiquegest < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS boutiquegest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE boutiquegest;

-- ── Employés ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS employes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  prenom     VARCHAR(80)  NOT NULL,
  nom        VARCHAR(80)  NOT NULL,
  role       ENUM('Administrateur','Gérant','Caissier','Magasinier') NOT NULL DEFAULT 'Caissier',
  statut     ENUM('Présent','Absent') NOT NULL DEFAULT 'Absent',
  tel        VARCHAR(30)  DEFAULT NULL,
  login      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  ventes     INT          NOT NULL DEFAULT 0,
  ca         DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  actif      TINYINT(1)   NOT NULL DEFAULT 1,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Produits ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS produits (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nom         VARCHAR(150) NOT NULL,
  categorie   VARCHAR(80)  NOT NULL,
  emoji       VARCHAR(10)  NOT NULL DEFAULT '📦',
  prix_vente  DECIMAL(10,2) NOT NULL,
  prix_achat  DECIMAL(10,2) NOT NULL,
  stock       INT          NOT NULL DEFAULT 0,
  seuil_alerte INT         NOT NULL DEFAULT 5,
  peremption  DATE         DEFAULT NULL,
  barcode     VARCHAR(50)  DEFAULT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Clients ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS clients (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  prenom       VARCHAR(80)  NOT NULL,
  nom          VARCHAR(80)  NOT NULL,
  tel          VARCHAR(30)  DEFAULT NULL,
  email        VARCHAR(150) DEFAULT NULL,
  adresse      TEXT         DEFAULT NULL,
  points       INT          NOT NULL DEFAULT 0,
  total_achats DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  credit       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  plafond      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Fournisseurs ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS fournisseurs (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(150) NOT NULL,
  contact    VARCHAR(80)  DEFAULT NULL,
  specialite VARCHAR(80)  DEFAULT NULL,
  delai_jours INT         NOT NULL DEFAULT 3,
  dette      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  note       DECIMAL(3,1)  NOT NULL DEFAULT 4.0,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Ventes ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS ventes (
  id              VARCHAR(40)   PRIMARY KEY,
  employe_id      INT           NOT NULL,
  client_id       INT           DEFAULT NULL,
  client_nom      VARCHAR(160)  DEFAULT '—',
  montant         DECIMAL(10,2) NOT NULL,
  mode_paiement   ENUM('Espèces','Carte','Mobile Money') NOT NULL,
  remise          TINYINT       NOT NULL DEFAULT 0,
  date_vente      DATE          NOT NULL,
  heure_vente     TIME          NOT NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employe_id) REFERENCES employes(id),
  FOREIGN KEY (client_id)  REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Lignes de vente ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS vente_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  vente_id    VARCHAR(40)   NOT NULL,
  produit_id  INT           NOT NULL,
  produit_nom VARCHAR(150)  NOT NULL,
  emoji       VARCHAR(10)   NOT NULL DEFAULT '📦',
  quantite    INT           NOT NULL,
  prix_unitaire DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (vente_id)   REFERENCES ventes(id)   ON DELETE CASCADE,
  FOREIGN KEY (produit_id) REFERENCES produits(id)
) ENGINE=InnoDB;

-- ── Mouvements de stock ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS mouvements_stock (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  produit_id  INT          NOT NULL,
  employe_id  INT          NOT NULL,
  type        ENUM('entree','perte','ajustement') NOT NULL,
  quantite    INT          NOT NULL,
  stock_avant INT          NOT NULL,
  stock_apres INT          NOT NULL,
  commentaire TEXT         DEFAULT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (produit_id) REFERENCES produits(id),
  FOREIGN KEY (employe_id) REFERENCES employes(id)
) ENGINE=InnoDB;

-- ============================================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================================

INSERT INTO employes (prenom,nom,role,statut,tel,login,password,ventes,ca) VALUES
('Amadou',  'Diop',   'Administrateur','Présent','+221 77 000 00 01','amadou.diop',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',12, 156000.00),
('Mariama', 'Ndiaye', 'Caissier',      'Présent','+221 77 000 00 02','mariama.ndiaye','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',18, 234000.00),
('Oumar',   'Faye',   'Magasinier',    'Présent','+221 77 000 00 03','oumar.faye',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0,      0.00),
('Khadija', 'Sy',     'Caissier',      'Absent', '+221 77 000 00 04','khadija.sy',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0,      0.00),
('Ibrahima','Ba',     'Gérant',        'Présent','+221 77 000 00 05','ibrahima.ba',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 5,  67000.00);
-- NOTE: Le hash ci-dessus correspond au mot de passe "password" (Laravel default hash).
-- Pour la démo, les vrais mots de passe sont dans le doc Word.
-- En production, utilisez : password_hash('Admin@2025', PASSWORD_BCRYPT)

INSERT INTO produits (nom,categorie,emoji,prix_vente,prix_achat,stock,seuil_alerte,peremption) VALUES
('Riz Brisé 5kg',    'Épicerie',         '🌾',3500,2800,45,10,'2025-12-31'),
('Huile Végétale 1L','Épicerie',         '🫙',1800,1400,22, 8,'2026-06-30'),
('Sucre Cristal 1kg','Épicerie',         '🍬', 750, 600,60,15,'2026-12-31'),
('Lait Concentré',   'Produits laitiers','🥛', 450, 320, 4,10,'2025-08-15'),
('Eau Minérale 1.5L','Boissons',         '💧', 600, 400,30,20,'2026-01-01'),
('Coca-Cola 33cl',   'Boissons',         '🥤', 500, 350,48,12,'2025-10-01'),
('Pain de Mie',      'Boulangerie',      '🍞',1500,1100, 2, 5,'2025-04-05'),
('Tomates (kg)',     'Légumes',          '🍅', 800, 600,12, 5,'2025-04-10'),
('Farine Blé 1kg',   'Épicerie',         '🌿', 650, 500,35,10,'2026-03-31'),
('Savon Marseille',  'Épicerie',         '🧼', 350, 220, 0, 8, NULL),
('Sardines (boîte)', 'Épicerie',         '🐟', 900, 680,20, 8,'2026-12-31'),
('Café Instant 100g','Boissons',         '☕',1200, 900,15, 5,'2026-09-30');

INSERT INTO clients (prenom,nom,tel,points,total_achats,credit,plafond) VALUES
('Fatou',    'Sow',   '+221 77 234 56 78', 350, 187000.00,     0.00, 20000.00),
('Ibrahima', 'Diallo','+221 70 987 65 43', 820, 412000.00, 15000.00, 50000.00),
('Aïssatou', 'Ba',    '+221 76 543 21 09', 120,  56000.00,     0.00,     0.00),
('Moussa',   'Kane',  '+221 78 111 22 33',1540, 890000.00, 35000.00,100000.00);

INSERT INTO fournisseurs (nom,contact,specialite,delai_jours,dette,note) VALUES
('Mamadou Diallo SARL','+221 33 889 00 11','Épicerie générale',2,45000.00,4.5),
('Distribo Sénégal',   '+221 33 456 78 90','Boissons',          3,    0.00,4.0),
('Agri-Fresh',         '+221 77 654 32 10','Produits frais',    1,12000.00,3.8);

INSERT INTO ventes (id,employe_id,client_nom,montant,mode_paiement,date_vente,heure_vente) VALUES
('V-20250401-001',2,'Fatou Sow',  4550.00,'Espèces',    '2025-04-01','08:14:00'),
('V-20250401-002',2,'—',          1800.00,'Mobile Money','2025-04-01','09:22:00'),
('V-20250401-003',1,'Ibrahima D.',12300.00,'Carte',      '2025-04-01','10:05:00'),
('V-20250401-004',4,'—',           750.00,'Espèces',    '2025-04-01','11:40:00'),
('V-20250401-005',2,'Aïssatou Ba',6200.00,'Espèces',    '2025-04-01','13:15:00');
