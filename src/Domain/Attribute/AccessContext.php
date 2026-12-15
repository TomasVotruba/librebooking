<?php

declare(strict_types=1);

namespace LibreBooking\Domain\Attribute;

/**
 * Who is looking at a subject: its owner (or someone acting for the owner) or an admin for it.
 */
final class AccessContext
{
    public function __construct(
        public readonly bool $isOwner,
        public readonly bool $isAdmin,
    ) {
    }
}
