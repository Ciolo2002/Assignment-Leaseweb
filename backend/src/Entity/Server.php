<?php

namespace App\Entity;

use App\Repository\ServerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ServerRepository::class)]
class Server
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?ServerModel $model = null;

    #[ORM\Column(type: Types::SMALLINT)]
    private ?int $ram_capacity = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ram $ram = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Datacenter $datacenter = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $price = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Currency $currency = null;


    /**
     * @var Collection<int, ServerDisk>
     */
    #[ORM\OneToMany(targetEntity: ServerDisk::class, mappedBy: 'server', orphanRemoval: true)]
    private Collection $disks;

    public function __construct()
    {
        $this->disks = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getModel(): ?ServerModel
    {
        return $this->model;
    }

    public function setModel(?ServerModel $model): static
    {
        $this->model = $model;

        return $this;
    }

    public function getRamCapacity(): ?int
    {
        return $this->ram_capacity;
    }

    public function setRamCapacity(int $ram_capacity): static
    {
        $this->ram_capacity = $ram_capacity;

        return $this;
    }

    public function getRam(): ?Ram
    {
        return $this->ram;
    }

    public function setRam(?Ram $ram): static
    {
        $this->ram = $ram;

        return $this;
    }

    public function getDatacenter(): ?Datacenter
    {
        return $this->datacenter;
    }

    public function setDatacenter(?Datacenter $datacenter): static
    {
        $this->datacenter = $datacenter;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getCurrency(): ?Currency
    {
        return $this->currency;
    }

    public function setCurrency(?Currency $currency): static
    {
        $this->currency = $currency;

        return $this;
    }


    /**
     * @return Collection<int, ServerDisk>
     */
    public function getDisks(): Collection
    {
        return $this->disks;
    }

    public function addDisk(ServerDisk $disk): static
    {
        if (!$this->disks->contains($disk)) {
            $this->disks->add($disk);
            $disk->setServer($this);
        }

        return $this;
    }

    public function removeDisk(ServerDisk $disk): static
    {
        if ($this->disks->removeElement($disk)) {
            // set the owning side to null (unless already changed)
            if ($disk->getServer() === $this) {
                $disk->setServer(null);
            }
        }

        return $this;
    }
}