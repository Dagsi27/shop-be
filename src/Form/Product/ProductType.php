<?php

namespace App\Form\Product;

use App\Entity\Category;
use App\Entity\Product;
use App\Form\Product\Image\ImageFileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Range;

class ProductType extends AbstractType
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('name', TextType::class, [
                'constraints' => [
                    new NotBlank(['message' => 'Name cannot be blank.']),
                    new Length(['max' => 255, 'maxMessage' => 'Name cannot exceed 255 characters.']),
                ],
            ])
            ->add('price', NumberType::class, [
                'constraints' => [
                    new NotBlank(['message' => 'Price cannot be blank.']),
                    new Positive(['message' => 'Price must be a positive number.']),
                ],
            ])
            ->add('discount', NumberType::class, [
                'required' => false,
                'constraints' => [
                    new Range(['min' => 0, 'max' => 100, 'notInRangeMessage' => 'Discount must be between 0% and 100%']),
                ],
            ])
            ->add('quantity', NumberType::class, [
                'constraints' => [
                    new Positive(['message' => 'Quantity must be a positive number.']),
                ],
            ])
            ->add('soldQuantity', NumberType::class, [
                'constraints' => [
                    new Positive(['message' => 'Sold quantity must be a positive number.']),
                ],
            ])
            ->add('description', TextareaType::class, [
                'required' => false,
                'constraints' => [
                    new Length(['max' => 65535, 'maxMessage' => 'Description cannot exceed 65535 characters.']),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'choices' => $this->getCategoryChoices(),
                'required' => false,
            ])
            ->add('image', CollectionType::class, [
                'entry_type' => ImageFileType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'mapped' => false,
                'required' => false,
            ])->add('condition', ChoiceType::class, [
                'choices' => [
                    'New' => 'new',
                    'Used' => 'used',
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Condition cannot be blank.']),
                    new Choice(['choices' => ['new', 'used'], 'message' => 'Condition must be either "new" or "used".']),
                ],
            ])
            ->add('rating', NumberType::class, [
                'required' => false,
                'constraints' => [
                    new Range(['min' => 0, 'max' => 5, 'notInRangeMessage' => 'Rating must be between 0 and 5.']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }

    private function getCategoryChoices(): array
    {
        $categories = $this->entityManager->getRepository(Category::class)->findAll();
        $categoryChoices = [];

        foreach ($categories as $category) {
            $categoryChoices[$category->getName()] = $category;
        }

        return $categoryChoices;
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}