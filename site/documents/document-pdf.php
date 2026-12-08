<?php
$pageTitle = 'Aperçu du document | Akademia';
$active = 'documents';
$topbarTitle = 'Documents';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$id = get_entier('id', post_entier('id'));

$requete = db()->prepare("SELECT d.*, a.nom, a.prenom, a.matricule, m.nom AS modele, m.texte_pied_page,
        (SELECT f.nom FROM inscriptions i JOIN formations f ON f.id = i.formation_id
            WHERE i.apprenant_id = d.apprenant_id ORDER BY i.date_inscription DESC LIMIT 1) AS formation
    FROM documents d
    LEFT JOIN apprenants a ON a.id = d.apprenant_id
    LEFT JOIN modeles_documents m ON m.id = d.modele_id
    WHERE d.id = :id AND d.centre_id = :centre LIMIT 1");
$requete->execute(['id' => $id, 'centre' => $centreId]);
$document = $requete->fetch();
if ($document === false) {
    flash('error', 'Document introuvable.');
    rediriger('documents/documents.php');
}
?>
<div class="page-head"><div><p class="eyebrow">Documents</p><h2>Aperçu du document</h2><p class="muted">Aperçu d’un document officiel généré par le centre.</p></div><div class="actions-inline"><a class="button" href="<?= e(url('documents/documents.php')) ?>">← Retour</a><button class="button" onclick="window.print()">Imprimer / PDF</button></div></div>
<article class="card certificate">
  <div class="certificate-mark"><?= e($centreNom !== '' ? $centreNom : 'Akademia') ?></div>
  <p class="eyebrow">Centre de formation</p>
  <h2><?= e($document['modele'] ?: 'Document officiel') ?></h2>
  <?php if ($document['statut'] === 'annule'): ?><p><span class="badge statut-annule">Document annulé</span></p><?php endif; ?>
  <p>Le centre atteste que</p>
  <h3><?= e($document['prenom'] ? $document['prenom'] . ' ' . $document['nom'] : 'Bénéficiaire') ?></h3>
  <?php if ($document['matricule']): ?><p class="muted">Matricule <?= e($document['matricule']) ?></p><?php endif; ?>
  <p>a suivi avec succès la formation</p>
  <strong><?= e($document['formation'] ?: '—') ?></strong>
  <p>Fait le <?= e(date_fr($document['date_emission'])) ?></p>
  <div class="qr-placeholder">Réf.<br><?= e($document['reference']) ?></div>
  <small>Code de vérification : <?= e($document['code_verification']) ?></small>
  <?php if ($document['texte_pied_page']): ?><p class="note"><?= e($document['texte_pied_page']) ?></p><?php endif; ?>
</article>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
