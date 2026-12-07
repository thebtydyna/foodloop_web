<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/RestaurantController.php';

$ctrl = new RestaurantController();
$id = (int)($_GET['id'] ?? 0);
$restaurant = $id > 0 ? $ctrl->getRestaurantById($id) : null;

if ($id > 0 && !$restaurant) {
    flash('Restaurant introuvable.', 'error');
    redirect('restaurant_liste.php');
}

// CREATE / UPDATE (contrôle serveur avant toute écriture en base)
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $v = new Validator();
    $v->texte('nom', 'Nom', post('nom'), 2, 80);
    $v->email('email', 'Email', post('email'), false);
    $v->telephone('telephone', 'Téléphone', post('telephone'));
    $v->texte('adresse', 'Adresse', post('adresse'), 5, 160);
    $v->texte('description', 'Description', post('description'), 0, 300, false);

    if ($v->valide()) {
        $r = new Restaurant(post('nom'), ouNull(post('email')), post('telephone'), post('adresse'), ouNull(post('description')));
        if ($id > 0) {
            $ok = $ctrl->updateRestaurant($r, $id);
            $texte = 'Restaurant modifié !';
        } else {
            $ok = $ctrl->addRestaurant($r) !== false;
            $texte = 'Restaurant ajouté !';
        }
        if ($ok) {
            flash($texte);
            redirect('restaurant_liste.php');
        }
        flash($ctrl->erreur ?? 'Enregistrement impossible.', 'error');
    } else {
        $erreurs = $v->erreurs();
        flash($v->premiere(), 'error');
    }
}

$titre = $id > 0 ? 'Modifier un restaurant' : 'Ajouter un restaurant';
$actif = 'restaurants';
require __DIR__ . '/../partials/back_header.php';
?>
<section class="card section">
    <h2><?= e($titre) ?></h2>
    <form id="formRestaurant" class="formulaire" method="post">
        <?= csrfField() ?>
        <div class="champ<?= classeChamp($erreurs, 'nom') ?>"><label for="nom">Nom *</label>
            <input type="text" id="nom" name="nom" value="<?= old('nom', $restaurant['nom'] ?? '') ?>"><?= erreurChamp($erreurs, 'nom') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'email') ?>"><label for="email">Email</label>
            <input type="text" id="email" name="email" value="<?= old('email', $restaurant['email'] ?? '') ?>"><?= erreurChamp($erreurs, 'email') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'telephone') ?>"><label for="telephone">Téléphone *</label>
            <input type="text" id="telephone" name="telephone" value="<?= old('telephone', $restaurant['telephone'] ?? '') ?>"><?= erreurChamp($erreurs, 'telephone') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'adresse') ?>"><label for="adresse">Adresse *</label>
            <input type="text" id="adresse" name="adresse" value="<?= old('adresse', $restaurant['adresse'] ?? '') ?>"><?= erreurChamp($erreurs, 'adresse') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'description') ?>"><label for="description">Description</label>
            <textarea id="description" name="description"><?= old('description', $restaurant['description'] ?? '') ?></textarea><?= erreurChamp($erreurs, 'description') ?></div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $id > 0 ? 'Enregistrer' : 'Ajouter' ?></button>
            <a class="btn secondary" href="restaurant_liste.php">Annuler</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
