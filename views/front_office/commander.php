<?php
require_once __DIR__ . '/../partials/helpers.php';
require_once __DIR__ . '/../../controllers/RestaurantController.php';
require_once __DIR__ . '/../../controllers/CommandeController.php';

$restaurants = (new RestaurantController())->getAllRestaurants();
$commandeCtrl = new CommandeController();

// CREATE : une commande + sa livraison (à assigner), enregistrées ensemble dans une transaction
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $v = new Validator();
    $restaurantId = $v->identifiant('restaurant_id', 'Restaurant', post('restaurant_id'));
    if ($restaurantId > 0 && !in_array((string)$restaurantId, array_column($restaurants, 'id'), false)) {
        $v->ajouter('restaurant_id', 'Restaurant : choix invalide.');
    }
    $v->nom('client', 'Votre nom', post('client'), 2, 80);
    $v->texte('adresse', 'Adresse de livraison', post('adresse'), 5, 160);
    $montant = $v->decimal('montant', 'Montant', post('montant'), 0.01, 9999.99);

    if ($v->valide()) {
        $commande = new Commande($restaurantId, post('client'), (float)$montant, 'En attente');
        $idCommande = $commandeCtrl->addCommandeAvecLivraison($commande, post('adresse'));
        if ($idCommande !== false) {
            flash('Commande enregistrée ! Votre référence : ' . refCommande($idCommande));
            redirect('suivi.php?reference=' . urlencode(refCommande($idCommande)));
        }
        flash($commandeCtrl->erreur ?? 'Commande impossible.', 'error');
    } else {
        $erreurs = $v->erreurs();
        flash($v->premiere(), 'error');
    }
}

$titre = 'Commander';
$actif = 'commander';
require __DIR__ . '/../partials/front_header.php';
?>
<section class="card section">
    <h2>Passer une commande</h2>
    <form id="formCommandeClient" class="formulaire" method="post">
        <?= csrfField() ?>
        <div class="champ<?= classeChamp($erreurs, 'restaurant_id') ?>"><label for="restaurant_id">Restaurant *</label>
            <select id="restaurant_id" name="restaurant_id">
                <option value="">Choisir</option>
                <?= optionsLignes($restaurants, fn($r) => $r['nom'], $_POST['restaurant_id'] ?? ($_GET['restaurant'] ?? '')) ?>
            </select><?= erreurChamp($erreurs, 'restaurant_id') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'client') ?>"><label for="client">Votre nom *</label>
            <input type="text" id="client" name="client" value="<?= old('client') ?>"><?= erreurChamp($erreurs, 'client') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'adresse') ?>"><label for="adresse">Adresse de livraison *</label>
            <input type="text" id="adresse" name="adresse" value="<?= old('adresse') ?>"><?= erreurChamp($erreurs, 'adresse') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'montant') ?>"><label for="montant">Montant (DT) *</label>
            <input type="text" id="montant" name="montant" value="<?= old('montant') ?>"><?= erreurChamp($erreurs, 'montant') ?></div>
        <div class="form-actions">
            <button class="btn" type="submit">Envoyer la commande</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../partials/front_footer.php'; ?>
