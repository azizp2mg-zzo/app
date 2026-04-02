<?php
// ============================================================
// app.php — Shell principal de l'application
// ============================================================
require_once 'includes/config.php';
requireLogin();

$user  = $_SESSION['user'];
$perms = ROLE_PERMS[$user['role']] ?? [];
$first = $perms[0] ?? 'dashboard';

// Données sidebar
$pdo = getPDO();
$alertCount = (int)$pdo->query("SELECT COUNT(*) FROM produits WHERE stock <= seuil_alerte")->fetchColumn();

$navItems = [
    ['section' => 'Principal', 'items' => [
        ['id' => 'dashboard',  'icon' => '📊', 'label' => 'Tableau de bord'],
        ['id' => 'mes-ventes', 'icon' => '📋', 'label' => 'Mes ventes'],
        ['id' => 'pos',        'icon' => '🖥️',  'label' => 'Point de vente'],
    ]],
    ['section' => 'Gestion', 'items' => [
        ['id' => 'produits',     'icon' => '📦', 'label' => 'Produits'],
        ['id' => 'stocks',       'icon' => '🏪', 'label' => 'Stocks', 'badge' => $alertCount],
        ['id' => 'clients',      'icon' => '👥', 'label' => 'Clients'],
        ['id' => 'fournisseurs', 'icon' => '🚚', 'label' => 'Fournisseurs'],
    ]],
    ['section' => 'Analyse', 'items' => [
        ['id' => 'rapports', 'icon' => '📈', 'label' => 'Rapports'],
        ['id' => 'employes', 'icon' => '👤', 'label' => 'Employés'],
    ]],
];

