<?php
$pageTitle = 'Paiements | Akademia';
$active = 'paiements';
$topbarTitle = 'Paiements';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();
$modes = ['especes', 'wave', 'orange_money', 'virement', 'cheque', 'carte'];
$statutsPaiement = ['valide', 'a_rapprocher', 'annule'];

$requeteInscriptions = $pdo->prepare("SELECT i.id, i.montant_total, a.nom, a.prenom, f.nom AS formation,
        COALESCE((SELECT SUM(p.montant) FROM paiements p WHERE p.inscription_id = i.id AND p.statut = 'valide'), 0) AS paye
    FROM inscriptions i JOIN apprenants a ON a.id = i.apprenant_id JOIN formations f ON f.id = i.formation_id
    WHERE i.centre_id = :centre AND i.statut <> 'annulee' ORDER BY a.nom, a.prenom");
$requeteInscriptions->execute(['centre' => $centreId]);
$inscriptions = $requeteInscriptions->fetchAll();
$idsInscriptions = array_map(static fn (array $i): int => (int) $i['id'], $inscriptions);

$erreurs = [];
$inscriptionId = get_entier('inscription_id', post_entier('inscription_id'));
$datePaiement = date('Y-m-d');
$motif = 'Frais de formation';
$mode = 'especes';
$montantPaiement = 0;
$statutPaiement = 'valide';
$reference = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_valeur('action') !== 'ouvrir') {
    verifier_csrf();

    if (post_valeur('action') === 'annuler') {
        $idPaiement = post_entier('paiement_id');
        $annulation = $pdo->prepare("UPDATE paiements SET statut = 'annule' WHERE id = :id AND centre_id = :centre");
        $annulation->execute(['id' => $idPaiement, 'centre' => $centreId]);
        flash('success', 'Le paiement a été annulé.');
        rediriger('finances/paiements.php');
    }

    $inscriptionId = post_entier('inscription_id');
    $datePaiement = post_valeur('date_paiement', date('Y-m-d'));
    $motif = post_valeur('motif', 'Frais de formation');
    $mode = in_array($_POST['mode'] ?? '', $modes, true) ? $_POST['mode'] : 'especes';
    $montantPaiement = max(0, post_entier('montant'));
    $statutPaiement = in_array($_POST['statut'] ?? '', $statutsPaiement, true) ? $_POST['statut'] : 'valide';

    if (!in_array($inscriptionId, $idsInscriptions, true)) {
        $erreurs[] = 'Veuillez sélectionner une inscription valide.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datePaiement)) {
        $erreurs[] = 'La date de paiement est invalide.';
    }
    if ($montantPaiement <= 0) {
        $erreurs[] = 'Le montant doit être supérieur à zéro.';
    }
    if ($motif === '') {
        $erreurs[] = 'Le motif est obligatoire.';
    }

    if ($erreurs === []) {
        $reference = generer_reference('paiements', 'reference_recu', 'RC', $centreId);
        $insertion = $pdo->prepare('INSERT INTO paiements (centre_id, inscription_id, date_paiement, motif, mode, montant, reference_recu, statut)
            VALUES (:centre, :inscription, :date, :motif, :mode, :montant, :reference, :statut)');
        $insertion->execute([
            'centre' => $centreId, 'inscription' => $inscriptionId, 'date' => $datePaiement, 'motif' => $motif,
            'mode' => $mode, 'montant' => $montantPaiement, 'reference' => $reference, 'statut' => $statutPaiement,
        ]);
        flash('success', 'Le paiement a été enregistré (reçu ' . $reference . ').');
        rediriger('finances/paiements.php');
    }
}

$recherche = trim((string) ($_GET['q'] ?? ''));
$statutFiltre = in_array($_GET['statut'] ?? '', $statutsPaiement, true) ? $_GET['statut'] : '';

$sql = "SELECT p.*, a.nom, a.prenom, f.nom AS formation
    FROM paiements p
    JOIN inscriptions i ON i.id = p.inscription_id
    JOIN apprenants a ON a.id = i.apprenant_id
    JOIN formations f ON f.id = i.formation_id
    WHERE p.centre_id = :centre";
$parametres = ['centre' => $centreId];
if ($recherche !== '') {
    $sql .= ' AND (a.nom LIKE :r1 OR a.prenom LIKE :r2 OR p.reference_recu LIKE :r3 OR p.motif LIKE :r4)';
    $motifRecherche = '%' . $recherche . '%';
    $parametres += ['r1' => $motifRecherche, 'r2' => $motifRecherche, 'r3' => $motifRecherche, 'r4' => $motifRecherche];
}
if ($statutFiltre !== '') {
    $sql .= ' AND p.statut = :statut';
    $parametres['statut'] = $statutFiltre;
}
$sql .= ' ORDER BY p.date_paiement DESC, p.id DESC';
$requete = $pdo->prepare($sql);
$requete->execute($parametres);
$paiements = $requete->fetchAll();

$moisDebut = date('Y-m-01');
$requeteStats = $pdo->prepare("SELECT
        COALESCE(SUM(CASE WHEN statut = 'valide' AND date_paiement >= :debut THEN montant END), 0) AS encaisse,
        SUM(CASE WHEN date_paiement >= :debut2 THEN 1 ELSE 0 END) AS transactions,
        SUM(CASE WHEN statut = 'a_rapprocher' THEN 1 ELSE 0 END) AS a_rapprocher
    FROM paiements WHERE centre_id = :centre");
$requeteStats->execute(['debut' => $moisDebut, 'debut2' => $moisDebut, 'centre' => $centreId]);
$stats = $requeteStats->fetch();
?>
<div class="page-head"><div><p class="eyebrow">Finances</p><h2>Paiements</h2><p class="muted">Enregistrez les règlements et consultez les opérations récentes.</p></div></div>
<div class="stats">
  <div class="stat"><span>Encaissé ce mois</span><strong><?= e(montant((int) $stats['encaisse'])) ?></strong></div>
  <div class="stat"><span>Transactions ce mois</span><strong><?= (int) $stats['transactions'] ?></strong></div>
  <div class="stat"><span>À rapprocher</span><strong><?= (int) $stats['a_rapprocher'] ?></strong></div>
</div>
<?php if ($erreurs !== []): ?>
<div class="flash-stack"><?php foreach ($erreurs as $erreur): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<section class="card form-card">
  <div class="card-head"><h3>Enregistrer un paiement</h3></div>
  <?php if ($inscriptions === []): ?>
  <div class="empty-state">Aucune inscription ouverte. <a href="<?= e(url('personnes/inscriptions-create.php')) ?>">Créer une inscription</a>.</div>
  <?php else: ?>
  <form method="post" action="<?= e(url('finances/paiements.php')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="inscription_id">Inscription <span class="required">*</span></label><select id="inscription_id" name="inscription_id" required><option value="">Sélectionner…</option><?php foreach ($inscriptions as $inscription): ?><?php $solde = max(0, (int) $inscription['montant_total'] - (int) $inscription['paye']); ?><option value="<?= (int) $inscription['id'] ?>" <?= $inscriptionId === (int) $inscription['id'] ? 'selected' : '' ?>><?= e($inscription['prenom'] . ' ' . $inscription['nom'] . ' · ' . $inscription['formation'] . ' · solde ' . montant($solde)) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="date_paiement">Date <span class="required">*</span></label><input id="date_paiement" name="date_paiement" type="date" value="<?= e($datePaiement) ?>" required></div>
      <div class="field"><label for="motif">Motif <span class="required">*</span></label><input id="motif" name="motif" type="text" maxlength="150" value="<?= e($motif) ?>" required></div>
      <div class="field"><label for="mode">Mode</label><select id="mode" name="mode"><?php foreach ($modes as $option): ?><option value="<?= e($option) ?>" <?= $mode === $option ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $option))) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="montant">Montant (FCFA) <span class="required">*</span></label><input id="montant" name="montant" type="number" min="1" value="<?= $montantPaiement ?: '' ?>" required></div>
      <div class="field"><label for="statut">Statut</label><select id="statut" name="statut"><?php foreach ($statutsPaiement as $option): ?><option value="<?= e($option) ?>" <?= $statutPaiement === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-actions"><button type="submit" class="button primary">Enregistrer le paiement</button></div>
  </form>
  <?php endif; ?>
