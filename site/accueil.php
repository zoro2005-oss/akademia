<?php
$pageTitle = 'Catalogue des maquettes | Akademia';
$active = 'catalogue';
$topbarTitle = 'Maquettes statiques';
$topbarUser = 'Akademia';
$navVariant = 'catalogue';
$footerText = 'Les formulaires et commandes sont désactivés : ces fichiers servent de maquettes visuelles.';
require __DIR__ . '/includes/layout-top.php';
?>
<div class="page-head">
                <div>
                    <p class="eyebrow">Projet Akademia</p>
                    <h2>Catalogue des pages</h2>
                    <p class="muted">Tous les écrans du projet, des pages publiques à l’espace de gestion.</p>
                </div> 49 écrans
            </div>
            <section class="card">
                <div class="card-head"><h3>Pages publiques</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('accueil.php')) ?>">Accueil du site <span>Ouvrir →</span></a>
                    <a href="<?= e(url('connexion2.php')) ?>">Connexion <span>Ouvrir →</span></a>
                    <a href="<?= e(url('inscription2.php')) ?>">Inscription <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Centre de formation</h3> 1</div>
                <div class="quick-links"><a href="<?= e(url('centre/centre-dashboard.php')) ?>">Tableau de bord <span>Ouvrir →</span></a></div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Filières</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('pedagogie/filieres.php')) ?>">Filières <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/filieres-create.php')) ?>">Nouvelle filière <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/filieres-edit.php')) ?>">Modifier filière <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Formations</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('pedagogie/formations.php')) ?>">Formations <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/formations-create.php')) ?>">Nouvelle formation <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/formations-edit.php')) ?>">Modifier formation <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Sessions</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('pedagogie/sessions.php')) ?>">Sessions <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/sessions-create.php')) ?>">Nouvelle session <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/sessions-edit.php')) ?>">Modifier session <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Apprenants</h3> 4</div>
                <div class="quick-links">
                    <a href="<?= e(url('personnes/apprenants.php')) ?>">Apprenants <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/apprenants-create.php')) ?>">Nouvel apprenant <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/apprenants-edit.php')) ?>">Modifier apprenant <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/apprenant-fiche.php')) ?>">Fiche apprenant <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Formateurs</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('personnes/formateurs.php')) ?>">Formateurs <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/formateurs-create.php')) ?>">Nouveau formateur <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/formateurs-edit.php')) ?>">Modifier formateur <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Inscriptions</h3> 4</div>
                <div class="quick-links">
                    <a href="<?= e(url('personnes/inscriptions.php')) ?>">Inscriptions <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/inscriptions-create.php')) ?>">Nouvelle inscription <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/inscriptions-edit.php')) ?>">Modifier inscription <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/inscription-fiche.php')) ?>">Fiche inscription <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Entreprises</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('personnes/entreprises.php')) ?>">Entreprises <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/entreprises-create.php')) ?>">Nouvelle entreprise <span>Ouvrir →</span></a>
                    <a href="<?= e(url('personnes/entreprises-edit.php')) ?>">Modifier entreprise <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Stages</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('pedagogie/stages.php')) ?>">Stages <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/stages-create.php')) ?>">Nouveau stage <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/stages-edit.php')) ?>">Modifier stage <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Utilisateurs</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('administration/utilisateurs.php')) ?>">Utilisateurs <span>Ouvrir →</span></a>
                    <a href="<?= e(url('administration/utilisateurs-create.php')) ?>">Nouvel utilisateur <span>Ouvrir →</span></a>
                    <a href="<?= e(url('administration/utilisateurs-edit.php')) ?>">Modifier utilisateur <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Paiements</h3> 2</div>
                <div class="quick-links">
                    <a href="<?= e(url('finances/paiements.php')) ?>">Paiements <span>Ouvrir →</span></a>
                    <a href="<?= e(url('finances/paiement-recu.php')) ?>">Reçu de paiement <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Rapports</h3> 2</div>
                <div class="quick-links">
                    <a href="<?= e(url('finances/rapports.php')) ?>">Rapports financiers <span>Ouvrir →</span></a>
                    <a href="<?= e(url('finances/impayes.php')) ?>">Impayés <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Présences</h3> 1</div>
                <div class="quick-links"><a href="<?= e(url('pedagogie/presences.php')) ?>">Présences <span>Ouvrir →</span></a></div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Notes</h3> 2</div>
                <div class="quick-links">
                    <a href="<?= e(url('pedagogie/notes.php')) ?>">Notes <span>Ouvrir →</span></a>
                    <a href="<?= e(url('pedagogie/bulletin.php')) ?>">Bulletin de notes <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Documents</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('documents/documents.php')) ?>">Documents <span>Ouvrir →</span></a>
                    <a href="<?= e(url('documents/modeles-documents.php')) ?>">Modèles de documents <span>Ouvrir →</span></a>
                    <a href="<?= e(url('documents/document-pdf.php')) ?>">Aperçu du document <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Abonnement</h3> 1</div>
                <div class="quick-links"><a href="<?= e(url('finances/abonnement.php')) ?>">Abonnement <span>Ouvrir →</span></a></div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Paramètres</h3> 1</div>
                <div class="quick-links"><a href="<?= e(url('administration/parametres.php')) ?>">Paramètres du centre <span>Ouvrir →</span></a></div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Administration générale</h3> 3</div>
                <div class="quick-links">
                    <a href="<?= e(url('administration/admin-dashboard.php')) ?>">Administration <span>Ouvrir →</span></a>
                    <a href="<?= e(url('administration/admin-centres.php')) ?>">Centres de formation <span>Ouvrir →</span></a>
                    <a href="<?= e(url('administration/admin-abonnements.php')) ?>">Abonnements <span>Ouvrir →</span></a>
                </div>
            </section>
            <section class="card">
                <div class="card-head"><h3>Vérification publique</h3> 1</div>
                <div class="quick-links"><a href="<?= e(url('documents/verification.php')) ?>">Vérification de document <span>Ouvrir →</span></a></div>
            </section>
<?php require __DIR__ . '/includes/layout-bottom.php'; ?>
