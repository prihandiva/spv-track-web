<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewShipment();
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->canViewShipment($shipment);
    }

    public function create(User $user): bool
    {
        return $user->canCreateShipment();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $user->canEditShipment($shipment);
    }

    public function downloadReports(User $user): bool
    {
        return $user->canDownloadReports();
    }
}
