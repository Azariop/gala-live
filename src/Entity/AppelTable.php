<?php

namespace App\Entity;

use App\Repository\AppelTableRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AppelTableRepository::class)]
class AppelTable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $numeroTable = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $note = null;

    // 'en_attente', 'pris_en_charge', ou 'termine'
    #[ORM\Column(length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $collecteur = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $prioritaire = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getNumeroTable(): string { return $this->numeroTable; }
    public function setNumeroTable(string $numeroTable): static { $this->numeroTable = $numeroTable; return $this; }

    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $note): static { $this->note = $note; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getCollecteur(): ?User { return $this->collecteur; }
    public function setCollecteur(?User $collecteur): static { $this->collecteur = $collecteur; return $this; }

    public function isPrioritaire(): bool { return $this->prioritaire; }
    public function setPrioritaire(bool $prioritaire): static { $this->prioritaire = $prioritaire; return $this; }
}