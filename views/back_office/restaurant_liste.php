<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/RestaurantController.php';

$ctrl = new RestaurantController();

// DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'supprimer') {
    verifierCsrf();
    if ($ctrl->deleteRestaurant((int)post('id'))) {
        flash('Restaurant supprimé.');
    } else {
        flash($ctrl->erreur ?? 'Suppression impossible.', 'error');
    }
    redirect('restaurant_liste.php');
}

// READ (avec jointure : nombre de plats et de commandes)
$restaurants = $ctrl->getAllRestaurantsWithStats();

$titre = 'Gestion des restaurants';
$actif = 'restaurants';
require __DIR__ . '/../partials/back_header.php';
?>
<div class="toolbar">
    <p class="section-intro">Consultez, ajoutez, modifiez ou supprimez les restaurants partenaires.</p>
    <a class="btn" href="restaurant_form.php">+ Ajouter un restaurant</a>
</div>
<section class="section">
    <h2>Restaurants enregistrés</h2>
    <?php if (empty($restaurants)): ?>
        <div class="empty-state">Aucun élément enregistré pour le moment.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Adresse</th><th>Plats</th><th>Commandes</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($restaurants as $r): ?>
                        <tr>
                            <td><?= (int)$r['id'] ?></td>
                            <td><?= e($r['nom']) ?></td>
                            <td><?= e($r['email'] ?? '') ?></td>
                            <td><?= e($r['telephone']) ?></td>
                            <td><?= e($r['adresse']) ?></td>
                            <td><?= (int)$r['nb_plats'] ?></td>
                            <td><?= (int)$r['nb_commandes'] ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn secondary small" href="restaurant_detail.php?id=<?= (int)$r['id'] ?>">Détails</a>
                                    <a class="btn small" href="restaurant_form.php?id=<?= (int)$r['id'] ?>">Modifier</a>
                                    <form class="form-inline" method="post" data-confirm="Supprimer ce restaurant, ses plats et ses commandes ?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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
