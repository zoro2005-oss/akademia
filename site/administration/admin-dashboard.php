<?php
$pageTitle = 'Administration | Akademia';
$active = '';
$topbarTitle = 'Administration générale';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Administration générale';
require __DIR__ . '/../includes/layout-top.php';

exiger_super_admin();
$pdo = db();

$totaux = $pdo->query("SELECT
        COUNT(*) AS centres,
        SUM(statut = 'actif') AS actifs,
        SUM(statut = 'essai') AS essai,
        SUM(statut = 'suspendu') AS suspendus
    FROM centres")->fetch();
$nbUtilisateurs = (int) $pdo->query('SELECT COUNT(*) AS total FROM utilisateurs')->fetch()['total'];
$moisDebut = date('Y-m-01');
$requeteAbonnements = $pdo->prepare("SELECT SUM(statut = 'actif') AS actifs,
        COALESCE(SUM(CASE WHEN statut = 'actif' AND date_debut >= :debut THEN montant END), 0) AS revenus
    FROM abonnements");
$requeteAbonnements->execute(['debut' => $moisDebut]);
$abonnements = $requeteAbonnements->fetch();

$dernieres = $pdo->query("SELECT i.date_inscription, i.montant_total, i.statut, a.nom, a.prenom, f.nom AS formation, c.nom AS centre
    FROM inscriptions i
    JOIN apprenants a ON a.id = i.apprenant_id
    JOIN formations f ON f.id = i.formation_id
    JOIN centres c ON c.id = i.centre_id
    ORDER BY i.date_inscription DESC, i.id DESC LIMIT 5")->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Administration générale</p><h2>Administration</h2><p class="muted">Vue d’ensemble de la plateforme Akademia.</p></div><span class="page-meta">Mis à jour aujourd’hui</span></div>
<div class="stats">
  <div class="stat"><div class="stat-top"><span>Centres</span><span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-3"/><path d="M9 9h.01M9 12h.01M9 15h.01M9 18h.01"/></svg></span></div><strong><?= (int) $totaux['centres'] ?></strong><small><?= (int) $totaux['actifs'] ?> actifs · <?= (int) $totaux['essai'] ?> en essai</small></div>
  <div class="stat"><div class="stat-top"><span>Utilisateurs</span><span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-1a4 4 0 0 0-3-3.87M16 3.13a3.5 3.5 0 0 1 0 6.75"/></svg></span></div><strong><?= $nbUtilisateurs ?></strong><small>Tous centres confondus</small></div>
  <div class="stat"><div class="stat-top"><span>Abonnements actifs</span><span class="stat-icon"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20"/></svg></span></div><strong><?= (int) $abonnements['actifs'] ?></strong><small>Formules en cours</small></div>
  <div class="stat"><div class="stat-top"><span>Revenus du mois</span><span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M21 12V7.5A1.5 1.5 0 0 0 19.5 6h-15A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h15a1.5 1.5 0 0 0 1.5-1.5V15"/><path d="M16 12h6v3h-6a1.5 1.5 0 0 1 0-3Z"/></svg></span></div><strong><?= e(montant((int) $abonnements['revenus'])) ?></strong><small>Abonnements démarrés ce mois</small></div>
</div>
<div class="dashboard-group">
  <div class="group-section"><div class="columns">
    <section class="card"><div class="card-head"><h3>Répartition des centres</h3></div>
      <div class="detail-grid">
        <span>Centres actifs</span><strong><?= (int) $totaux['actifs'] ?></strong>
        <span>Centres en essai</span><strong><?= (int) $totaux['essai'] ?></strong>
        <span>Centres suspendus</span><strong><?= (int) $totaux['suspendus'] ?></strong>
      </div>
    </section>
    <section class="card"><div class="card-head"><h3>Raccourcis</h3></div><div class="quick-links"><a href="<?= e(url('administration/admin-centres.php')) ?>"><span class="quick-link-left"><span class="quick-link-icon"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-3"/><path d="M9 9h.01M9 12h.01M9 15h.01M9 18h.01"/></svg></span>Gérer les centres</span><span class="quick-link-arrow"><svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.6"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></a><a href="<?= e(url('administration/admin-abonnements.php')) ?>"><span class="quick-link-left"><span class="quick-link-icon"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2.5"/><path d="M2 10h20"/></svg></span>Voir les abonnements</span><span class="quick-link-arrow"><svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.6"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></a></div></section>
  </div></div>
  <div class="group-section"><section class="card"><div class="card-head"><h3>Dernières inscriptions</h3><a href="<?= e(url('personnes/inscriptions.php')) ?>">Tout voir</a></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Apprenant</th><th>Centre</th><th>Formation</th><th>Montant</th><th>Statut</th></tr></thead><tbody>
  <?php if ($dernieres === []): ?>
    <tr><td colspan="6"><div class="empty-state">Aucune inscription enregistrée.</div></td></tr>
  <?php else: ?>
    <?php foreach ($dernieres as $inscription): ?>
    <tr><td><?= e(date_fr($inscription['date_inscription'])) ?></td><td><?= e($inscription['prenom'] . ' ' . $inscription['nom']) ?></td><td><?= e($inscription['centre']) ?></td><td><?= e($inscription['formation']) ?></td><td><?= e(montant((int) $inscription['montant_total'])) ?></td><td><span class="badge statut-<?= e($inscription['statut']) ?>"><?= e(libelle_statut($inscription['statut'])) ?></span></td></tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div></section></div>
</div>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
