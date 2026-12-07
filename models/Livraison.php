<?php
class Livraison {
    public const STATUTS = ['À assigner', 'En cours', 'Livrée', 'Annulée'];

    private ?int $id = null;
    private int $commandeId;
    private ?int $livreurId;
    private string $adresse;
    private string $statut;

    public function __construct(int $commandeId, ?int $livreurId, string $adresse, string $statut = 'À assigner') {
        $this->commandeId = $commandeId;
        $this->livreurId = $livreurId;
        $this->adresse = $adresse;
        $this->statut = $statut;
    }

    public function getId(): ?int { return $this->id; }
    public function getCommandeId(): int { return $this->commandeId; }
    public function getLivreurId(): ?int { return $this->livreurId; }
    public function getAdresse(): string { return $this->adresse; }
    public function getStatut(): string { return $this->statut; }

    public function setId(int $id): void { $this->id = $id; }
    public function setCommandeId(int $commandeId): void { $this->commandeId = $commandeId; }
    public function setLivreurId(?int $livreurId): void { $this->livreurId = $livreurId; }
    public function setAdresse(string $adresse): void { $this->adresse = $adresse; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
}
