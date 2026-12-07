<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/CommandeController.php';
require_once __DIR__ . '/../../controllers/RestaurantController.php';

$ctrl = new CommandeController();
$id = (int)($_GET['id'] ?? 0);
$commande = $id > 0 ? $ctrl->getCommandeById($id) : null;

if ($id > 0 && !$commande) {
    flash('Commande introuvable.', 'error');
    redirect('commande_liste.php');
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
    $v->nom('client', 'Client', post('client'), 2, 80);
    $montant = $v->decimal('montant', 'Montant', post('montant'), 0.01, 99999.99);
    $v->choix('statut', 'Statut', post('statut'), Commande::STATUTS);

    if ($v->valide()) {
        $c = new Commande($restaurantId, post('client'), (float)$montant, post('statut'));
        if ($id > 0) {
            $ok = $ctrl->updateCommande($c, $id);
            $texte = 'Commande modifiée !';
        } else {
            $ok = $ctrl->addCommande($c) !== false;
            $texte = 'Commande ajoutée !';
        }
        if ($ok) {
            flash($texte);
            redirect('commande_liste.php');
        }
        flash($ctrl->erreur ?? 'Enregistrement impossible.', 'error');
    } else {
        $erreurs = $v->erreurs();
        flash($v->premiere(), 'error');
    }
}

$titre = $id > 0 ? 'Modifier une commande' : 'Ajouter une commande';
$actif = 'commandes';
require __DIR__ . '/../partials/back_header.php';
?>
<section class="card section">
    <h2><?= e($titre) ?></h2>
    <form id="formCommande" class="formulaire" method="post">
        <?= csrfField() ?>
        <div class="champ<?= classeChamp($erreurs, 'restaurant_id') ?>"><label for="restaurant_id">Restaurant *</label>
            <select id="restaurant_id" name="restaurant_id">
                <option value="">Choisir</option>
                <?= optionsLignes($restaurants, fn($r) => $r['nom'], $_POST['restaurant_id'] ?? ($commande['restaurant_id'] ?? '')) ?>
            </select><?= erreurChamp($erreurs, 'restaurant_id') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'client') ?>"><label for="client">Client *</label>
            <input type="text" id="client" name="client" value="<?= old('client', $commande['client'] ?? '') ?>"><?= erreurChamp($erreurs, 'client') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'montant') ?>"><label for="montant">Montant (DT) *</label>
            <input type="text" id="montant" name="montant" value="<?= old('montant', $commande['montant'] ?? '') ?>"><?= erreurChamp($erreurs, 'montant') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'statut') ?>"><label for="statut">Statut *</label>
            <select id="statut" name="statut">
                <?= options(Commande::STATUTS, $_POST['statut'] ?? ($commande['statut'] ?? 'En attente')) ?>
            </select><?= erreurChamp($erreurs, 'statut') ?></div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $id > 0 ? 'Enregistrer' : 'Créer la commande' ?></button>
            <a class="btn secondary" href="commande_liste.php">Annuler</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
