<?php
require_once __DIR__ . '/../partials/helpers.php';
exigerAdmin();
require_once __DIR__ . '/../../controllers/LivraisonController.php';
require_once __DIR__ . '/../../controllers/CommandeController.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

$ctrl = new LivraisonController();
$id = (int)($_GET['id'] ?? 0);
$livraison = $id > 0 ? $ctrl->getLivraisonById($id) : null;

if ($id > 0 && !$livraison) {
    flash('Livraison introuvable.', 'error');
    redirect('livraison_liste.php');
}

$commandes = (new CommandeController())->getAllCommandesWithRestaurant();
$livreurs = (new UtilisateurController())->getLivreurs();

// CREATE / UPDATE (contrôle serveur avant toute écriture en base)
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $v = new Validator();
    $commandeId = $v->identifiant('commande_id', 'Commande', post('commande_id'));
    if ($commandeId > 0 && !in_array((string)$commandeId, array_column($commandes, 'id'), false)) {
        $v->ajouter('commande_id', 'Commande : choix invalide.');
    }
    $livreurId = $v->identifiant('livreur_id', 'Livreur', post('livreur_id'), false);
    if ($livreurId > 0 && !in_array((string)$livreurId, array_column($livreurs, 'id'), false)) {
        $v->ajouter('livreur_id', 'Livreur : choix invalide.');
    }
    $v->texte('adresse', 'Adresse de livraison', post('adresse'), 5, 160);
    $v->choix('statut', 'Statut', post('statut'), Livraison::STATUTS);
    // Condition : un livreur est obligatoire dès que la livraison n'est plus "À assigner"
    if ($livreurId === 0 && post('statut') !== '' && post('statut') !== 'À assigner') {
        $v->ajouter('livreur_id', 'Livreur est obligatoire.');
    }

    if ($v->valide()) {
        $l = new Livraison($commandeId, $livreurId > 0 ? $livreurId : null, post('adresse'), post('statut'));
        if ($id > 0) {
            $ok = $ctrl->updateLivraison($l, $id);
            $texte = 'Livraison modifiée !';
        } else {
            $ok = $ctrl->addLivraison($l) !== false;
            $texte = 'Livraison ajoutée !';
        }
        if ($ok) {
            flash($texte);
            redirect('livraison_liste.php');
        }
        flash($ctrl->erreur ?? 'Enregistrement impossible.', 'error');
    } else {
        $erreurs = $v->erreurs();
        flash($v->premiere(), 'error');
    }
}

$titre = $id > 0 ? 'Modifier une livraison' : 'Créer une livraison';
$actif = 'livraisons';
require __DIR__ . '/../partials/back_header.php';
?>
<section class="card section">
    <h2><?= e($titre) ?></h2>
    <form id="formLivraison" class="formulaire" method="post">
        <?= csrfField() ?>
        <div class="champ<?= classeChamp($erreurs, 'commande_id') ?>"><label for="commande_id">Commande *</label>
            <select id="commande_id" name="commande_id">
                <option value="">Choisir</option>
                <?= optionsLignes(
                    $commandes,
                    fn($c) => refCommande((int)$c['id']) . ' · ' . $c['client'] . ' · ' . $c['restaurant_nom'],
                    $_POST['commande_id'] ?? ($livraison['commande_id'] ?? ($_GET['commande'] ?? ''))
                ) ?>
            </select><?= erreurChamp($erreurs, 'commande_id') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'livreur_id') ?>"><label for="livreur_id">Livreur</label>
            <select id="livreur_id" name="livreur_id">
                <option value="">Non assigné</option>
                <?= optionsLignes($livreurs, fn($u) => $u['nom'], $_POST['livreur_id'] ?? ($livraison['livreur_id'] ?? '')) ?>
            </select><?= erreurChamp($erreurs, 'livreur_id') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'adresse') ?>"><label for="adresse">Adresse de livraison *</label>
            <input type="text" id="adresse" name="adresse" value="<?= old('adresse', $livraison['adresse'] ?? '') ?>"><?= erreurChamp($erreurs, 'adresse') ?></div>
        <div class="champ<?= classeChamp($erreurs, 'statut') ?>"><label for="statut">Statut *</label>
            <select id="statut" name="statut">
                <?= options(Livraison::STATUTS, $_POST['statut'] ?? ($livraison['statut'] ?? 'À assigner')) ?>
            </select><?= erreurChamp($erreurs, 'statut') ?></div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $id > 0 ? 'Enregistrer' : 'Créer la livraison' ?></button>
            <a class="btn secondary" href="livraison_liste.php">Annuler</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../partials/back_footer.php'; ?>
