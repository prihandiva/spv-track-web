<?php

namespace App\Policies;

use App\Models\GatePass;
use App\Models\User;

class GatePassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessGatePass();
    }

    public function view(User $user, GatePass $gatePass): bool
    {
        return $user->canAccessGatePass();
    }

    public function createDraft(User $user): bool
    {
        return $user->canCreateGatePassDraft();
    }

    public function signRequestedIssued(User $user): bool
    {
        return $user->canSignRequestedIssued();
    }

    public function authorize(User $user): bool
    {
        return $user->canSignGatePass();
    }

    public function signSecurity(User $user): bool
    {
        return $user->canSignSecurity();
    }
}
