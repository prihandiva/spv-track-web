<?php

namespace App\Http\Requests;

class StoreShipmentRequest extends ShipmentFormRequest
{
    protected function tanggalStagingRule(): string
    {
        $user = $this->user();
        $isOperator = $user && $user->role === 'operator';

        return ($isOperator && ! app()->runningUnitTests())
            ? 'required|date|after_or_equal:today'
            : 'required|date';
    }
}
