<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Restaurant.php';

class RestaurantController extends Controller {

    // CREATE : ajouter un restaurant (retourne l'id créé ou false)
    public function addRestaurant(Restaurant $r) {
        $sql = "INSERT INTO restaurant (nom, email, telephone, adresse, description)
                VALUES (:nom, :email, :telephone, :adresse, :description)";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'nom' => $r->getNom(),
                'email' => $r->getEmail(),
                'telephone' => $r->getTelephone(),
                'adresse' => $r->getAdresse(),
                'description' => $r->getDescription()
            ]);
            return (int)$this->db()->lastInsertId();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // READ : tous les restaurants
    public function getAllRestaurants(): array {
        try {
            return $this->db()->query("SELECT * FROM restaurant ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // READ : un restaurant par son identifiant
    public function getRestaurantById(int $id) {
        try {
            $query = $this->db()->prepare("SELECT * FROM restaurant WHERE id = :id");
            $query->execute(['id' => $id]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            return $ligne ?: null;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    // UPDATE : modifier un restaurant
    public function updateRestaurant(Restaurant $r, int $id): bool {
        $sql = "UPDATE restaurant SET nom = :nom, email = :email, telephone = :telephone,
                adresse = :adresse, description = :description WHERE id = :id";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'nom' => $r->getNom(),
                'email' => $r->getEmail(),
                'telephone' => $r->getTelephone(),
                'adresse' => $r->getAdresse(),
                'description' => $r->getDescription(),
                'id' => $id
            ]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // DELETE : supprimer un restaurant (ses plats, commandes et livraisons partent en cascade)
    public function deleteRestaurant(int $id): bool {
        try {
            $query = $this->db()->prepare("DELETE FROM restaurant WHERE id = :id");
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // JOINTURE : restaurants avec leur nombre de plats et de commandes
    public function getAllRestaurantsWithStats(): array {
        $sql = "SELECT r.*,
                       COUNT(DISTINCT p.id) AS nb_plats,
                       COUNT(DISTINCT c.id) AS nb_commandes
                FROM restaurant r
                LEFT JOIN plat p ON p.restaurant_id = r.id
                LEFT JOIN commande c ON c.restaurant_id = r.id
                GROUP BY r.id
                ORDER BY r.nom";
        try {
            return $this->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    public function countRestaurants(): int {
        try {
            return (int)$this->db()->query("SELECT COUNT(*) FROM restaurant")->fetchColumn();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return 0;
        }
    }
}
