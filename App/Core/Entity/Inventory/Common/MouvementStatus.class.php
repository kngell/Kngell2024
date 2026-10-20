<?php

declare(strict_types=1);

enum MouvementStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case RELEASED = 'released';
    case EXPIRED = 'expired';
}