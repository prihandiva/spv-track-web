<?php

namespace App\Http\Controllers;

use App\Models\UserSignature;
use App\Services\UserSignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;

class UserSignatureController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();
        if ($user && $user->isSuperadmin()) {
            return redirect()->route('settings.signatures.index');
        }

        $signatures = $user->signatures()->get();
        $activeSignature = $signatures->first(fn ($s) => $s->is_active && $s->status === UserSignature::STATUS_APPROVED);

        return view('signatures.index', compact('user', 'signatures', 'activeSignature'));
    }

    public function storeDrawn(Request $request, UserSignatureService $service): RedirectResponse
    {
        if (auth()->user()?->isSuperadmin()) {
            return redirect()->route('settings.signatures.index')
                ->with('error', 'Akun Superadmin tidak membuat tanda tangan transaksi dan hanya bertugas menyetujui TTD user.');
        }
        $validated = $request->validate([
            'signature_data_uri' => ['required', 'string'],
        ], [
            'signature_data_uri.required' => 'Silakan gambar tanda tangan di kanvas terlebih dahulu.',
        ]);

        try {
            $service->storeFromDataUri(auth()->user(), $validated['signature_data_uri']);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('signatures.index')->with('error', $e->getMessage());
        }

        return redirect()->route('signatures.index')
            ->with('success', 'Tanda tangan berhasil disimpan dan berstatus menunggu persetujuan admin.');
    }

    public function storeUploaded(Request $request, UserSignatureService $service): RedirectResponse
    {
        if (auth()->user()?->isSuperadmin()) {
            return redirect()->route('settings.signatures.index')
                ->with('error', 'Akun Superadmin tidak membuat tanda tangan transaksi dan hanya bertugas menyetujui TTD user.');
        }
        $request->validate([
            'signature_file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'processed_data_uri' => ['nullable', 'string'],
        ], [
            'signature_file.required' => 'Pilih file gambar tanda tangan (PNG/JPG/WebP, maks 2 MB).',
            'signature_file.mimes' => 'Format file harus PNG, JPG, atau WebP.',
            'signature_file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            $processedDataUri = trim((string) $request->input('processed_data_uri', ''));
            if ($processedDataUri !== '') {
                // Jika user sudah melakukan crop/hapus latar di browser, simpan dari data URI namun tetap re-encode di server
                if (! preg_match('/^data:image\/(png|jpeg|webp);base64,(.+)$/i', $processedDataUri, $m)) {
                    throw new InvalidArgumentException('Format pratinjau gambar tidak valid.');
                }
                $binary = base64_decode($m[2], true);
                if ($binary === false || $binary === '') {
                    throw new InvalidArgumentException('Data pratinjau gambar kosong.');
                }
                $service->storePendingSignature(
                    auth()->user(),
                    $binary,
                    UserSignature::SOURCE_UPLOADED,
                    false
                );
            } else {
                $service->storeFromUploadedFile(auth()->user(), $request->file('signature_file'), true);
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('signatures.index')->with('error', $e->getMessage());
        }

        return redirect()->route('signatures.index')
            ->with('success', 'Foto tanda tangan berhasil diproses dan menunggu persetujuan admin.');
    }

    public function preview(UserSignature $signature): Response
    {
        $user = auth()->user();
        if (! $user || ((int) $signature->user_id !== (int) $user->id && ! $user->isSuperadmin() && ! $user->isAdmin())) {
            abort(403);
        }

        $disk = (string) config('signature.storage_disk', 'local');
        if (! Storage::disk($disk)->exists($signature->file_path)) {
            abort(404);
        }

        return response(Storage::disk($disk)->get($signature->file_path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }

    public function adminIndex(): View
    {
        $pendingSignatures = UserSignature::with('user')
            ->where('status', UserSignature::STATUS_PENDING)
            ->latest('uploaded_at')
            ->get();

        $recentSignatures = UserSignature::with(['user', 'approver'])
            ->where('status', '!=', UserSignature::STATUS_PENDING)
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->get();

        return view('signatures.admin', compact('pendingSignatures', 'recentSignatures'));
    }

    public function approve(UserSignature $signature, UserSignatureService $service): RedirectResponse
    {
        $service->approveSignature($signature, auth()->user());

        return redirect()->route('settings.signatures.index')
            ->with('success', "Tanda tangan {$signature->user?->nama_warehouse} telah disetujui dan diaktifkan.");
    }

    public function reject(Request $request, UserSignature $signature, UserSignatureService $service): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $service->rejectSignature($signature, auth()->user(), $validated['reason']);

        return redirect()->route('settings.signatures.index')
            ->with('success', "Tanda tangan {$signature->user?->nama_warehouse} ditolak.");
    }
}
