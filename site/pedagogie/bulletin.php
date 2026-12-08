<?php
$pageTitle = 'Bulletin de notes | Akademia';
$active = 'notes';
$topbarTitle = 'Notes';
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

$apprenantId = get_entier('apprenant_id', post_entier('apprenant_id'));
if (!in_array($apprenantId, $idsApprenants, true)) {
    $apprenantId = $apprenants !== [] ? (int) $apprenants[0]['id'] : 0;
}

$apprenant = null;
$evaluations = [];
$moyenne = null;
$formation = '—';

if ($apprenantId > 0) {
    foreach ($apprenants as $candidat) {
        if ((int) $candidat['id'] === $apprenantId) {
            $apprenant = $candidat;
            break;
        }
    }

    $requeteEvaluations = $pdo->prepare('SELECT e.*, f.nom AS formation
        FROM evaluations e
        JOIN sessions s ON s.id = e.session_id
        JOIN formations f ON f.id = s.formation_id
        WHERE e.apprenant_id = :apprenant AND f.centre_id = :centre
        ORDER BY e.date_evaluation DESC, e.id DESC');
    $requeteEvaluations->execute(['apprenant' => $apprenantId, 'centre' => $centreId]);
    $evaluations = $requeteEvaluations->fetchAll();

    $requeteFormation = $pdo->prepare('SELECT f.nom FROM inscriptions i JOIN formations f ON f.id = i.formation_id
        WHERE i.apprenant_id = :apprenant AND i.centre_id = :centre ORDER BY i.date_inscription DESC LIMIT 1');
    $requeteFormation->execute(['apprenant' => $apprenantId, 'centre' => $centreId]);
    $formation = (string) ($requeteFormation->fetchColumn() ?: '—');

    if ($evaluations !== []) {
        $somme = array_sum(array_map(static fn (array $e): float => (float) $e['note'], $evaluations));
        $moyenne = $somme / count($evaluations);
    }
}

$formaterNote = static fn (float $n): string => rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
?>
<div class="page-head">
  <div><p class="eyebrow">Notes<?= $apprenant ? ' · ' . e($apprenant['prenom'] . ' ' . $apprenant['nom']) : '' ?></p><h2>Bulletin de notes</h2><p class="muted">Relevé de notes individuel.</p></div>
  <button class="button" onclick="window.print()">Imprimer</button>
</div>

<?php if ($apprenants === []): ?>
<section class="card"><div class="empty-state">Aucun apprenant enregistré. <a href="<?= e(url('personnes/apprenants-create.php')) ?>">Créer un apprenant</a>.</div></section>
<?php else: ?>
<section class="card">
  <form method="post" action="<?= e(url('pedagogie/bulletin.php')) ?>" class="filter-row">
    <?= csrf_field() ?>
    <div class="field grow"><label for="apprenant_id">Apprenant</label><select id="apprenant_id" name="apprenant_id" onchange="this.form.submit()"><?php foreach ($apprenants as $candidat): ?><option value="<?= (int) $candidat['id'] ?>" <?= $apprenantId === (int) $candidat['id'] ? 'selected' : '' ?>><?= e($candidat['prenom'] . ' ' . $candidat['nom'] . ' · ' . $candidat['matricule']) ?></option><?php endforeach; ?></select></div>
  </form>
</section>

<?php if ($apprenant !== null): ?>
<section class="card">
  <div class="detail-grid">
    <span>Apprenant</span><strong><?= e($apprenant['prenom'] . ' ' . $apprenant['nom']) ?></strong>
    <span>Matricule</span><strong><?= e($apprenant['matricule']) ?></strong>
    <span>Formation</span><strong><?= e($formation) ?></strong>
    <span>Période</span><strong><?= e(date('Y')) ?></strong>
  </div>
  <h3 class="section-title">Résultats</h3>
  <div class="table-wrap"><table><thead><tr><th>Module</th><th>Note /20</th><th>Appréciation</th><th>Date</th></tr></thead><tbody>
  <?php if ($evaluations === []): ?>
    <tr><td colspan="4"><div class="empty-state">Aucune note enregistrée pour cet apprenant.</div></td></tr>
  <?php else: ?>
    <?php foreach ($evaluations as $evaluation): ?>
    <tr><td><?= e($evaluation['module']) ?></td><td><?= e($formaterNote((float) $evaluation['note'])) ?></td><td><?= e($evaluation['appreciation'] ?: '—') ?></td><td><?= e(date_fr($evaluation['date_evaluation'])) ?></td></tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody></table></div>
  <?php if ($moyenne !== null): ?>
  <div class="average">Moyenne générale <strong><?= e($formaterNote($moyenne)) ?> / 20</strong></div>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
