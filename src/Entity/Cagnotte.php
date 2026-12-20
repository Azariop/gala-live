<?php

namespace App\Entity;

use App\Repository\CagnotteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CagnotteRepository::class)]
class Cagnotte
{
    public const DEFAULT_HELLOASSO_URL = 'https://www.helloasso.com/associations/association-espoir-saint-marcel-les-valence/collectes/travaux-de-mise-aux-normes-erp-etablissements-recevant-du-public';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $nom = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private float $objectif = 10000.0;

    // 'arc', 'anneau', ou 'barre'
    #[ORM\Column(length: 30)]
    private string $styleGraphique = 'arc';

    #[ORM\Column]
    private bool $afficherTopDonateurs = true;

    #[ORM\Column]
    private bool $estActive = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $iban = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $lienHelloAsso = self::DEFAULT_HELLOASSO_URL;

    #[ORM\Column(options: ['default' => false])]
    private bool $afficherCerfa = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $messageBandeau = null;

    #[ORM\Column(options: ['default' => 1000])]
    private float $seuilNotificationGrosDon = 1000.0;

    /**
     * @var Collection<int, Don>
     */
    #[ORM\OneToMany(targetEntity: Don::class, mappedBy: 'cagnotte', orphanRemoval: true)]
    private Collection $dons;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->dons = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getObjectif(): float { return $this->objectif; }
    public function setObjectif(float $objectif): static { $this->objectif = $objectif; return $this; }

    public function getStyleGraphique(): string { return $this->styleGraphique; }
    public function setStyleGraphique(string $styleGraphique): static { $this->styleGraphique = $styleGraphique; return $this; }

    public function isAfficherTopDonateurs(): bool { return $this->afficherTopDonateurs; }
    public function setAfficherTopDonateurs(bool $afficherTopDonateurs): static { $this->afficherTopDonateurs = $afficherTopDonateurs; return $this; }

    public function isEstActive(): bool { return $this->estActive; }
    public function setEstActive(bool $estActive): static { $this->estActive = $estActive; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /**
     * @return Collection<int, Don>
     */
    public function getDons(): Collection { return $this->dons; }

    public function addDon(Don $don): static
    {
        if (!$this->dons->contains($don)) {
            $this->dons->add($don);
            $don->setCagnotte($this);
        }
        return $this;
    }

    public function removeDon(Don $don): static
    {
        $this->dons->removeElement($don);
        return $this;
    }

    public function getIban(): ?string { return $this->iban; }
    public function setIban(?string $iban): static { $this->iban = $iban; return $this; }

    public function getLienHelloAsso(): string
    {
        $lien = trim((string) $this->lienHelloAsso);
        return $lien !== '' ? $lien : self::DEFAULT_HELLOASSO_URL;
    }

    public function setLienHelloAsso(?string $lienHelloAsso): static
    {
        $this->lienHelloAsso = $lienHelloAsso !== null && trim($lienHelloAsso) !== ''
            ? trim($lienHelloAsso)
            : self::DEFAULT_HELLOASSO_URL;
        return $this;
    }

    public function isAfficherCerfa(): bool { return $this->afficherCerfa; }
    public function setAfficherCerfa(bool $afficherCerfa): static { $this->afficherCerfa = $afficherCerfa; return $this; }

    public function getMessageBandeau(): ?string { return $this->messageBandeau; }
    public function setMessageBandeau(?string $messageBandeau): static { $this->messageBandeau = $messageBandeau; return $this; }

    public function getSeuilNotificationGrosDon(): float { return $this->seuilNotificationGrosDon; }
    public function setSeuilNotificationGrosDon(float $seuil): static { $this->seuilNotificationGrosDon = $seuil; return $this; }
}