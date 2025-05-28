<?php

namespace App\Entity;

use App\Repository\ProductImageRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductImageRepository::class)]
class ProductImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product_image_list'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'images')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['product_image_list'])]
    private ?Product $product = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['product_image_list'])]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    #[Groups(['product_image_list'])]
    private ?string $originalName = null;

    #[ORM\Column(length: 255)]
    #[Groups(['product_image_list'])]
    private ?string $url = null;

    #[ORM\Column(length: 6, nullable: true)]
    #[Groups(['product_image_list'])]
    private ?string $extension = null;

    #[ORM\Column]
    #[Groups(['product_image_list'])]
    private ?int $displayOrder = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): static
    {
        $this->product = $product;
        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getOriginalName(): ?string
    {
        return $this->originalName;
    }

    public function setOriginalName(string $originalName): static
    {
        $this->originalName = $originalName;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function getExtension(): ?string
    {
        return $this->extension;
    }

    public function setExtension(?string $extension): static
    {
        $this->extension = $extension;

        return $this;
    }

    public function getDisplayOrder(): ?int
    {
        return $this->displayOrder;
    }

    public function setDisplayOrder(int $displayOrder): static
    {
        $this->displayOrder = $displayOrder;

        return $this;
    }

    /*
     * No need because i have already ProductImageSubscriber, but it some option.
     *
     * #[ORM\PrePersist]
    public function setInitialDisplayOrder(): void
    {
        if ($this->displayOrder === null && $this->product !== null) {
            $this->displayOrder = count($this->product->getImages()) + 1;
        }
    }*/
}
