<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    private string $role = "ROLE_USER";

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    private ?string $pseudoMinecraft = null;

    #[ORM\Column(length: 255)]
    private ?string $UuidMinecraft = null;

    #[ORM\Column]
    private int $credits = 0;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $inventory = [];

    #[ORM\Column(nullable: true)]
    private ?int $id_faction = null;

    #[ORM\Column]
    private ?\DateTime $dateInscription = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPseudoMinecraft(): ?string
    {
        return $this->pseudoMinecraft;
    }

    public function setPseudoMinecraft(string $pseudoMinecraft): static
    {
        $this->pseudoMinecraft = $pseudoMinecraft;

        return $this;
    }

    public function getUuidMinecraft(): ?string
    {
        return $this->UuidMinecraft;
    }

    public function setUuidMinecraft(string $UuidMinecraft): static
    {
        $this->UuidMinecraft = $UuidMinecraft;

        return $this;
    }

    public function getCredits(): ?int
    {
        return $this->credits;
    }

    public function setCredits(int $credits): static
    {
        $this->credits = $credits;

        return $this;
    }

    public function getDateInscription(): ?\DateTime
    {
        return $this->dateInscription;
    }

    public function setDateInscription(\DateTime $dateInscription): static
    {
        $this->dateInscription = $dateInscription;

        return $this;
    }

    public function getIdFaction(): ?int
    {
        return $this->id_faction;
    }

    public function setIdFaction(int $id_faction): static
    {
        $this->id_faction = $id_faction;

        return $this;
    }

    public function getInventory(): ?array
    {
        return $this->inventory;
    }

    public function setInventory(?array $inventory): static
    {
        $this->inventory = $inventory;

        return $this;
    }
}
