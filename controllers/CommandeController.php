<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Commande.php';
require_once __DIR__ . '/../models/Livraison.php';

class CommandeController extends Controller {

    // CREATE
    public function addCommande(Commande $c) {
        $sql = "INSERT INTO commande (restaurant_id, client, montant, statut)
                VALUES (:restaurant_id, :client, :montant, :statut)";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'restaurant_id' => $c->getRestaurantId(),
                'client' => $c->getClient(),
                'montant' => $c->getMontant(),
                'statut' => $c->getStatut()
            ]);
            return (int)$this->db()->lastInsertId();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // CREATE : commande + livraison "À assigner" dans une transaction (les deux sont enregistrées, ou aucune)
    public function addCommandeAvecLivraison(Commande $c, string $adresse) {
        $pdo = $this->db();
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare("INSERT INTO commande (restaurant_id, client, montant, statut)
                                VALUES (:restaurant_id, :client, :montant, :statut)");
            $q->execute([
                'restaurant_id' => $c->getRestaurantId(),
                'client' => $c->getClient(),
                'montant' => $c->getMontant(),
                'statut' => $c->getStatut()
            ]);
            $idCommande = (int)$pdo->lastInsertId();
            $q = $pdo->prepare("INSERT INTO livraison (commande_id, livreur_id, adresse, statut)
                                VALUES (:commande_id, NULL, :adresse, 'À assigner')");
            $q->execute(['commande_id' => $idCommande, 'adresse' => $adresse]);
            $pdo->commit();
            return $idCommande;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->gererErreur($e);
            return false;
        }
    }

    // READ : toutes les commandes
    public function getAllCommandes(): array {
        try {
            return $this->db()->query("SELECT * FROM commande ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // READ : une commande par son identifiant
    public function getCommandeById(int $id) {
        try {
            $query = $this->db()->prepare("SELECT * FROM commande WHERE id = :id");
            $query->execute(['id' => $id]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            return $ligne ?: null;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    // UPDATE
    public function updateCommande(Commande $c, int $id): bool {
        $sql = "UPDATE commande SET restaurant_id = :restaurant_id, client = :client,
                montant = :montant, statut = :statut WHERE id = :id";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'restaurant_id' => $c->getRestaurantId(),
                'client' => $c->getClient(),
                'montant' => $c->getMontant(),
                'statut' => $c->getStatut(),
                'id' => $id
            ]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // UPDATE : passer au statut suivant (En attente -> Confirmée -> ...)
    public function avancerStatut(int $id): bool {
        $commande = $this->getCommandeById($id);
        if (!$commande) {
            return false;
        }
        $suivant = $this->statutSuivant(Commande::STATUTS, $commande['statut']);
        try {
            $query = $this->db()->prepare("UPDATE commande SET statut = :statut WHERE id = :id");
            $query->execute(['statut' => $suivant, 'id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // DELETE
    public function deleteCommande(int $id): bool {
        try {
            $query = $this->db()->prepare("DELETE FROM commande WHERE id = :id");
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // JOINTURE : commandes avec le nom du restaurant
    public function getAllCommandesWithRestaurant(): array {
        $sql = "SELECT c.*, r.nom AS restaurant_nom
                FROM commande c
                INNER JOIN restaurant r ON r.id = c.restaurant_id
                ORDER BY c.id DESC";
        try {
            return $this->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // JOINTURE : une commande avec son restaurant
    public function getCommandeByIdWithRestaurant(int $id) {
        $sql = "SELECT c.*, r.nom AS restaurant_nom, r.telephone AS restaurant_telephone
                FROM commande c
                INNER JOIN restaurant r ON r.id = c.restaurant_id
                WHERE c.id = :id";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute(['id' => $id]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            return $ligne ?: null;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    // JOINTURE : les commandes d'un restaurant
    public function getCommandesByRestaurant(int $restaurantId): array {
        try {
            $query = $this->db()->prepare("SELECT * FROM commande WHERE restaurant_id = :rid ORDER BY id DESC");
            $query->execute(['rid' => $restaurantId]);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // JOINTURE : dernières commandes (tableau de bord)
    public function getRecentCommandes(int $limite = 5): array {
        $sql = "SELECT c.*, r.nom AS restaurant_nom
                FROM commande c
                INNER JOIN restaurant r ON r.id = c.restaurant_id
                ORDER BY c.id DESC
                LIMIT " . (int)$limite;
        try {
            return $this->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // Nombre de commandes par statut (graphique du tableau de bord)
    public function countByStatut(): array {
        try {
            return $this->db()->query("SELECT statut, COUNT(*) AS nb FROM commande GROUP BY statut")->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    public function countCommandes(): int {
        try {
            return (int)$this->db()->query("SELECT COUNT(*) FROM commande")->fetchColumn();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return 0;
        }
    }
}
