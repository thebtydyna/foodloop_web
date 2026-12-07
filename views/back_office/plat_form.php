<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/PlatController.php';
require_once __DIR__ . '/../../controllers/RestaurantController.php';

$ctrl = new PlatController();
$id = (int)($_GET['id'] ?? 0);
$plat = $id > 0 ? $ctrl->getPlatById($id) : null;

if ($id > 0 && !$plat) {
    flash('Plat introuvable.', 'error');
    redirect('plat_liste.php');
}

$restaurants = (new RestaurantController())->getAllRestaurants();

// CREATE / UPDATE (contrôle serveur avant toute écriture en base)
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $v = new Validator();
    $restaurantId = $v->identifiant('restaurant_id', 'Restaurant', post('restaurant_id'));
    if ($restaurantId > 0 && !in_array((string)$restaurantId, array_column($restaurants, 'id'), false)) {
        $v->ajouter('restaurant_id', 'Restaurant : choix invalide.');
    }
    $v->texte('nom', 'Nom du plat', post('nom'), 2, 80);
    $v->choix('categorie', 'Catégorie', post('categorie'), Plat::CATEGORIES);
    $prix = $v->decimal('prix', 'Prix', post('prix'), 0.01, 9999.99);
    $v->texte('description', 'Description', post('description'), 0, 250, false);
    $v->choix('disponibilite', 'Disponibilité', post('disponibilite'), Plat::DISPONIBILITES);

    if ($v->valide()) {
        $p = new Plat($restaurantId, post('nom'), post('categorie'), (float)$prix, ouNull(post('description')), post('disponibilite'));
        if ($id > 0) {
            $ok = $ctrl->updatePlat($p, $id);
            $texte = 'Plat modifié !';
        } else {
            $ok = $ctrl->addPlat($p) !== false;
            $texte = 'Plat ajouté !';
        }
        if ($ok) {
            flash($texte);
            redirect('plat_liste.php');
        }
        flash($ctrl->erreur ?? 'Enregistrement impossible.', 'error');
    } else {
        $erreurs = $v->erreurs();
        flash($v->premiere(), 'error');
    }
}

$titre = $id > 0 ? 'Modifier un plat' : 'Ajouter un plat';
$actif = 'plats';
require __DIR__ . '/../partials/back_header.php';
?>
<section class="card section">
    <h2><?= e($titre) ?></h2>
    <form id="formPlat" class="formulaire" method="post">
        <?= csrfField() ?>
        <div class="champ<?= classeChamp($erreurs, 'restaurant_id') ?>"><label for="restaurant_id">Restaurant *</label>
            <select id="restaurant_id" name="restaurant_id">
                <option value="">Choisir</option>
                <?= optionsLignes($restaurants, fn($r) => $r['nom'], $_POST['restaurant_id'] ?? ($plat['restaurant_id'] ?? '')) ?>
            </select><?= erreurChamp($erreurs, 'restaurant_id') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'nom') ?>"><label for="nom">Nom du plat *</label>
            <input type="text" id="nom" name="nom" value="<?= old('nom', $plat['nom'] ?? '') ?>"><?= erreurChamp($erreurs, 'nom') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'categorie') ?>"><label for="categorie">Catégorie *</label>
            <select id="categorie" name="categorie">
                <option value="">Choisir</option>
                <?= options(Plat::CATEGORIES, $_POST['categorie'] ?? ($plat['categorie'] ?? '')) ?>
            </select><?= erreurChamp($erreurs, 'categorie') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'prix') ?>"><label for="prix">Prix (DT) *</label>
            <input type="text" id="prix" name="prix" value="<?= old('prix', $plat['prix'] ?? '') ?>"><?= erreurChamp($erreurs, 'prix') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'description') ?>"><label for="description">Description</label>
            <textarea id="description" name="description"><?= old('description', $plat['description'] ?? '') ?></textarea><?= erreurChamp($erreurs, 'description') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'disponibilite') ?>"><label for="disponibilite">Disponibilité *</label>
            <select id="disponibilite" name="disponibilite">
                <?= options(Plat::DISPONIBILITES, $_POST['disponibilite'] ?? ($plat['disponibilite'] ?? 'Disponible')) ?>
            </select><?= erreurChamp($erreurs, 'disponibilite') ?></div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $id > 0 ? 'Enregistrer' : 'Ajouter le plat' ?></button>
            <a class="btn secondary" href="plat_liste.php">Annuler</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
