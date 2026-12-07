<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/CommandeController.php';

$ctrl = new CommandeController();

// UPDATE du statut / DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = post('action');
    $id = (int)post('id');
    if ($action === 'statut') {
        $ok = $ctrl->avancerStatut($id);
        $ok ? flash('Statut de la commande mis à jour.') : flash($ctrl->erreur ?? 'Mise à jour impossible.', 'error');
    } elseif ($action === 'supprimer') {
        $ok = $ctrl->deleteCommande($id);
        $ok ? flash('Commande supprimée.') : flash($ctrl->erreur ?? 'Suppression impossible.', 'error');
    }
    redirect('commande_liste.php');
}

// READ (avec jointure : nom du restaurant)
$commandes = $ctrl->getAllCommandesWithRestaurant();

$titre = 'Gestion des commandes';
$actif = 'commandes';
require __DIR__ . '/../partials/back_header.php';
?>
<div class="toolbar">
    <p class="section-intro">Le bouton Statut fait avancer les statuts de commande.</p>
    <a class="btn" href="commande_form.php">+ Créer une commande</a>
</div>
<section class="section">
    <h2>Liste des commandes</h2>
    <?php if (empty($commandes)): ?>
        <div class="empty-state">Aucun élément enregistré pour le moment.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Référence</th><th>Restaurant</th><th>Client</th><th>Montant</th><th>Statut</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $c): ?>
                        <tr>
                            <td><?= e(refCommande((int)$c['id'])) ?></td>
                            <td><?= e($c['restaurant_nom']) ?></td>
                            <td><?= e($c['client']) ?></td>
                            <td><?= e(prix($c['montant'])) ?></td>
                            <td><?= badge($c['statut']) ?></td>
                            <td><?= e(dateFr($c['date_commande'])) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn secondary small" href="commande_detail.php?id=<?= (int)$c['id'] ?>">Détails</a>
                                    <a class="btn small" href="commande_form.php?id=<?= (int)$c['id'] ?>">Modifier</a>
                                    <form class="form-inline" method="post">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="statut">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button class="btn orange small" type="submit">Statut</button>
                                    </form>
                                    <form class="form-inline" method="post" data-confirm="Supprimer cette commande ?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button class="btn danger small" type="submit">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
