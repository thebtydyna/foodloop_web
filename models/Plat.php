<?php
class Plat {
    public const CATEGORIES = ['Entrée', 'Plat', 'Dessert', 'Boisson'];
    public const DISPONIBILITES = ['Disponible', 'Indisponible'];

    private ?int $id = null;
    private int $restaurantId;
    private string $nom;
    private string $categorie;
    private float $prix;
    private ?string $description;
    private string $disponibilite;

    public function __construct(int $restaurantId, string $nom, string $categorie, float $prix, ?string $description, string $disponibilite) {
        $this->restaurantId = $restaurantId;
        $this->nom = $nom;
        $this->categorie = $categorie;
        $this->prix = $prix;
        $this->description = $description;
        $this->disponibilite = $disponibilite;
    }

    public function getId(): ?int { return $this->id; }
    public function getRestaurantId(): int { return $this->restaurantId; }
    public function getNom(): string { return $this->nom; }
    public function getCategorie(): string { return $this->categorie; }
    public function getPrix(): float { return $this->prix; }
    public function getDescription(): ?string { return $this->description; }
    public function getDisponibilite(): string { return $this->disponibilite; }

    public function setId(int $id): void { $this->id = $id; }
    public function setRestaurantId(int $restaurantId): void { $this->restaurantId = $restaurantId; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }
    public function setPrix(float $prix): void { $this->prix = $prix; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setDisponibilite(string $disponibilite): void { $this->disponibilite = $disponibilite; }
}
