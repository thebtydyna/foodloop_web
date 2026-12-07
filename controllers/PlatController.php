<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../models/Plat.php';

class PlatController extends Controller {

    // CREATE
    public function addPlat(Plat $p) {
        $sql = "INSERT INTO plat (restaurant_id, nom, categorie, prix, description, disponibilite)
                VALUES (:restaurant_id, :nom, :categorie, :prix, :description, :disponibilite)";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'restaurant_id' => $p->getRestaurantId(),
                'nom' => $p->getNom(),
                'categorie' => $p->getCategorie(),
                'prix' => $p->getPrix(),
                'description' => $p->getDescription(),
                'disponibilite' => $p->getDisponibilite()
            ]);
            return (int)$this->db()->lastInsertId();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // READ : tous les plats
    public function getAllPlats(): array {
        try {
            return $this->db()->query("SELECT * FROM plat ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // READ : un plat par son identifiant
    public function getPlatById(int $id) {
        try {
            $query = $this->db()->prepare("SELECT * FROM plat WHERE id = :id");
            $query->execute(['id' => $id]);
            $ligne = $query->fetch(PDO::FETCH_ASSOC);
            return $ligne ?: null;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return null;
        }
    }

    // UPDATE
    public function updatePlat(Plat $p, int $id): bool {
        $sql = "UPDATE plat SET restaurant_id = :restaurant_id, nom = :nom, categorie = :categorie,
                prix = :prix, description = :description, disponibilite = :disponibilite WHERE id = :id";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute([
                'restaurant_id' => $p->getRestaurantId(),
                'nom' => $p->getNom(),
                'categorie' => $p->getCategorie(),
                'prix' => $p->getPrix(),
                'description' => $p->getDescription(),
                'disponibilite' => $p->getDisponibilite(),
                'id' => $id
            ]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // DELETE
    public function deletePlat(int $id): bool {
        try {
            $query = $this->db()->prepare("DELETE FROM plat WHERE id = :id");
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->gererErreur($e);
            return false;
        }
    }

    // JOINTURE : plats avec le nom de leur restaurant
    public function getAllPlatsWithRestaurant(): array {
        $sql = "SELECT p.*, r.nom AS restaurant_nom
                FROM plat p
                INNER JOIN restaurant r ON r.id = p.restaurant_id
                ORDER BY r.nom, p.categorie, p.nom";
        try {
            return $this->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    // JOINTURE : le menu d'un restaurant
    public function getPlatsByRestaurant(int $restaurantId): array {
        $sql = "SELECT p.*, r.nom AS restaurant_nom
                FROM plat p
                INNER JOIN restaurant r ON r.id = p.restaurant_id
                WHERE p.restaurant_id = :rid
                ORDER BY FIELD(p.categorie, 'Entrée', 'Plat', 'Dessert', 'Boisson'), p.nom";
        try {
            $query = $this->db()->prepare($sql);
            $query->execute(['rid' => $restaurantId]);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->gererErreur($e);
            return [];
        }
    }

    public function countPlats(): int {
        try {
            return (int)$this->db()->query("SELECT COUNT(*) FROM plat")->fetchColumn();
        } catch (Exception $e) {
            $this->gererErreur($e);
            return 0;
        }
    }
}
