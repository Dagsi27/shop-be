<?php

namespace App\Entity\Traits;

namespace App\Entity\Traits;

trait BelongsToClientTrait
{
    public function getClientId(): int
    {
        return $this->clientId;
    }
}
