<?php

namespace App\Http\Resources\Default\UploadData;


use Symfony\Component\Validator\Constraints as Assert;

class UploadDataCollection
{
    /**
     * @var UploadData[]
     */
    #[Assert\NotNull]
    #[Assert\Count(min: 1)]
    #[Assert\All([new Assert\Type(type: UploadData::class)])]
    #[Assert\Valid]
    public array $items = [];

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }
}