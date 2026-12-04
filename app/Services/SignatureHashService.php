<?php

namespace App\Services;

use App\Models\SignatureStamp;
use Carbon\CarbonInterface;

class SignatureHashService
{
    private const BASE62_ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    /**
     * Hasilkan token acak CSPRNG base62 (default 20 karakter, minimal 16).
     */
    public function generateToken(int $length = 20): string
    {
        $length = max(16, $length);
        $alphabetLen = strlen(self::BASE62_ALPHABET);
        $token = '';

        while (strlen($token) < $length) {
            $bytes = random_bytes($length);
            for ($i = 0, $n = strlen($bytes); $i < $n && strlen($token) < $length; $i++) {
                $ord = ord($bytes[$i]);
                // Rejection sampling agar distribusi uniform (248 = 4 * 62)
                if ($ord < 248) {
                    $token .= self::BASE62_ALPHABET[$ord % $alphabetLen];
                }
            }
        }

        return $token;
    }

    /**
     * Susun string kanonik dengan urutan field tetap untuk HMAC-SHA256.
     */
    public function canonicalPayload(array $data): string
    {
        $approvedAt = $data['approved_at'] ?? '';
        if ($approvedAt instanceof CarbonInterface) {
            $approvedAt = $approvedAt->copy()->utc()->format('Y-m-d\TH:i:s\Z');
        }

        $fields = [
            (string) ($data['token'] ?? ''),
            (string) ($data['source_signature_id'] ?? ''),
            (string) ($data['signer_name'] ?? ''),
            (string) ($data['signer_position'] ?? ''),
            (string) ($data['signer_department'] ?? ''),
            (string) ($data['signer_nik'] ?? ''),
            (string) ($data['document_type'] ?? ''),
            (string) ($data['document_number'] ?? ''),
            (string) ($data['signature_role'] ?? 'authorized_by'),
            (string) ($data['packing_list_no'] ?? ''),
            (string) ($data['container_no'] ?? ''),
            (string) ($data['seal_no'] ?? ''),
            (string) ($data['plate_no'] ?? ''),
            (string) ($data['ttd_path'] ?? ''),
            (string) ($data['ttd_hash'] ?? ''),
            (string) $approvedAt,
            (string) ($data['approved_by_user_id'] ?? ''),
        ];

        return implode('|', $fields);
    }

    public function computeRecordHash(array $data): string
    {
        $secret = (string) config('signature.hmac_secret');

        return hash_hmac('sha256', $this->canonicalPayload($data), $secret);
    }

    public function verifyRecordHash(SignatureStamp $stamp): bool
    {
        $expected = $this->computeRecordHash([
            'token' => $stamp->token,
            'source_signature_id' => $stamp->source_signature_id,
            'signer_name' => $stamp->signer_name,
            'signer_position' => $stamp->signer_position,
            'signer_department' => $stamp->signer_department,
            'signer_nik' => $stamp->signer_nik,
            'document_type' => $stamp->document_type,
            'document_number' => $stamp->document_number,
            'signature_role' => $stamp->signature_role ?: 'authorized_by',
            'packing_list_no' => $stamp->packing_list_no,
            'container_no' => $stamp->container_no,
            'seal_no' => $stamp->seal_no,
            'plate_no' => $stamp->plate_no,
            'ttd_path' => $stamp->ttd_path,
            'ttd_hash' => $stamp->ttd_hash,
            'approved_at' => $stamp->approved_at,
            'approved_by_user_id' => $stamp->approved_by_user_id,
        ]);

        return hash_equals((string) $stamp->record_hash, $expected);
    }

    public function buildVerifyUrl(string $token): string
    {
        $base = rtrim((string) config('signature.verify_base_url'), '/');

        return "{$base}/v/{$token}";
    }
}
