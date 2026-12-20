<?php

namespace App\Entity;

use App\Repository\DonRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DonRepository::class)]
class Don
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private float $montant = 0.0;

    // 'especes', 'cb', 'cheque', 'promesse', ou 'helloasso'
    #[ORM\Column(length: 20)]
    private string $type = 'especes';

    // 'encaisse' ou 'en_attente'
    #[ORM\Column(length: 20)]
    private string $statut = 'encaisse';

    // Masque le nom sur l'écran géant tout en gardant les infos en BDD (RIB/CERFA)
    #[ORM\Column]
    private bool $estAnonymeEcran = false;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $donateurNom = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $donateurPrenom = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $donateurEmail = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $donateurTelephone = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $donateurAdresse = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $numeroTable = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'dons')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Cagnotte $cagnotte = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $collecteur = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $messageValide = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getMontant(): float { return $this->montant; }
    public function setMontant(float $montant): static { $this->montant = $montant; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }

    public function isEstAnonymeEcran(): bool { return $this->estAnonymeEcran; }
    public function setEstAnonymeEcran(bool $estAnonymeEcran): static { $this->estAnonymeEcran = $estAnonymeEcran; return $this; }

    public function getDonateurNom(): ?string { return $this->donateurNom; }
    public function setDonateurNom(?string $donateurNom): static { $this->donateurNom = $donateurNom; return $this; }

    public function getDonateurPrenom(): ?string { return $this->donateurPrenom; }
    public function setDonateurPrenom(?string $donateurPrenom): static { $this->donateurPrenom = $donateurPrenom; return $this; }

    public function getDonateurEmail(): ?string { return $this->donateurEmail; }
    public function setDonateurEmail(?string $donateurEmail): static { $this->donateurEmail = $donateurEmail; return $this; }

    public function getDonateurTelephone(): ?string { return $this->donateurTelephone; }
    public function setDonateurTelephone(?string $donateurTelephone): static { $this->donateurTelephone = $donateurTelephone; return $this; }

    public function getDonateurAdresse(): ?string { return $this->donateurAdresse; }
    public function setDonateurAdresse(?string $donateurAdresse): static { $this->donateurAdresse = $donateurAdresse; return $this; }

    public function getNumeroTable(): ?string { return $this->numeroTable; }
    public function setNumeroTable(?string $numeroTable): static { $this->numeroTable = $numeroTable; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getCagnotte(): ?Cagnotte { return $this->cagnotte; }
    public function setCagnotte(?Cagnotte $cagnotte): static { $this->cagnotte = $cagnotte; return $this; }

    public function getCollecteur(): ?User { return $this->collecteur; }
    public function setCollecteur(?User $collecteur): static { $this->collecteur = $collecteur; return $this; }

    public function getNomAffiche(): string
    {
        if ($this->estAnonymeEcran) {
            return 'Donateur anonyme';
        }
        $complet = trim(($this->donateurPrenom ?? '') . ' ' . ($this->donateurNom ?? ''));
        return $complet !== '' ? $complet : 'Donateur anonyme';
    }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $message): static { $this->message = $message; return $this; }

    public function isMessageValide(): bool { return $this->messageValide; }
    public function setMessageValide(bool $messageValide): static { $this->messageValide = $messageValide; return $this; }
}