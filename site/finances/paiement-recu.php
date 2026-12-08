<?php
$pageTitle = 'Reçu de paiement | Akademia';
$active = 'paiements';
$topbarTitle = 'Paiements';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));

$requete = db()->prepare("SELECT p.*, a.nom, a.prenom, a.matricule, f.nom AS formation, i.id AS inscription
    FROM paiements p
    JOIN inscriptions i ON i.id = p.inscription_id
    JOIN apprenants a ON a.id = i.apprenant_id
    JOIN formations f ON f.id = i.formation_id
    WHERE p.id = :id AND p.centre_id = :centre LIMIT 1");
$requete->execute(['id' => $id, 'centre' => $centreId]);
$paiement = $requete->fetch();
if ($paiement === false) {
    flash('error', 'Paiement introuvable.');
    rediriger('finances/paiements.php');
}
?>
<div class="page-head"><div><p class="eyebrow">Paiements</p><h2>Reçu de paiement</h2><p class="muted">Aperçu du reçu remis après enregistrement d’un règlement.</p></div><div class="actions-inline"><a class="button" href="<?= e(url('personnes/inscription-fiche.php?nom=' . rawurlencode($paiement['prenom'] . ' ' . $paiement['nom']))) ?>"<?= modal_data_attributes((int) $paiement['inscription'], (string) ($paiement['prenom'] . ' ' . $paiement['nom'])) ?>>Voir l’inscription</a><button class="button" onclick="window.print()">Imprimer</button></div></div>
<section class="card receipt">
  <div class="receipt-brand"><?= e($centreNom !== '' ? $centreNom : 'Akademia') ?><span>Centre de formation</span></div>
  <div class="receipt-number">REÇU N° <?= e($paiement['reference_recu']) ?></div>
  <hr>
  <h3>Reçu de règlement</h3>
  <?php if ($paiement['statut'] === 'annule'): ?><p><span class="badge statut-annule">Paiement annulé</span></p><?php endif; ?>
  <p>Nous reconnaissons avoir reçu de <strong><?= e($paiement['prenom'] . ' ' . $paiement['nom']) ?></strong> la somme de <strong><?= e(montant((int) $paiement['montant'])) ?></strong>.</p>
  <div class="detail-grid">
    <span>Matricule</span><strong><?= e($paiement['matricule']) ?></strong>
    <span>Formation</span><strong><?= e($paiement['formation']) ?></strong>
    <span>Motif</span><strong><?= e($paiement['motif']) ?></strong>
    <span>Mode de paiement</span><strong><?= e(ucfirst(str_replace('_', ' ', $paiement['mode']))) ?></strong>
    <span>Date</span><strong><?= e(date_fr($paiement['date_paiement'])) ?></strong>
  </div>
  <p class="note">Document généré le <?= e(date_heure_fr(date('Y-m-d H:i:s'))) ?>.</p>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
