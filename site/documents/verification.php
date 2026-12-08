<?php
$pageTitle = 'Vérification de document | Akademia';
$active = '';
$topbarTitle = 'Vérification publique';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Vérification publique de documents';
require __DIR__ . '/../includes/layout-top.php';

$reference = trim((string) ($_GET['reference'] ?? ''));
$document = null;
$rechercheEffectuee = false;

if ($reference !== '') {
    $rechercheEffectuee = true;
    $requete = db()->prepare("SELECT d.*, a.nom, a.prenom, m.nom AS modele, c.nom AS centre,
            (SELECT f.nom FROM inscriptions i JOIN formations f ON f.id = i.formation_id
                WHERE i.apprenant_id = d.apprenant_id ORDER BY i.date_inscription DESC LIMIT 1) AS formation
        FROM documents d
        LEFT JOIN apprenants a ON a.id = d.apprenant_id
        LEFT JOIN modeles_documents m ON m.id = d.modele_id
        JOIN centres c ON c.id = d.centre_id
        WHERE d.reference = :reference LIMIT 1");
    $requete->execute(['reference' => $reference]);
    $document = $requete->fetch();
}
?>
<div class="verification-wrap"><section class="card verification-card">
  <div class="verification-icon">✓</div>
  <p class="eyebrow">Akademia · Vérification publique</p>
  <h2>Vérifier un document</h2>
  <p class="muted">Vérifiez l’authenticité d’un document officiel Akademia.</p>
  <form method="get" action="<?= e(url('documents/verification.php')) ?>">
    <div class="field"><label for="reference">Référence du document</label><input id="reference" name="reference" type="text" value="<?= e($reference) ?>" placeholder="Ex. DOC-2026-001" required></div>
    <button class="button primary" type="submit">Vérifier</button>
  </form>
  <?php if ($rechercheEffectuee): ?>
    <?php if ($document === null): ?>
    <div class="verification-result"><h3>Document introuvable</h3><p>Aucun document ne correspond à la référence <strong><?= e($reference) ?></strong>.</p></div>
    <?php elseif ($document['statut'] === 'annule'): ?>
    <div class="verification-result"><span class="badge statut-annule">Document annulé</span><h3><?= e($document['modele'] ?: 'Document') ?></h3><p>Ce document a été annulé et n’est plus valable.</p></div>
    <?php else: ?>
    <div class="verification-result">
      <span class="badge statut-valide">Document vérifié</span>
      <h3><?= e($document['modele'] ?: 'Document officiel') ?></h3>
      <p><strong><?= e($document['prenom'] ? $document['prenom'] . ' ' . $document['nom'] : 'Bénéficiaire') ?></strong><br><?= e($document['formation'] ?: '—') ?> · <?= e($document['centre']) ?></p>
      <small>Émis le <?= e(date_fr($document['date_emission'])) ?> · Réf. <?= e($document['reference']) ?></small>
    </div>
    <?php endif; ?>
  <?php endif; ?>
  <a href="<?= e(url('accueil.php')) ?>">Retour à l’accueil</a>
</section></div>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
