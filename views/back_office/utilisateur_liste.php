<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$ctrl = new UtilisateurController();

// DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'supprimer') {
    verifierCsrf();
    $id = (int)post('id');
    if ($id === (int)$_SESSION['user']['id']) {
        flash('Vous ne pouvez pas supprimer votre propre compte.', 'error');
    } elseif ($ctrl->deleteUtilisateur($id)) {
        flash('Utilisateur supprimé.');
    } else {
        flash($ctrl->erreur ?? 'Suppression impossible.', 'error');
    }
    redirect('utilisateur_liste.php');
}

// READ (avec jointure : nombre de livraisons par utilisateur)
$utilisateurs = $ctrl->getAllUtilisateursWithNbLivraisons();

$titre = 'Gestion des utilisateurs';
$actif = 'utilisateurs';
require __DIR__ . '/../partials/back_header.php';
?>
<div class="toolbar">
    <p class="section-intro">Administrateurs et livreurs de la plateforme.</p>
    <a class="btn" href="utilisateur_form.php">+ Ajouter un utilisateur</a>
</div>
<section class="section">
    <h2>Utilisateurs</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Livraisons</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $u): ?>
                    <tr>
                        <td><?= (int)$u['id'] ?></td>
                        <td><?= e($u['nom']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= badge($u['role']) ?></td>
                        <td><?= (int)$u['nb_livraisons'] ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn small" href="utilisateur_form.php?id=<?= (int)$u['id'] ?>">Modifier</a>
                                <form class="form-inline" method="post" data-confirm="Supprimer cet utilisateur ?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button class="btn danger small" type="submit">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
