<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Livraison.php';

class LivraisonController extends Controller {

    // Requête de base : livraison + commande + restaurant + livreur (jointure)
    private const SELECT_DETAILS = "SELECT l.*, c.client, c.montant, c.statut AS commande_statut,
                                           r.nom AS restaurant_nom, u.nom AS livreur_nom
                                    FROM livraison l
                                    INNER JOIN commande c ON c.id = l.commande_id
                                    INNER JOIN restaurant r ON r.id = c.restaurant_id
                                    LEFT JOIN utilisateur u ON u.id = l.livreur_id";

    // CREATE
    public function addLivraison(Livraison $l) {
        $sql = "INSERT INTO livraison (commande_id, livreur_id, adresse, statut)
                VALUES (:commande_id, :livreur_id, :adresse, :statut)";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'commande_id' => $l->getCommandeId(),
                'livreur_id' => $l->getLivreurId(),
                'adresse' => $l->getAdresse(),
                'statut' => $l->getStatut()
            ]);
            return (int)$this->db()->lastInsertId();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // READ : toutes les livraisons
    public function getAllLivraisons(): array {
        try {
            return $this->db()->query("SELECT * FROM livraison ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // READ : une livraison par son identifiant
    public function getLivraisonById(int $id) {
        try {
            $query = $this->db()->prepare("SELECT * FROM livraison WHERE id = :id");
            $query->execute(['id' => $id]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            return $ligne ?: null;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    // UPDATE
    public function updateLivraison(Livraison $l, int $id): bool {
        $sql = "UPDATE livraison SET commande_id = :commande_id, livreur_id = :livreur_id,
                adresse = :adresse, statut = :statut WHERE id = :id";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'commande_id' => $l->getCommandeId(),
                'livreur_id' => $l->getLivreurId(),
                'adresse' => $l->getAdresse(),
                'statut' => $l->getStatut(),
                'id' => $id
            ]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // UPDATE : passer au statut suivant (À assigner -> En cours -> ...)
    public function avancerStatut(int $id): bool {
        $livraison = $this->getLivraisonById($id);
        if (!$livraison) {
            return false;
        }
        $suivant = $this->statutSuivant(Livraison::STATUTS, $livraison['statut']);
        try {
            $query = $this->db()->prepare("UPDATE livraison SET statut = :statut WHERE id = :id");
            $query->execute(['statut' => $suivant, 'id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // DELETE
    public function deleteLivraison(int $id): bool {
        try {
            $query = $this->db()->prepare("DELETE FROM livraison WHERE id = :id");
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // JOINTURE : toutes les livraisons avec commande, restaurant et livreur
    public function getAllLivraisonsWithDetails(): array {
        try {
            return $this->db()->query(self::SELECT_DETAILS . " ORDER BY l.id DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // JOINTURE : la livraison d'une commande (suivi côté client)
    public function getLivraisonByCommande(int $commandeId) {
        try {
            $query = $this->db()->prepare(self::SELECT_DETAILS . " WHERE l.commande_id = :cid ORDER BY l.id DESC LIMIT 1");
            $query->execute(['cid' => $commandeId]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            return $ligne ?: null;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    public function countLivraisons(): int {
        try {
            return (int)$this->db()->query("SELECT COUNT(*) FROM livraison")->fetchColumn();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return 0;
        }
    }
}
