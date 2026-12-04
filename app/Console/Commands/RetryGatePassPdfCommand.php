<?php

namespace App\Console\Commands;

use App\Models\GatePass;
use App\Services\StampPdfService;
use Illuminate\Console\Command;
use Throwable;

class RetryGatePassPdfCommand extends Command
{
    protected $signature = 'gate-pass:retry-pdf {shipment_id? : ID shipment tertentu (opsional)}';

    protected $description = 'Mencoba ulang pembuatan PDF untuk Gate Pass yang sudah di-approve tetapi PDF belum terbit.';

    public function handle(StampPdfService $pdfService): int
    {
        $query = GatePass::with('shipment')
            ->where('status', 'approved')
            ->whereIn('pdf_status', ['pending', 'failed']);

        if ($shipmentId = $this->argument('shipment_id')) {
            $query->where('shipment_id', (int) $shipmentId);
        }

        $gatePasses = $query->get();
        if ($gatePasses->isEmpty()) {
            $this->info('Tidak ada Gate Pass yang menunggu penerbitan ulang PDF.');

            return self::SUCCESS;
        }

        foreach ($gatePasses as $gatePass) {
            $stamp = $gatePass->signatureStamp();
            if (! $stamp || ! $gatePass->shipment) {
                $this->warn("Lewati {$gatePass->gate_pass_no}: snapshot stamp atau shipment tidak ditemukan.");
                continue;
            }

            try {
                $doc = $pdfService->publishVersion($stamp, $gatePass->shipment, $gatePass->approver);
                $gatePass->update(['pdf_status' => 'published', 'pdf_error' => null]);
                $this->info("Berhasil menerbitkan PDF {$gatePass->gate_pass_no} (versi {$doc->version}).");
            } catch (Throwable $e) {
                $gatePass->update(['pdf_status' => 'failed', 'pdf_error' => $e->getMessage()]);
                $this->error("Gagal {$gatePass->gate_pass_no}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
