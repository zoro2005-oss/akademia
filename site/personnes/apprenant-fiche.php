<?php
$pageTitle = 'Fiche apprenant | Akademia';
$active = 'apprenants';
$topbarTitle = 'Apprenants';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();
$id = get_entier('id', post_entier('id'));

$requete = $pdo->prepare('SELECT * FROM apprenants WHERE id = :id AND centre_id = :centre LIMIT 1');
$requete->execute(['id' => $id, 'centre' => $centreId]);
$apprenant = $requete->fetch();
if ($apprenant === false) {
    flash('error', 'Apprenant introuvable.');
    rediriger('personnes/apprenants.php');
}

$requeteInscription = $pdo->prepare("SELECT i.*, f.nom AS formation,
        COALESCE((SELECT SUM(p.montant) FROM paiements p WHERE p.inscription_id = i.id AND p.statut = 'valide'), 0) AS paye
    FROM inscriptions i JOIN formations f ON f.id = i.formation_id
    WHERE i.apprenant_id = :apprenant AND i.centre_id = :centre
    ORDER BY i.date_inscription DESC, i.id DESC LIMIT 1");
$requeteInscription->execute(['apprenant' => $id, 'centre' => $centreId]);
$inscription = $requeteInscription->fetch();

$requetePaiements = $pdo->prepare('SELECT p.* FROM paiements p JOIN inscriptions i ON i.id = p.inscription_id
    WHERE i.apprenant_id = :apprenant AND i.centre_id = :centre ORDER BY p.date_paiement DESC, p.id DESC LIMIT 10');
$requetePaiements->execute(['apprenant' => $id, 'centre' => $centreId]);
$paiements = $requetePaiements->fetchAll();

$requeteEvaluations = $pdo->prepare('SELECT e.* FROM evaluations e
    JOIN sessions s ON s.id = e.session_id JOIN formations f ON f.id = s.formation_id
    WHERE e.apprenant_id = :apprenant AND f.centre_id = :centre ORDER BY e.date_evaluation DESC, e.id DESC LIMIT 10');
$requeteEvaluations->execute(['apprenant' => $id, 'centre' => $centreId]);
$evaluations = $requeteEvaluations->fetchAll();

$activite = [];
foreach ($paiements as $paiement) {
    $activite[] = ['date' => $paiement['date_paiement'], 'evenement' => 'Paiement reçu', 'detail' => montant((int) $paiement['montant'])];
}
foreach ($evaluations as $evaluation) {
    $activite[] = ['date' => $evaluation['date_evaluation'], 'evenement' => 'Note saisie', 'detail' => $evaluation['module'] . ' · ' . rtrim(rtrim(number_format((float) $evaluation['note'], 2, ',', ''), '0'), ',') . '/20'];
}
usort($activite, static fn (array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));
$activite = array_slice($activite, 0, 10);

$initiales = mb_strtoupper(mb_substr($apprenant['prenom'], 0, 1) . mb_substr($apprenant['nom'], 0, 1));
$solde = $inscription !== false ? max(0, (int) $inscription['montant_total'] - (int) $inscription['paye']) : 0;
?>
<div class="page-head"><div><p class="eyebrow">Apprenants</p><h2>Fiche apprenant</h2><p class="muted">Consultez le dossier, la formation et la situation de l’apprenant.</p></div><a class="button" href="<?= e(url('personnes/apprenants-edit.php?nom=' . rawurlencode($apprenant['prenom'] . ' ' . $apprenant['nom']))) ?>"<?= modal_data_attributes($id, (string) ($apprenant['prenom'] . ' ' . $apprenant['nom'])) ?>>Modifier</a></div>
<section class="card">
  <div class="profile-head"><div class="avatar"><?= e($initiales) ?></div><div><h3><?= e($apprenant['prenom'] . ' ' . $apprenant['nom']) ?></h3><p class="muted">Matricule <?= e($apprenant['matricule']) ?></p></div><span class="badge statut-<?= e($apprenant['statut']) ?>"><?= e(libelle_statut($apprenant['statut'])) ?></span></div>
  <div class="detail-grid">
    <span>Téléphone</span><strong><?= e($apprenant['telephone'] ?: '—') ?></strong>
    <span>E-mail</span><strong><?= e($apprenant['email'] ?: '—') ?></strong>
    <span>Date de naissance</span><strong><?= e(date_fr($apprenant['date_naissance'])) ?></strong>
    <span>Formation</span><strong><?= e($inscription !== false ? $inscription['formation'] : '—') ?></strong>
    <span>Inscription</span><strong><?= e($inscription !== false ? date_fr($inscription['date_inscription']) : '—') ?></strong>
    <span>Frais de formation</span><strong><?= e($inscription !== false ? montant((int) $inscription['montant_total']) : '—') ?></strong>
    <span>Solde restant</span><strong><?= e($inscription !== false ? montant($solde) : '—') ?></strong>
  </div>
  <h3 class="section-title">Activité récente</h3>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Événement</th><th>Détail</th></tr></thead><tbody>
  <?php if ($activite === []): ?>
    <tr><td colspan="3"><div class="empty-state">Aucune activité enregistrée.</div></td></tr>
  <?php else: ?>
    <?php foreach ($activite as $ligne): ?>
    <tr><td><?= e(date_fr($ligne['date'])) ?></td><td><?= e($ligne['evenement']) ?></td><td><?= e($ligne['detail']) ?></td></tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
