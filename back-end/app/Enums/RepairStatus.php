<?php

namespace App\Enums;

enum RepairStatus: string
{
    case Received = 'received';
    case Inspecting = 'inspecting';
    case WaitingForParts = 'waiting_for_parts';
    case Repairing = 'repairing';
    case Repaired = 'repaired';
    case ReadyForPickup = 'ready_for_pickup';
    case Delivered = 'delivered';
}
