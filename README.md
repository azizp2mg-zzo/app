# 🛒 BoutiqueGest — PHP + MySQL

Application de gestion de boutique d'alimentation.
Stack : **PHP 8.1+** · **MySQL 8+** · **PDO** · **Vanilla JS** · **CSS variables**

---

## 📁 Structure du projet

```
boutiquegest/
├── index.php              ← Page de connexion
├── app.php                ← Shell principal (sidebar + modals)
├── logout.php             ← Déconnexion
├── database.sql           ← Schéma + données de démo
│
├── includes/
│   └── config.php         ← Config DB, sessions, helpers
│
├── api/
│   ├── index.php          ← Routeur AJAX
│   ├── export.php         ← Export CSV
│   └── actions/           ← Une action par fichier
│       ├── dashboard.php
│       ├── mes_ventes.php
│       ├── produits_list.php
│       ├── produits_save.php
│       ├── produits_delete.php
│       ├── produits_select.php
│       ├── stocks_list.php
│       ├── stocks_mouvement.php
│       ├── clients_list.php
│       ├── clients_save.php
│       ├── clients_delete.php
│       ├── fournisseurs_list.php
│       ├── fournisseurs_save.php
│       ├── fournisseurs_delete.php
│       ├── employes_list.php
│       ├── employes_save.php
│       ├── employes_delete.php
│       ├── pos_produits.php
│       ├── pos_encaisser.php
│       └── rapports.php
│
└── assets/
    ├── css/style.css      ← Design system complet
    └── js/app.js          ← Frontend SPA (fetch API)
```

---

## ⚙️ Installation

### 1. Prérequis
- PHP 8.1 ou supérieur (avec extensions : `pdo`, `pdo_mysql`, `mbstring`)
- MySQL 8.0 ou MariaDB 10.6+
- Apache ou Nginx avec `mod_rewrite`

### 2. Créer la base de données

```bash
mysql -u root -p < database.sql
```

Ou via phpMyAdmin : importer le fichier `database.sql`.

### 3. Configurer la connexion

Éditer `includes/config.php` :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'boutiquegest');
define('DB_USER', 'root');      // ← votre utilisateur MySQL
define('DB_PASS', '');          // ← votre mot de passe MySQL
```

### 4. Copier le projet dans votre serveur web

```bash
# Apache (XAMPP / WAMP / Linux)
cp -r boutiquegest/ /var/www/html/

# Ou MAMP (macOS)
cp -r boutiquegest/ /Applications/MAMP/htdocs/
```

### 5. Ouvrir dans le navigateur

```
http://localhost/boutiquegest/
```

---

## 🔑 Comptes de démonstration

> **IMPORTANT** : Les mots de passe dans `database.sql` utilisent le hash bcrypt
> de Laravel (`password`). Pour la démo, utilisez le script ci-dessous pour
> réinitialiser les mots de passe réels.

### Réinitialiser les mots de passe de démo

Créer et exécuter ce script PHP **une seule fois** :

```php
<?php
// reset_passwords.php — À SUPPRIMER APRÈS UTILISATION
require_once 'includes/config.php';
$pdo = getPDO();

$comptes = [
    ['amadou.diop',    'Admin@2025'],
    ['mariama.ndiaye', 'Caisse#2025'],
    ['oumar.faye',     'Stock@2025'],
    ['khadija.sy',     'Caisse#2026'],
    ['ibrahima.ba',    'Gerant@2025'],
];

foreach ($comptes as [$login, $password]) {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE employes SET password=? WHERE login=?")->execute([$hash, $login]);
    echo "✅ $login mis à jour\n";
}
echo "Terminé. Supprimez ce fichier !";
```

```bash
php reset_passwords.php
```

### Identifiants après reset

| Login             | Mot de passe  | Rôle            |
|-------------------|---------------|-----------------|
| `amadou.diop`     | `Admin@2025`  | Administrateur  |
| `mariama.ndiaye`  | `Caisse#2025` | Caissier        |
| `oumar.faye`      | `Stock@2025`  | Magasinier      |
| `khadija.sy`      | `Caisse#2026` | Caissier        |
| `ibrahima.ba`     | `Gerant@2025` | Gérant          |

---

## 🏗️ Architecture technique

### Backend PHP
- **Pas de framework** : PHP pur, léger et rapide
- **PDO** avec requêtes préparées (protection SQL injection)
- **Sessions sécurisées** : `httponly`, `samesite=Strict`
- **Mots de passe** : `password_hash()` bcrypt
- **Permissions** : vérification côté serveur à chaque requête API

### Frontend JavaScript
- **SPA légère** : navigation par onglets sans rechargement de page
- **Fetch API** : toutes les requêtes en JSON asynchrone
- **Pas de jQuery, pas de framework** : Vanilla JS pur

### Base de données MySQL
| Table              | Description                         |
|--------------------|-------------------------------------|
| `employes`         | Comptes utilisateurs + stats ventes |
| `produits`         | Catalogue avec stocks               |
| `clients`          | Carnet clients + fidélité           |
| `fournisseurs`     | Répertoire fournisseurs             |
| `ventes`           | En-têtes des transactions POS       |
| `vente_items`      | Lignes détail (produits vendus)     |
| `mouvements_stock` | Journal des mouvements de stock     |

### Sécurité
- Injection SQL : **requêtes préparées PDO** sur 100% des requêtes
- XSS : `htmlspecialchars()` sur tous les outputs PHP
- CSRF : Sessions PHP + vérification `requireLogin()` sur toutes les routes
- Mots de passe : **bcrypt** via `password_hash()`
- Accès : `requirePermission()` vérifié **côté serveur** avant chaque action

---

## 🚀 Déploiement production

### Apache — .htaccess (à créer à la racine)

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    # Bloquer l'accès direct aux includes
    RewriteRule ^includes/ - [F,L]
</IfModule>

# Sécurité des en-têtes
Header always set X-Frame-Options "SAMEORIGIN"
Header always set X-Content-Type-Options "nosniff"
```

### En production, modifier `config.php`

```php
define('DB_PASS', 'mot_de_passe_fort');
// Activer HTTPS pour les cookies
'secure' => true,
```
