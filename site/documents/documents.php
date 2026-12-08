<?php
$pageTitle = 'Documents | Akademia';
$active = 'documents';
$topbarTitle = 'Documents';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$requeteApprenants = $pdo->prepare('SELECT id, nom, prenom, matricule FROM apprenants WHERE centre_id = :centre ORDER BY nom, prenom');
$requeteApprenants->execute(['centre' => $centreId]);
$apprenants = $requeteApprenants->fetchAll();
$idsApprenants = array_map(static fn (array $a): int => (int) $a['id'], $apprenants);

$requeteModeles = $pdo->prepare('SELECT id, nom FROM modeles_documents WHERE centre_id = :centre AND actif = 1 ORDER BY nom');
$requeteModeles->execute(['centre' => $centreId]);
$modeles = $requeteModeles->fetchAll();
$idsModeles = array_map(static fn (array $m): int => (int) $m['id'], $modeles);

$erreurs = [];
$apprenantId = 0;
$modeleId = 0;
$dateEmission = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    if (post_valeur('action') === 'annuler') {
        $idDocument = post_entier('document_id');
        $annulation = $pdo->prepare("UPDATE documents SET statut = 'annule' WHERE id = :id AND centre_id = :centre");
        $annulation->execute(['id' => $idDocument, 'centre' => $centreId]);
        flash('success', 'Le document a été annulé.');
        rediriger('documents/documents.php');
    }

    $apprenantId = post_entier('apprenant_id');
    $modeleId = post_entier('modele_id');
    $dateEmission = post_valeur('date_emission', date('Y-m-d'));

    if ($apprenantId !== 0 && !in_array($apprenantId, $idsApprenants, true)) {
        $erreurs[] = 'L’apprenant sélectionné est invalide.';
    }
    if (!in_array($modeleId, $idsModeles, true)) {
        $erreurs[] = 'Veuillez sélectionner un modèle de document.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateEmission)) {
        $erreurs[] = 'La date d’émission est invalide.';
    }

    if ($erreurs === []) {
        $reference = generer_reference('documents', 'reference', 'DOC', $centreId);
        $code = bin2hex(random_bytes(16));
        $insertion = $pdo->prepare("INSERT INTO documents (centre_id, apprenant_id, modele_id, reference, date_emission, statut, code_verification)
            VALUES (:centre, :apprenant, :modele, :reference, :date, 'valide', :code)");
        $insertion->execute([
            'centre' => $centreId, 'apprenant' => $apprenantId ?: null, 'modele' => $modeleId,
            'reference' => $reference, 'date' => $dateEmission, 'code' => $code,
        ]);
        flash('success', 'Le document ' . $reference . ' a été généré.');
        rediriger('documents/documents.php');
    }
}

$recherche = trim((string) ($_GET['q'] ?? ''));
$statutFiltre = in_array($_GET['statut'] ?? '', ['valide', 'annule'], true) ? $_GET['statut'] : '';

$sql = 'SELECT d.*, a.nom, a.prenom, a.matricule, m.nom AS modele
    FROM documents d
    LEFT JOIN apprenants a ON a.id = d.apprenant_id
    LEFT JOIN modeles_documents m ON m.id = d.modele_id
    WHERE d.centre_id = :centre';
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (d.reference LIKE :r1 OR a.nom LIKE :r2 OR a.prenom LIKE :r3 OR m.nom LIKE :r4)';
    $motif = '%' . $recherche . '%';
    $parametres += ['r1' => $motif, 'r2' => $motif, 'r3' => $motif, 'r4' => $motif];
}
if ($statutFiltre !== '') {
    $sql .= ' AND d.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY d.date_emission DESC, d.id DESC';
$requete = $pdo->prepare($sql);
$requete->execute($parametres);
$documents = $requete->fetchAll();
?>
<div class="page-head"><div><p class="eyebrow">Documents</p><h2>Documents</h2><p class="muted">Générez et suivez les documents officiels du centre.</p></div></div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Générer un document</h3></div>
  <?php if ($modeles === []): ?>
  <div class="empty-state">Aucun modèle actif. <a href="<?= e(url('documents/modeles-documents.php')) ?>">Créer un modèle</a>.</div>
  <?php else: ?>
  <form method="post" action="<?= e(url('documents/documents.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="modele_id">Modèle <span class="required">*</span></label><select id="modele_id" name="modele_id" required><option value="">Sélectionner…</option><?php foreach ($modeles as $modele): ?><option value="<?= (int) $modele['id'] ?>" <?= $modeleId === (int) $modele['id'] ? 'selected' : '' ?>><?= e($modele['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="apprenant_id">Apprenant</label><select id="apprenant_id" name="apprenant_id"><option value="0">— Aucun —</option><?php foreach ($apprenants as $apprenant): ?><option value="<?= (int) $apprenant['id'] ?>" <?= $apprenantId === (int) $apprenant['id'] ? 'selected' : '' ?>><?= e($apprenant['prenom'] . ' ' . $apprenant['nom'] . ' · ' . $apprenant['matricule']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="date_emission">Date d’émission <span class="required">*</span></label><input id="date_emission" name="date_emission" type="date" value="<?= e($dateEmission) ?>" required></div>
    </div>
    <div class="form-actions"><button type="submit" class="button primary">Générer le document</button></div>
  </form>
  <?php endif; ?>
</section>
<section class="card">
  <div class="card-head"><h3>Documents générés</h3> <?= count($documents) ?> document<?= count($documents) > 1 ? 's' : '' ?></div>
  <form method="get" action="<?= e(url('documents/documents.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Référence, apprenant, modèle…"></div>
    <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><option value="">Tous</option><option value="valide" <?= $statutFiltre === 'valide' ? 'selected' : '' ?>>Validé</option><option value="annule" <?= $statutFiltre === 'annule' ? 'selected' : '' ?>>Annulé</option></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
  <div class="table-wrap"><table><thead><tr><th>Référence</th><th>Document</th><th>Apprenant</th><th>Date</th><th>Statut</th><th></th></tr></thead><tbody>
  <?php if ($documents === []): ?>
    <tr><td colspan="6"><div class="empty-state">Aucun document généré.</div></td></tr>
  <?php else: ?>
    <?php foreach ($documents as $document): ?>
    <tr>
      <td><span class="cell-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg></span><span class="cell-main"><?= e($document['reference']) ?></span></td>
      <td><?= e($document['modele'] ?: '—') ?></td>
      <td><?= $document['nom'] ? e($document['prenom'] . ' ' . $document['nom']) : '<span class="muted">—</span>' ?></td>
      <td><?= e(date_fr($document['date_emission'])) ?></td>
      <td><span class="badge statut-<?= e($document['statut']) ?>"><?= e(libelle_statut($document['statut'])) ?></span></td>
      <td><div class="actions-inline"><a class="button" href="<?= e(url('documents/document-pdf.php?nom=' . rawurlencode($document['reference']))) ?>"<?= modal_data_attributes((int) $document['id'], (string) $document['reference']) ?>>Voir</a><?php if ($document['statut'] === 'valide'): ?><form method="post" action="<?= e(url('documents/documents.php')) ?>" onsubmit="return confirm('Annuler ce document ?');"><?= csrf_field() ?><input type="hidden" name="action" value="annuler"><input type="hidden" name="document_id" value="<?= (int) $document['id'] ?>"><button class="button btn-danger" type="submit">Annuler</button></form><?php endif; ?></div></td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
