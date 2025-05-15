<?php

namespace App\Entity\Interfaces;

use App\Entity\User;

interface OwnedByUserInterface
{
    public function getUser(): ?User;
}