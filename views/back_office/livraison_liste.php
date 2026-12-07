<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/LivraisonController.php';

$ctrl = new LivraisonController();

// UPDATE du statut / DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = post('action');
    $id = (int)post('id');
    if ($action === 'statut') {
        $ok = $ctrl->avancerStatut($id);
        $ok ? flash('Statut de la livraison mis à jour.') : flash($ctrl->erreur ?? 'Mise à jour impossible.', 'error');
    } elseif ($action === 'supprimer') {
        $ok = $ctrl->deleteLivraison($id);
        $ok ? flash('Livraison supprimée.') : flash($ctrl->erreur ?? 'Suppression impossible.', 'error');
    }
    redirect('livraison_liste.php');
}

// READ (avec jointure : commande, restaurant et livreur)
$livraisons = $ctrl->getAllLivraisonsWithDetails();

$titre = 'Gestion des livraisons';
$actif = 'livraisons';
require __DIR__ . '/../partials/back_header.php';
?>
<div class="toolbar">
    <p class="section-intro">Le bouton Statut fait avancer les statuts de livraison.</p>
    <a class="btn" href="livraison_form.php">+ Créer une livraison</a>
</div>
<section class="section">
    <h2>Livraisons</h2>
    <?php if (empty($livraisons)): ?>
        <div class="empty-state">Aucun élément enregistré pour le moment.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Commande</th><th>Restaurant</th><th>Livreur</th><th>Adresse</th><th>Statut</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($livraisons as $l): ?>
                        <tr>
                            <td><?= e(refLivraison((int)$l['id'])) ?></td>
                            <td><a href="commande_detail.php?id=<?= (int)$l['commande_id'] ?>"><?= e(refCommande((int)$l['commande_id'])) ?></a> · <?= e($l['client']) ?></td>
                            <td><?= e($l['restaurant_nom']) ?></td>
                            <td><?= e($l['livreur_nom'] ?? 'Non assigné') ?></td>
                            <td><?= e($l['adresse']) ?></td>
                            <td><?= badge($l['statut']) ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn small" href="livraison_form.php?id=<?= (int)$l['id'] ?>">Modifier</a>
                                    <form class="form-inline" method="post">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="statut">
                                        <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                                        <button class="btn orange small" type="submit">Statut</button>
                                    </form>
                                    <form class="form-inline" method="post" data-confirm="Supprimer cette livraison ?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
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
