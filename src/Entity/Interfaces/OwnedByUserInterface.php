<?php

namespace App\Entity\Interfaces;

interface OwnedByUserInterface
{
    public function getUserId(): int;
}