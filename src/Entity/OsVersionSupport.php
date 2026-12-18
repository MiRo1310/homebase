<?php

namespace App\Entity;

use App\Repository\OsVersionSupport\OsVersionSupportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(fields: ['osId', 'name'])]
#[ORM\Entity(repositoryClass: OsVersionSupportRepository::class)]
class OsVersionSupport
{
    use  Timestampable;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private string $osId;

    #[ORM\Column(length: 50)]
    private string $name;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $codeName = null;
    #[ORM\Column(nullable: true, type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $eolFrom = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $releaseDate;
    #[ORM\Column]
    private bool $isLts;

    public function __construct(
        string              $osId,
        string              $name,
        bool                $isLts,
        \DateTimeImmutable  $releaseDate,
        ?\DateTimeImmutable $eolFrom = null,
        ?string             $codeName = null

    )
    {
        $this->setName($name);
        $this->setOsId($osId);
        $this->setIsLts($isLts);
        $this->setReleaseDate($releaseDate);
        $this->setEolFrom($eolFrom);
        $this->setCodeName($codeName);
    }

    /**
     * @return string
     */
    public function getOsId(): string
    {
        return $this->osId;
    }

    /**
     * @param string $osId
     */
    public function setOsId(string $osId): void
    {
        $this->osId = $osId;
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return string|null
     */
    public function getCodeName(): ?string
    {
        return $this->codeName;
    }

    /**
     * @param string|null $codeName
     */
    public function setCodeName(?string $codeName): void
    {
        $this->codeName = $codeName;
    }

    /**
     * @return ?\DateTimeImmutable
     */
    public function getEolFrom(): ?\DateTimeImmutable
    {
        return $this->eolFrom;
    }

    /**
     * @param ?\DateTimeImmutable $eolFrom
     */
    public function setEolFrom(?\DateTimeImmutable $eolFrom): void
    {
        $this->eolFrom = $eolFrom;
    }

    /**
     * @return bool
     */
    public function isLts(): bool
    {
        return $this->isLts;
    }

    /**
     * @param bool|null $isLts
     */
    public function setIsLts(?bool $isLts): void
    {
        $this->isLts = $isLts ?? false;
    }

    /**
     * @param \DateTimeImmutable $releaseDate
     */
    public function setReleaseDate(\DateTimeImmutable $releaseDate): void
    {
        $this->releaseDate = $releaseDate;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getReleaseDate(): \DateTimeImmutable
    {
        return $this->releaseDate;
    }
}
