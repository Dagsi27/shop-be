<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Entity\Traits\ValidatableEntity;
use App\Repository\ProductRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\HasLifecycleCallbacks]
/**
 * @OA\Schema(
 *     schema="Product",
 *     type="object",
 *     properties={
 *         @OA\Property(property="id", type="integer", example=1),
 *         @OA\Property(property="name", type="string", example="Sample Product"),
 *         @OA\Property(property="price", type="number", format="float", example=99.99),
 *         @OA\Property(property="discount", type="integer", example=10),
 *         @OA\Property(property="quantity", type="integer", example=100),
 *         @OA\Property(property="soldQuantity", type="integer", example=10),
 *         @OA\Property(property="description", type="string", example="This is a sample product description."),
 *         @OA\Property(property="condition", type="string", enum={"new", "used"}, example="new"),
 *         @OA\Property(property="rating", type="number", format="float", example=4.5),
 *         @OA\Property(property="category", type="string", example="Electronics"),
 *         @OA\Property(property="about", type="array", @OA\Items(type="string"), example={"Feature 1", "Feature 2"}),
 *         @OA\Property(property="image", type="array", @OA\Items(type="string", format="binary"), example={"image1.jpg", "image2.jpg"})
 *     }
 * )
 */
class Product
{
    use Timestamp;
    use ValidatableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product_default'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: "user_id", referencedColumnName: "id", onDelete: "CASCADE")]
    private User $user;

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
    private ?int $soldQuantity = 0;

    #[ORM\Column(type: "text", nullable: true)]
    #[Assert\Length(max: 65535, maxMessage: "Description cannot exceed 65535 characters.")]
    #[Groups(['product_default'])]
    private ?string $description = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "Condition cannot be blank.")]
    #[Assert\Choice(choices: ["new", "used"], message: "Condition must be either 'new' or 'used'.")]
    #[Groups(['product_default'])]
    private ?string $condition = null;

    #[ORM\Column(type: "float", nullable: true)]
    #[Assert\Range(min: 0, max: 5, notInRangeMessage: "Rating must be between 0 and 5.")]
    #[Groups(['product_default'])]
    private ?float $rating = null;

    #[Assert\Valid]
    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[SerializedName("category")]
    #[Groups(['product_default'])]
    private ?Category $category = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['product_default'])]
    private ?array $about = null;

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

    public function getCondition(): ?string
    {
        return $this->condition;
    }

    public function setCondition(string $condition): static
    {
        $this->condition = $condition;

        return $this;
    }

    public function getRating(): ?float
    {
        return $this->rating;
    }

    public function setRating(?float $rating): static
    {
        $this->rating = $rating;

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

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }
}