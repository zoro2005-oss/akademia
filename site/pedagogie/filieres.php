<?php
$pageTitle = 'Filières | Akademia';
$active = 'filieres';
$topbarTitle = 'Filières';
$topbarUser = 'Démo centre';
$navVariant = 'app';
$footerText = 'Akademia · Gestion du centre de formation';
require __DIR__ . '/../includes/layout-top.php';

$centreId = exiger_centre();
$requete = db()->prepare("SELECT f.id, f.nom, f.statut,
        (SELECT COUNT(*) FROM formations fo WHERE fo.filiere_id = f.id) AS nb_formations
    FROM filieres f
    WHERE f.centre_id = :centre
    ORDER BY f.nom");
$requete->execute(['centre' => $centreId]);
$filieres = $requete->fetchAll();
$total = count($filieres);
?>
<div class="filieres-page">
    <div class="page-head">
        <div>
            <h2>Filières</h2>
            <p class="muted">Consultez et gérez les filières du centre.</p>
        </div>
        <a class="button primary" href="<?= e(url('pedagogie/filieres-create.php')) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Nouveau</span></a>
    </div>

    <?php if ($total > 0): ?>
    <div class="filieres-toolbar">
        <label class="filieres-search">
            <span class="visually-hidden">Rechercher dans les filières</span>
            <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"></circle><path d="m16 16 4.2 4.2"></path></svg>
            <input id="filiere-search" type="search" placeholder="Rechercher dans filières…">
        </label>
        <div class="filieres-filters" role="group" aria-label="Filtrer par statut">
            <button type="button" class="is-selected" data-filter="all" aria-pressed="true">Tous</button>
            <button type="button" data-filter="active" aria-pressed="false">Active</button>
            <button type="button" data-filter="inactive" aria-pressed="false">Inactive</button>
        </div>
    </div>
    <?php endif; ?>

    <section class="filieres-list" aria-label="Liste des filières">
        <p class="filieres-count" aria-live="polite"><span id="filiere-count"><?= $total ?> élément<?= $total > 1 ? 's' : '' ?></span></p>
        <div class="filieres-card" id="filiere-list">
            <?php if ($total === 0): ?>
            <div class="empty-state">Aucune filière enregistrée. <a href="<?= e(url('pedagogie/filieres-create.php')) ?>">Créer une filière</a>.</div>
            <?php else: ?>
            <?php foreach ($filieres as $filiere): ?>
            <a class="filiere-row" href="<?= e(url('pedagogie/filieres-edit.php?nom=' . rawurlencode($filiere['nom']))) ?>"<?= modal_data_attributes((int) $filiere['id'], (string) $filiere['nom']) ?> data-status="<?= e($filiere['statut']) ?>" data-search="<?= e(mb_strtolower($filiere['nom'])) ?>">
                <span class="filiere-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24"><path d="M4 19V9m5 10V5m5 14v-7m5 7H2"></path></svg>
                </span>
                <span class="filiere-name"><?= e($filiere['nom']) ?></span>
                <span class="filiere-formations"><?= (int) $filiere['nb_formations'] ?> formation<?= (int) $filiere['nb_formations'] > 1 ? 's' : '' ?></span>
                <span class="filiere-status"><?= e(libelle_statut($filiere['statut'])) ?></span>
                <svg class="filiere-chevron" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
            </a>
            <?php endforeach; ?>
            <p class="filieres-empty" id="filieres-empty" hidden>Aucune filière ne correspond à votre recherche.</p>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php if ($total > 0): ?>
<script>
(() => {
    const search = document.querySelector('#filiere-search');
    const rows = Array.from(document.querySelectorAll('.filiere-row'));
    const count = document.querySelector('#filiere-count');
    const empty = document.querySelector('#filieres-empty');
    const filters = Array.from(document.querySelectorAll('.filieres-filters button'));
    let activeFilter = 'all';
    const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const updateList = () => {
        const query = normalize(search.value.trim());
        let visibleCount = 0;
        rows.forEach((row) => {
            const matches = (activeFilter === 'all' || row.dataset.status === activeFilter)
                && normalize(row.dataset.search).includes(query);
            row.hidden = !matches;
            if (matches) visibleCount += 1;
        });
        if (count) count.textContent = `${visibleCount} ${visibleCount === 1 ? 'élément' : 'éléments'}`;
        empty.hidden = visibleCount > 0;
    };
    search.addEventListener('input', updateList);
    filters.forEach((filter) => filter.addEventListener('click', () => {
        activeFilter = filter.dataset.filter;
        filters.forEach((button) => {
            const selected = button === filter;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
        updateList();
    }));
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout-bottom.php'; ?>
