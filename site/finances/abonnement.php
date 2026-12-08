<?php
$pageTitle = 'Abonnement | Akademia';
$active = 'abonnement';
$topbarTitle = 'Abonnement';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$pdo = db();

$formules = $pdo->query('SELECT * FROM formules_abonnement WHERE actif = 1 ORDER BY prix_mensuel')->fetchAll();
$idsFormules = array_map(static fn (array $f): int => (int) $f['id'], $formules);

$requeteAbonnement = $pdo->prepare('SELECT a.*, f.nom AS formule FROM abonnements a
    JOIN formules_abonnement f ON f.id = a.formule_id
    WHERE a.centre_id = :centre ORDER BY a.id DESC LIMIT 1');
$requeteAbonnement->execute(['centre' => $centreId]);
$abonnement = $requeteAbonnement->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $formuleId = post_entier('formule_id');
    $cycle = in_array($_POST['cycle'] ?? '', ['mensuel', 'annuel'], true) ? $_POST['cycle'] : 'mensuel';
    $formule = null;
    foreach ($formules as $candidate) {
        if ((int) $candidate['id'] === $formuleId) {
            $formule = $candidate;
            break;
        }
    }
    if ($formule === null) {
        flash('error', 'Formule invalide.');
        rediriger('finances/abonnement.php');
    }
    $montant = $cycle === 'annuel' ? (int) $formule['prix_annuel'] : (int) $formule['prix_mensuel'];
    $debut = date('Y-m-d');
    $fin = date('Y-m-d', strtotime($cycle === 'annuel' ? '+1 year' : '+1 month'));

    if ($abonnement !== false) {
        $miseAJour = $pdo->prepare('UPDATE abonnements SET formule_id = :formule, cycle = :cycle, montant = :montant,
            date_debut = :debut, date_fin = :fin, statut = :statut WHERE id = :id AND centre_id = :centre');
        $miseAJour->execute(['formule' => $formuleId, 'cycle' => $cycle, 'montant' => $montant, 'debut' => $debut,
            'fin' => $fin, 'statut' => 'actif', 'id' => (int) $abonnement['id'], 'centre' => $centreId]);
    } else {
        $insertion = $pdo->prepare('INSERT INTO abonnements (centre_id, formule_id, cycle, montant, date_debut, date_fin, statut)
            VALUES (:centre, :formule, :cycle, :montant, :debut, :fin, :statut)');
        $insertion->execute(['centre' => $centreId, 'formule' => $formuleId, 'cycle' => $cycle, 'montant' => $montant,
            'debut' => $debut, 'fin' => $fin, 'statut' => 'actif']);
    }
    flash('success', 'Votre abonnement a été mis à jour.');
    rediriger('finances/abonnement.php');
}
?>
<div class="page-head"><div><p class="eyebrow">Administration</p><h2>Abonnement</h2><p class="muted">Consultez votre formule et les options disponibles.</p></div></div>
<section class="card plan-card">
  <span class="tag">Formule actuelle</span>
  <?php if ($abonnement !== false): ?>
  <h3><?= e($abonnement['formule']) ?></h3>
  <p class="muted">Cycle <?= e($abonnement['cycle']) ?> · du <?= e(date_fr($abonnement['date_debut'])) ?> au <?= e(date_fr($abonnement['date_fin'])) ?></p>
  <div class="price"><?= e(montant((int) $abonnement['montant'])) ?> <small>FCFA / <?= e($abonnement['cycle'] === 'annuel' ? 'an' : 'mois') ?></small></div>
  <p><span class="badge statut-<?= e($abonnement['statut']) ?>"><?= e(libelle_statut($abonnement['statut'])) ?></span></p>
  <?php else: ?>
  <h3>Essai gratuit</h3>
  <p class="muted">Aucun abonnement payant actif. Choisissez une formule ci-dessous.</p>
  <div class="price">Gratuit</div>
  <?php endif; ?>
</section>
<h3 class="section-title">Formules disponibles</h3>
<div class="columns">
<?php if ($formules === []): ?>
  <section class="card"><div class="empty-state">Aucune formule disponible. Contactez l’administrateur.</div></section>
<?php else: ?>
  <?php foreach ($formules as $formule): ?>
  <section class="card plan-card <?= $abonnement !== false && (int) $abonnement['formule_id'] === (int) $formule['id'] ? 'featured' : '' ?>">
    <h3><?= e($formule['nom']) ?></h3>
    <p><?= e($formule['description'] ?: 'Formule ' . $formule['nom']) ?></p>
    <div class="price"><?= e(montant((int) $formule['prix_mensuel'])) ?> <small>FCFA / mois</small></div>
    <p class="muted">ou <?= e(montant((int) $formule['prix_annuel'])) ?> FCFA / an</p>
    <form method="post" action="<?= e(url('finances/abonnement.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="formule_id" value="<?= (int) $formule['id'] ?>">
      <div class="field"><label for="cycle-<?= (int) $formule['id'] ?>">Cycle</label><select id="cycle-<?= (int) $formule['id'] ?>" name="cycle"><option value="mensuel">Mensuel</option><option value="annuel">Annuel</option></select></div>
      <button type="submit" class="button primary"><?= $abonnement !== false && (int) $abonnement['formule_id'] === (int) $formule['id'] ? 'Renouveler' : 'Choisir cette formule' ?></button>
    </form>
  </section>
  <?php endforeach; ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
