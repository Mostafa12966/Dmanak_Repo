<?php

namespace App\Enums;

enum ShopStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function canPerformStaffOperations(): bool
    {
        return $this === self::Approved;
    }
}
