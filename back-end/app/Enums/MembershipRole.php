<?php

namespace App\Enums;

enum MembershipRole: string
{
    case ShopAdmin = 'shop_admin';
    case Technician = 'technician';
}
