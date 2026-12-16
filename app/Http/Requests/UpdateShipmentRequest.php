<?php

namespace App\Http\Requests;

class UpdateShipmentRequest extends ShipmentFormRequest
{
    // Menggunakan aturan tanggal_staging default (required|date) agar admin/operator dapat memperbarui dokumen.
}