$roleColors = [
    'Administrateur' => 'role-Administrateur',
    'Gérant'         => 'role-Gérant',
    'Caissier'       => 'role-Caissier',
    'Magasinier'     => 'role-Magasinier',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BoutiqueGest — <?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="app-layout">
  <!-- ── SIDEBAR ─────────────────────────────────── -->
  <aside class="sidebar">
    <div class="logo">
      <div class="logo-name">🛒 BoutiqueGest</div>
      <div class="logo-sub">Gestion Boutique Alimentation</div>
    </div>

    <nav class="nav">
      <?php foreach ($navItems as $section): ?>
      <div class="nav-section">
        <div class="nav-label"><?= $section['section'] ?></div>
        <?php foreach ($section['items'] as $item):
          $locked  = !in_array($item['id'], $perms, true);
          $badge   = ($item['badge'] ?? 0) > 0 ? '<span class="nav-badge">'.$item['badge'].'</span>' : '';
          $cls     = $locked ? ' locked' : '';
          $onclick = $locked ? '' : "onclick=\"loadTab('{$item['id']}')\"";
        ?>
        <div class="nav-item<?= $cls ?>" data-id="<?= $item['id'] ?>" <?= $onclick ?>>
          <span class="icon"><?= $item['icon'] ?></span>
          <?= $item['label'] ?><?= $badge ?><?= $locked ? '<span style="margin-left:auto;font-size:11px">🔒</span>' : '' ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="avatar"><?= mb_substr($user['prenom'],0,1).mb_substr($user['nom'],0,1) ?></div>
        <div class="avatar-info">
          <div class="avatar-name"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></div>
          <div class="avatar-role"><?= htmlspecialchars($user['login']) ?></div>
        </div>
      </div>
      <span class="role-badge <?= $roleColors[$user['role']] ?? '' ?>"><?= $user['role'] ?></span>
      <div style="display:flex;gap:6px;margin-bottom:8px">
        <div class="db-indicator"><div class="db-dot"></div>MySQL</div>
      </div>
      <a href="logout.php" class="btn-logout">🚪 Se déconnecter</a>
    </div>
  </aside>

  <!-- ── MAIN ───────────────────────────────────── -->
  <div class="main">
    <div class="topbar">
      <div class="page-title" id="page-title">Tableau de bord</div>
      <div class="topbar-actions">
        <div class="clock" id="clock"></div>
        <button class="btn btn-ghost" id="btn-export" style="display:none" onclick="openModal('modalRapport')">📤 Exporter</button>
        <button class="btn btn-primary" id="btn-add-produit" style="display:none" onclick="openModal('modalProduit')">+ Nouveau produit</button>
      </div>
    </div>

    <!-- Zone de contenu dynamique -->
    <div class="content" id="main-content">
      <div class="loading-state">
        <div style="font-size:40px;margin-bottom:12px">⏳</div>
        <div>Chargement...</div>
      </div>
    </div>
  </div>
</div>

<!-- ── TOAST ──────────────────────────────────────── -->
<div class="toast-container" id="toast-container"></div>

<!-- ── MODAL PRODUIT ──────────────────────────────── -->
<div class="modal-overlay" id="modalProduit">
  <div class="modal">
    <div class="modal-title" id="modal-produit-title">➕ Nouveau Produit</div>
    <input type="hidden" id="edit-produit-id">
    <div class="form-grid">
      <div class="form-group" style="grid-column:1/-1"><label>Nom du produit *</label><input class="form-control" id="np-nom" placeholder="Ex: Riz Brisé 5kg"></div>
      <div class="form-group"><label>Catégorie *</label>
        <select class="form-control" id="np-cat">
          <option>Épicerie</option><option>Boissons</option><option>Produits laitiers</option><option>Boulangerie</option><option>Légumes</option>
        </select>
      </div>
      <div class="form-group"><label>Code-barres</label><input class="form-control" id="np-barcode" placeholder="EAN-13"></div>
      <div class="form-group"><label>Prix de vente (FCFA) *</label><input class="form-control" type="number" id="np-prix" min="0"></div>
      <div class="form-group"><label>Prix d'achat (FCFA) *</label><input class="form-control" type="number" id="np-achat" min="0"></div>
      <div class="form-group"><label>Stock initial</label><input class="form-control" type="number" id="np-stock" value="0" min="0"></div>
      <div class="form-group"><label>Seuil d'alerte</label><input class="form-control" type="number" id="np-seuil" value="5" min="0"></div>
      <div class="form-group"><label>Date de péremption</label><input class="form-control" type="date" id="np-peremption"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalProduit')">Annuler</button>
      <button class="btn btn-primary" id="btn-save-produit" onclick="saveProduit()">✓ Ajouter</button>
    </div>
  </div>
</div>

<!-- ── MODAL CLIENT ───────────────────────────────── -->
<div class="modal-overlay" id="modalClient">
  <div class="modal">
    <div class="modal-title" id="modal-client-title">👤 Nouveau Client</div>
    <input type="hidden" id="edit-client-id">
    <div class="form-grid">
      <div class="form-group"><label>Prénom *</label><input class="form-control" id="nc-prenom"></div>
      <div class="form-group"><label>Nom *</label><input class="form-control" id="nc-nom"></div>
      <div class="form-group"><label>Téléphone</label><input class="form-control" id="nc-tel"></div>
      <div class="form-group"><label>Email</label><input class="form-control" id="nc-email" type="email"></div>
      <div class="form-group" style="grid-column:1/-1"><label>Adresse</label><input class="form-control" id="nc-adresse"></div>
      <div class="form-group"><label>Plafond crédit (FCFA)</label><input class="form-control" type="number" id="nc-credit" value="0" min="0"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalClient')">Annuler</button>
      <button class="btn btn-primary" id="btn-save-client" onclick="saveClient()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- ── MODAL FOURNISSEUR ──────────────────────────── -->
<div class="modal-overlay" id="modalFournisseur">
  <div class="modal">
    <div class="modal-title" id="modal-fourn-title">🚚 Nouveau Fournisseur</div>
    <input type="hidden" id="edit-fourn-id">
    <div class="form-grid">
      <div class="form-group" style="grid-column:1/-1"><label>Nom société *</label><input class="form-control" id="nf-nom"></div>
      <div class="form-group"><label>Contact</label><input class="form-control" id="nf-contact"></div>
      <div class="form-group"><label>Spécialité</label>
        <select class="form-control" id="nf-spec">
          <option>Épicerie générale</option><option>Boissons</option><option>Produits frais</option><option>Produits laitiers</option>
        </select>
      </div>
      <div class="form-group"><label>Délai livraison (jours)</label><input class="form-control" type="number" id="nf-delai" value="3" min="1"></div>
      <div class="form-group"><label>Dette (FCFA)</label><input class="form-control" type="number" id="nf-dette" value="0" min="0"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalFournisseur')">Annuler</button>
      <button class="btn btn-primary" id="btn-save-fourn" onclick="saveFournisseur()">✓ Ajouter</button>
    </div>
  </div>
</div>

<!-- ── MODAL MOUVEMENT STOCK ──────────────────────── -->
<div class="modal-overlay" id="modalMvt">
  <div class="modal">
    <div class="modal-title">📦 Mouvement de Stock</div>
    <div class="form-grid">
      <div class="form-group" style="grid-column:1/-1"><label>Produit</label><select class="form-control" id="mvt-produit"></select></div>
      <div class="form-group"><label>Type</label>
        <select class="form-control" id="mvt-type">
          <option value="entree">➕ Entrée stock</option>
          <option value="ajustement">🔧 Ajustement inventaire</option>
          <option value="perte">❌ Perte / Casse</option>
        </select>
      </div>
      <div class="form-group"><label>Quantité</label><input class="form-control" type="number" id="mvt-qte" value="1" min="1"></div>
      <div class="form-group" style="grid-column:1/-1"><label>Commentaire</label><input class="form-control" id="mvt-note" placeholder="Motif..."></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalMvt')">Annuler</button>
      <button class="btn btn-primary" onclick="saveMouvement()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- ── MODAL EMPLOYÉ ──────────────────────────────── -->
<div class="modal-overlay" id="modalEmploye">
  <div class="modal">
    <div class="modal-title" id="modal-emp-title">👤 Nouvel Employé</div>
    <input type="hidden" id="edit-emp-id">
    <div class="form-grid">
      <div class="form-group"><label>Prénom *</label><input class="form-control" id="ne-prenom" oninput="genLogin()"></div>
      <div class="form-group"><label>Nom *</label><input class="form-control" id="ne-nom" oninput="genLogin()"></div>
      <div class="form-group"><label>Rôle *</label>
        <select class="form-control" id="ne-role">
          <option>Caissier</option><option>Magasinier</option><option>Gérant</option>
        </select>
      </div>
      <div class="form-group"><label>Téléphone</label><input class="form-control" id="ne-tel" placeholder="+221..."></div>
      <div class="form-group"><label>Login (auto-généré)</label><input class="form-control" id="ne-login" readonly style="opacity:.6"></div>
      <div class="form-group"><label>Mot de passe</label><input class="form-control" id="ne-pass" placeholder="Laisser vide = auto"></div>
    </div>
    <p style="font-size:12px;color:var(--text3);margin-top:8px">⚠️ Le mot de passe sera haché (bcrypt) avant stockage en base.</p>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalEmploye')">Annuler</button>
      <button class="btn btn-primary" id="btn-save-emp" onclick="saveEmploye()">✓ Créer le compte</button>
    </div>
  </div>
</div>

<!-- ── MODAL RAPPORT ──────────────────────────────── -->
<div class="modal-overlay" id="modalRapport">
  <div class="modal">
    <div class="modal-title">📤 Exporter les données</div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <a href="api/export.php?type=ventes"      class="btn btn-ghost" target="_blank">📊 Exporter les ventes (CSV)</a>
      <a href="api/export.php?type=produits"    class="btn btn-ghost" target="_blank">📦 Exporter les produits (CSV)</a>
      <a href="api/export.php?type=clients"     class="btn btn-ghost" target="_blank">👥 Exporter les clients (CSV)</a>
      <a href="api/export.php?type=fournisseurs"class="btn btn-ghost" target="_blank">🚚 Exporter les fournisseurs (CSV)</a>
    </div>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('modalRapport')">Fermer</button></div>
  </div>
</div>

<!-- ── MODAL CONFIRMATION SUPPRESSION ────────────── -->
<div class="modal-overlay" id="modalConfirmDel">
  <div class="modal" style="width:380px">
    <div class="modal-title">🗑️ Confirmer la suppression</div>
    <p style="color:var(--text2);font-size:14px" id="confirm-del-msg">Confirmer ?</p>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalConfirmDel')">Annuler</button>
      <button class="btn btn-danger" onclick="executeDelete()">🗑️ Supprimer</button>
    </div>
  </div>
</div>

<script>
// ── CONFIG utilisateur injectée depuis PHP ────────────────
const CURRENT_USER  = <?= json_encode($user, JSON_UNESCAPED_UNICODE) ?>;
const USER_PERMS    = <?= json_encode($perms, JSON_UNESCAPED_UNICODE) ?>;
const IS_ADMIN      = ['Administrateur','Gérant'].includes(CURRENT_USER.role);
const FIRST_TAB     = '<?= $first ?>';
</script>
<script src="assets/js/app.js"></script>

</body>
</html>
