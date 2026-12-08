<?php
$pageTitle = 'Fiche inscription | Akademia';
$active = 'inscriptions';
$topbarTitle = 'Inscriptions';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();
$id = get_entier('id', post_entier('id'));

$requete = $pdo->prepare("SELECT i.*, a.nom, a.prenom, a.matricule, a.telephone, a.email,
        f.nom AS formation, s.libelle AS session_libelle
    FROM inscriptions i
    JOIN apprenants a ON a.id = i.apprenant_id
    JOIN formations f ON f.id = i.formation_id
    LEFT JOIN sessions s ON s.id = i.session_id
    WHERE i.id = :id AND i.centre_id = :centre LIMIT 1");
$requete->execute(['id' => $id, 'centre' => $centreId]);
$inscription = $requete->fetch();
if ($inscription === false) {
    flash('error', 'Inscription introuvable.');
    rediriger('personnes/inscriptions.php');
}

$requetePaiements = $pdo->prepare('SELECT * FROM paiements WHERE inscription_id = :inscription AND centre_id = :centre
    ORDER BY date_paiement DESC, id DESC');
$requetePaiements->execute(['inscription' => $id, 'centre' => $centreId]);
$paiements = $requetePaiements->fetchAll();

$paye = 0;
foreach ($paiements as $paiement) {
    if ($paiement['statut'] === 'valide') {
        $paye += (int) $paiement['montant'];
    }
}
$solde = max(0, (int) $inscription['montant_total'] - $paye);
$initiales = mb_strtoupper(mb_substr($inscription['prenom'], 0, 1) . mb_substr($inscription['nom'], 0, 1));
?>
<div class="page-head"><div><p class="eyebrow">Inscriptions</p><h2>Fiche inscription</h2><p class="muted">Récapitulatif de l’inscription et de son état de paiement.</p></div><div class="actions-inline"><a class="button" href="<?= e(url('personnes/inscriptions-edit.php?nom=' . rawurlencode($inscription['prenom'] . ' ' . $inscription['nom']))) ?>"<?= modal_data_attributes($id, (string) ($inscription['prenom'] . ' ' . $inscription['nom'])) ?>>Modifier</a><a class="button primary" href="<?= e(url('finances/paiements.php?nom=' . rawurlencode($inscription['prenom'] . ' ' . $inscription['nom']))) ?>"<?= modal_data_attributes($id, (string) ($inscription['prenom'] . ' ' . $inscription['nom']), 'inscription_id') ?>>Enregistrer un paiement</a></div></div>
<section class="card">
  <div class="profile-head"><div class="avatar"><?= e($initiales) ?></div><div><h3>INS-<?= str_pad((string) $id, 4, '0', STR_PAD_LEFT) ?> · <?= e($inscription['prenom'] . ' ' . $inscription['nom']) ?></h3><p class="muted"><?= e($inscription['formation']) ?><?= $inscription['session_libelle'] ? ' · ' . e($inscription['session_libelle']) : '' ?></p></div><span class="badge statut-<?= e($inscription['statut']) ?>"><?= e(libelle_statut($inscription['statut'])) ?></span></div>
  <div class="detail-grid">
    <span>Téléphone</span><strong><?= e($inscription['telephone'] ?: '—') ?></strong>
    <span>E-mail</span><strong><?= e($inscription['email'] ?: '—') ?></strong>
    <span>Matricule</span><strong><?= e($inscription['matricule']) ?></strong>
    <span>Inscription</span><strong><?= e(date_fr($inscription['date_inscription'])) ?></strong>
    <span>Frais de formation</span><strong><?= e(montant((int) $inscription['montant_total'])) ?></strong>
    <span>Payé</span><strong><?= e(montant($paye)) ?></strong>
    <span>Solde restant</span><strong><?= e(montant($solde)) ?></strong>
  </div>
  <h3 class="section-title">Paiements</h3>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Motif</th><th>Mode</th><th>Montant</th><th>Reçu</th><th>Statut</th></tr></thead><tbody>
  <?php if ($paiements === []): ?>
    <tr><td colspan="6"><div class="empty-state">Aucun paiement enregistré.</div></td></tr>
  <?php else: ?>
    <?php foreach ($paiements as $paiement): ?>
    <tr><td><?= e(date_fr($paiement['date_paiement'])) ?></td><td><?= e($paiement['motif']) ?></td><td><?= e(ucfirst(str_replace('_', ' ', $paiement['mode']))) ?></td><td><?= e(montant((int) $paiement['montant'])) ?></td><td><a href="<?= e(url('finances/paiement-recu.php?nom=' . rawurlencode($paiement['reference_recu']))) ?>"<?= modal_data_attributes((int) $paiement['id'], (string) $paiement['reference_recu']) ?>><?= e($paiement['reference_recu']) ?></a></td><td><span class="badge statut-<?= e($paiement['statut']) ?>"><?= e(libelle_statut($paiement['statut'])) ?></span></td></tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
