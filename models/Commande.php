<?php
class Commande {
    public const STATUTS = ['En attente', 'Confirmée', 'En préparation', 'Prête', 'Refusée'];

    private ?int $id = null;
    private int $restaurantId;
    private string $client;
    private float $montant;
    private string $statut;

    public function __construct(int $restaurantId, string $client, float $montant, string $statut = 'En attente') {
        $this->restaurantId = $restaurantId;
        $this->client = $client;
        $this->montant = $montant;
        $this->statut = $statut;
    }

    public function getId(): ?int { return $this->id; }
    public function getRestaurantId(): int { return $this->restaurantId; }
    public function getClient(): string { return $this->client; }
    public function getMontant(): float { return $this->montant; }
    public function getStatut(): string { return $this->statut; }

    public function setId(int $id): void { $this->id = $id; }
    public function setRestaurantId(int $restaurantId): void { $this->restaurantId = $restaurantId; }
    public function setClient(string $client): void { $this->client = $client; }
    public function setMontant(float $montant): void { $this->montant = $montant; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
}
