<?php
$pageTitle = 'Tableau de bord | Akademia';
$active = 'dashboard';
$topbarTitle = 'Centre de formation';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$apprenants = (int) $pdo->query('SELECT COUNT(*) FROM apprenants WHERE centre_id = ' . $centreId)->fetchColumn();
$formationsActives = (int) $pdo->query("SELECT COUNT(*) FROM formations WHERE centre_id = " . $centreId . " AND statut = 'active'")->fetchColumn();

$requeteInscriptionsMois = $pdo->prepare("SELECT COUNT(*) FROM inscriptions WHERE centre_id = :centre AND date_inscription >= :debut");
$requeteInscriptionsMois->execute(['centre' => $centreId, 'debut' => date('Y-m-01')]);
$inscriptionsMois = (int) $requeteInscriptionsMois->fetchColumn();

$requeteReste = $pdo->prepare("SELECT
    COALESCE((SELECT SUM(montant_total) FROM inscriptions WHERE centre_id = :centre AND statut <> 'annulee'), 0)
    - COALESCE((SELECT SUM(p.montant) FROM paiements p JOIN inscriptions i ON i.id = p.inscription_id WHERE i.centre_id = :centre2 AND p.statut = 'valide'), 0) AS reste");
$requeteReste->execute(['centre' => $centreId, 'centre2' => $centreId]);
$resteAEncaisser = max(0, (int) $requeteReste->fetchColumn());

$requeteRecentes = $pdo->prepare("SELECT i.id, i.date_inscription, i.montant_total, i.statut,
        a.nom, a.prenom, f.nom AS formation
    FROM inscriptions i
    JOIN apprenants a ON a.id = i.apprenant_id
    JOIN formations f ON f.id = i.formation_id
    WHERE i.centre_id = :centre
    ORDER BY i.date_inscription DESC, i.id DESC
    LIMIT 5");
$requeteRecentes->execute(['centre' => $centreId]);
$dernieresInscriptions = $requeteRecentes->fetchAll();

$requeteActivite = $pdo->prepare("SELECT DATE_FORMAT(date_inscription, '%Y-%m') AS mois, COUNT(*) AS total
    FROM inscriptions
    WHERE centre_id = :centre AND date_inscription >= :debut
    GROUP BY mois");
$requeteActivite->execute(['centre' => $centreId, 'debut' => date('Y-m-01', strtotime('-8 months'))]);
$activite = [];
foreach ($requeteActivite->fetchAll() as $ligne) {
    $activite[$ligne['mois']] = (int) $ligne['total'];
}
$barres = [];
$maximumActivite = 1;
for ($i = 8; $i >= 0; $i--) {
    $mois = date('Y-m', strtotime('-' . $i . ' months'));
    $barres[$mois] = $activite[$mois] ?? 0;
    $maximumActivite = max($maximumActivite, $barres[$mois]);
}
?>
<div class="page-head"><div><p class="eyebrow"><?= e($centreNom !== '' ? $centreNom : 'Centre de formation') ?></p><h2>Tableau de bord</h2><p class="muted">Les indicateurs essentiels de votre centre en un coup d’œil.</p></div><span class="page-meta">Mis à jour aujourd’hui</span></div>
<div class="stats">
  <div class="stat"><div class="stat-top"><span>Apprenants</span><span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-1a4 4 0 0 0-3-3.87M16 3.13a3.5 3.5 0 0 1 0 6.75"/></svg></span></div><strong><?= $apprenants ?></strong><small>Inscrits au centre</small></div>
  <div class="stat"><div class="stat-top"><span>Formations actives</span><span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v4c0 0 2.5 2 6 2s6-2 6-2v-4"/></svg></span></div><strong><?= $formationsActives ?></strong><small>Catalogue pédagogique</small></div>
  <div class="stat"><div class="stat-top"><span>Inscriptions ce mois</span><span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5M10 15l5.5-5.5a1 1 0 0 1 1.4 1.4L11.5 16.5 9 17l1-2Z"/></svg></span></div><strong><?= $inscriptionsMois ?></strong><small><?= e(date('F Y')) ?></small></div>
  <div class="stat"><div class="stat-top"><span>Reste à encaisser</span><span class="stat-icon"><svg viewBox="0 0 24 24"><path d="M21 12V7.5A1.5 1.5 0 0 0 19.5 6h-15A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h15a1.5 1.5 0 0 0 1.5-1.5V15"/><path d="M16 12h6v3h-6a1.5 1.5 0 0 1 0-3Z"/></svg></span></div><strong><?= e(montant($resteAEncaisser)) ?></strong><small>Solde des inscriptions</small></div>
</div>
<div class="dashboard-group">
  <div class="group-section"><div class="columns">
    <section class="card"><div class="card-head"><h3>Activité récente</h3><span class="page-meta">9 derniers mois</span></div><div class="chart"><div class="chart-line"></div><div class="chart-line"></div><div class="chart-line"></div><div class="chart-bars"><?php foreach ($barres as $total): ?><i style="height:<?= max(4, (int) round($total / $maximumActivite * 100)) ?>%" title="<?= $total ?> inscription(s)"></i><?php endforeach; ?></div></div><div class="legend"><span class="legend-item"><span class="legend-dot"></span>Inscriptions par mois</span></div></section>
    <section class="card"><div class="card-head"><h3>Raccourcis</h3></div><div class="quick-links"><a href="<?= e(url('personnes/apprenants.php')) ?>"><span class="quick-link-left"><span class="quick-link-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-1a4 4 0 0 0-3-3.87M16 3.13a3.5 3.5 0 0 1 0 6.75"/></svg></span>Gérer les apprenants</span><span class="quick-link-arrow">→</span></a><a href="<?= e(url('personnes/inscriptions.php')) ?>"><span class="quick-link-left"><span class="quick-link-icon"><svg viewBox="0 0 24 24"><path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5M10 15l5.5-5.5a1 1 0 0 1 1.4 1.4L11.5 16.5 9 17l1-2Z"/></svg></span>Suivre les inscriptions</span><span class="quick-link-arrow">→</span></a><a href="<?= e(url('finances/paiements.php')) ?>"><span class="quick-link-left"><span class="quick-link-icon"><svg viewBox="0 0 24 24"><path d="M21 12V7.5A1.5 1.5 0 0 0 19.5 6h-15A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h15a1.5 1.5 0 0 0 1.5-1.5V15"/><path d="M16 12h6v3h-6a1.5 1.5 0 0 1 0-3Z"/></svg></span>Enregistrer un paiement</span><span class="quick-link-arrow">→</span></a><a href="<?= e(url('finances/rapports.php')) ?>"><span class="quick-link-left"><span class="quick-link-icon"><svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 16 4-6 4 3 5-8"/></svg></span>Consulter les rapports</span><span class="quick-link-arrow">→</span></a></div></section>
  </div></div>
  <div class="group-section"><section class="card"><div class="card-head"><h3>Dernières inscriptions</h3><a href="<?= e(url('personnes/inscriptions.php')) ?>">Tout voir</a></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Apprenant</th><th>Formation</th><th>Montant</th><th>Statut</th></tr></thead><tbody>
  <?php if ($dernieresInscriptions === []): ?>
    <tr><td colspan="5"><div class="empty-state">Aucune inscription pour le moment. <a href="<?= e(url('personnes/inscriptions-create.php')) ?>">Créer la première</a>.</div></td></tr>
  <?php else: ?>
    <?php foreach ($dernieresInscriptions as $inscription): ?>
    <tr><td><?= e(date_fr($inscription['date_inscription'])) ?></td><td><?= e($inscription['prenom'] . ' ' . $inscription['nom']) ?></td><td><?= e($inscription['formation']) ?></td><td><?= e(montant((int) $inscription['montant_total'])) ?></td><td><span class="badge statut-<?= e($inscription['statut']) ?>"><?= e(libelle_statut($inscription['statut'])) ?></span></td></tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div></section></div>
</div>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
