<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Entity\Traits\ValidatableEntity;
use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;
use App\Validator\Constraints\Products as Constraints;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Product
{
    use Timestamp;
    use ValidatableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product_default'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Name cannot be blank.")]
    #[Assert\Length(max: 255, maxMessage: "Name cannot exceed 255 characters.")]
    #[Groups(['product_default'])]
    private ?string $name = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "Price cannot be blank.")]
    #[Assert\Positive(message: "Price must be a positive number.")]
    #[Groups(['product_default'])]
    private ?float $price = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 0, max: 100, notInRangeMessage: "Discount must be between 0% and 100%")]
    #[Groups(['product_default'])]
    private ?int $discount = null;

    #[ORM\Column(type: "integer")]
    #[Assert\NotBlank(message: "Quantity cannot be blank.")]
    #[Assert\PositiveOrZero(message: "Quantity must be a positive number or zero.")]
    #[Groups(['product_default'])]
    private ?int $quantity = 0;

    #[ORM\Column(type: "integer")]
    #[Assert\NotBlank(message: "Sold quantity cannot be blank.")]
    #[Assert\PositiveOrZero(message: "Sold quantity must be a positive number or zero.")]
    #[Groups(['product_default'])]
    #[Constraints\SoldQuantityNotExceedingQuantity]  // Apply custom constraint
    private ?int $soldQuantity = 0;

    #[ORM\Column(type: "text", nullable: true)]
    #[Assert\Length(max: 65535, maxMessage: "Description cannot exceed 65535 characters.")]
    #[Groups(['product_default'])]
    private ?string $description = null;

    #[Assert\Valid]
    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[SerializedName("category")]
    #[Groups(['product_default'])]
    private ?Category $category = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['product_default'])]
    private ?array $about = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Groups(['product_default'])]
    private $imageUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageName = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getDiscount(): ?int
    {
        return $this->discount;
    }

    public function setDiscount(?int $discount): static
    {
        $this->discount = $discount;

        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(?int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getSoldQuantity(): ?int
    {
        return $this->soldQuantity;
    }

    public function setSoldQuantity(?int $soldQuantity): static
    {
        $this->soldQuantity = $soldQuantity;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getAbout(): ?array
    {
        return $this->about;
    }

    public function setAbout(?array $about): static
    {
        $this->about = $about;

        return $this;
    }

    public function getImageUrl()
    {
        return $this->imageUrl;
    }

    public function setImageUrl($imageUrl): static
    {
        $this->imageUrl = $imageUrl;

        return $this;
    }

    public function getImageName(): ?string
    {
        return $this->imageName;
    }

    public function setImageName(?string $imageName): static
    {
        $this->imageName = $imageName;

        return $this;
    }
}