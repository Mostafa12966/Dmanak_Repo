<?php

namespace App\Services\Repairs;

use App\Enums\RepairStatus;
use InvalidArgumentException;

class RepairStatusTransition
{
    public function canTransition(RepairStatus $from, RepairStatus $to): bool
    {
        $allowed = [
            RepairStatus::Received->value => [
                RepairStatus::Inspecting->value,
            ],
            RepairStatus::Inspecting->value => [
                RepairStatus::WaitingForParts->value,
                RepairStatus::Repairing->value,
            ],
            RepairStatus::WaitingForParts->value => [
                RepairStatus::Repairing->value,
            ],
            RepairStatus::Repairing->value => [
                RepairStatus::Repaired->value,
            ],
            RepairStatus::Repaired->value => [
                RepairStatus::ReadyForPickup->value,
            ],
            RepairStatus::ReadyForPickup->value => [
                RepairStatus::Delivered->value,
            ],
            RepairStatus::Delivered->value => [],
        ];

        return in_array($to->value, $allowed[$from->value] ?? [], true);
    }

    public function assertAllowed(RepairStatus $from, RepairStatus $to): void
    {
        if (! $this->canTransition($from, $to)) {
            throw new InvalidArgumentException(
                "Repair status transition from {$from->value} to {$to->value} is not allowed."
            );
        }
    }

    public function allowedTransitions(RepairStatus $from): array
    {
        $allowed = [
            RepairStatus::Received->value => [
                RepairStatus::Inspecting,
            ],
            RepairStatus::Inspecting->value => [
                RepairStatus::WaitingForParts,
                RepairStatus::Repairing,
            ],
            RepairStatus::WaitingForParts->value => [
                RepairStatus::Repairing,
            ],
            RepairStatus::Repairing->value => [
                RepairStatus::Repaired,
            ],
            RepairStatus::Repaired->value => [
                RepairStatus::ReadyForPickup,
            ],
            RepairStatus::ReadyForPickup->value => [
                RepairStatus::Delivered,
            ],
            RepairStatus::Delivered->value => [],
        ];

        return $allowed[$from->value] ?? [];
    }
}