</section>
<section class="card">
  <div class="card-head"><h3>Historique des paiements</h3> <?= count($paiements) ?> opération<?= count($paiements) > 1 ? 's' : '' ?></div>
  <form method="get" action="<?= e(url('finances/paiements.php')) ?>" class="filter-row">
    <div class="field grow"><label for="q">Recherche</label><input id="q" name="q" type="search" value="<?= e($recherche) ?>" placeholder="Apprenant, référence, motif…"></div>
    <div class="field"><label for="statut-filtre">Statut</label><select id="statut-filtre" name="statut"><option value="">Tous les statuts</option><?php foreach ($statutsPaiement as $option): ?><option value="<?= e($option) ?>" <?= $statutFiltre === $option ? 'selected' : '' ?>><?= e(libelle_statut($option)) ?></option><?php endforeach; ?></select></div>
    <button class="button" type="submit">Filtrer</button>
  </form>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Apprenant</th><th>Motif</th><th>Mode</th><th>Montant</th><th>Reçu</th><th>Statut</th><th></th></tr></thead><tbody>
  <?php if ($paiements === []): ?>
    <tr><td colspan="8"><div class="empty-state">Aucun paiement enregistré.</div></td></tr>
  <?php else: ?>
    <?php foreach ($paiements as $paiement): ?>
    <tr>
      <td><?= e(date_fr($paiement['date_paiement'])) ?></td>
      <td><?= e($paiement['prenom'] . ' ' . $paiement['nom']) ?><br><span class="muted"><?= e($paiement['formation']) ?></span></td>
      <td><?= e($paiement['motif']) ?></td>
      <td><?= e(ucfirst(str_replace('_', ' ', $paiement['mode']))) ?></td>
      <td><?= e(montant((int) $paiement['montant'])) ?></td>
      <td><a href="<?= e(url('finances/paiement-recu.php?nom=' . rawurlencode($paiement['reference_recu']))) ?>"<?= modal_data_attributes((int) $paiement['id'], (string) $paiement['reference_recu']) ?>><?= e($paiement['reference_recu']) ?></a></td>
      <td><span class="badge statut-<?= e($paiement['statut']) ?>"><?= e(libelle_statut($paiement['statut'])) ?></span></td>
      <td><?php if ($paiement['statut'] !== 'annule'): ?><form method="post" action="<?= e(url('finances/paiements.php')) ?>" onsubmit="return confirm('Annuler ce paiement ?');"><?= csrf_field() ?><input type="hidden" name="action" value="annuler"><input type="hidden" name="paiement_id" value="<?= (int) $paiement['id'] ?>"><button class="button btn-danger" type="submit">Annuler</button></form><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
