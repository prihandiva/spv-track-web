<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SopPhotoPoint extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'jenis_pengiriman',
        'urutan',
        'nama_titik',
        'deskripsi',
        'tipe_item',
        'wajib',
    ];

    protected function casts(): array
    {
        return [
            'wajib' => 'boolean',
        ];
    }

    public function evidenceItems(): HasMany
    {
        return $this->hasMany(EvidenceItem::class);
    }

    /**
     * Scope query to order by sequence.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('urutan');
    }

    /**
     * Standard 29 default points definition (SPV-QMS-LO-001-W025).
     */
    public static function defaultPoints(): array
    {
        return [
            ['urutan' => 1, 'nama_titik' => 'Plat Nomor Truck / Container', 'deskripsi' => 'Photo plat nomor truck / container secara jelas sebelum pemuatan', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 2, 'nama_titik' => 'Fibre/Bales di Loading Area', 'deskripsi' => 'Photo fibre/bales di loading/staging area yang sudah dikumpulkan', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 3, 'nama_titik' => 'Nomor Bale Terlihat (Zoomed)', 'deskripsi' => 'Photo fibre/bales di loading area, dengan nomor bale harus terlihat jelas (zoomed)', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => true, 'jenis_pengiriman' => 'both'],
            ['urutan' => 4, 'nama_titik' => 'Fibre/Bales Bagian Depan Dibersihkan', 'deskripsi' => 'Photo fibre/bales bagian depan sedang dibersihkan sebelum masuk container', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => true, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 5, 'nama_titik' => 'Fibre/Bales Bagian Samping Dibersihkan', 'deskripsi' => 'Photo fibre/bales bagian samping sedang dibersihkan sebelum masuk container', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => true, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 6, 'nama_titik' => 'Fibre/Bales Bagian Atas Dibersihkan', 'deskripsi' => 'Photo fibre/bales bagian atas telah dibersihkan sebelum masuk container', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => true, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 7, 'nama_titik' => 'Pintu Container Kiri Bagian Dalam', 'deskripsi' => 'Photo pintu container sisi kiri bagian dalam dalam keadaan bersih sebelum pemuatan', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 8, 'nama_titik' => 'Pintu Container Kanan Bagian Dalam', 'deskripsi' => 'Photo pintu container sisi kanan bagian dalam dalam keadaan bersih sebelum pemuatan', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 9, 'nama_titik' => 'Container Sisi Kiri Bagian Luar', 'deskripsi' => 'Photo sisi kiri bagian luar (dari arah depan container), no. container harus terbaca', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => true, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 10, 'nama_titik' => 'Container Sisi Kanan Bagian Luar', 'deskripsi' => 'Photo sisi kanan bagian luar (dari arah depan container)', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 11, 'nama_titik' => 'Lantai Container Kosong', 'deskripsi' => 'Photo lantai container dalam keadaan masih kosong (wajib ada terpal untuk non woven)', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 12, 'nama_titik' => 'Bagian Atas Dalam Container', 'deskripsi' => 'Photo bagian atas dalam container', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 13, 'nama_titik' => 'Container Sisi Kanan Bagian Dalam', 'deskripsi' => 'Photo sisi kanan bagian dalam container (no. container harus terbaca)', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => true, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 14, 'nama_titik' => 'Container Sisi Kiri Bagian Dalam', 'deskripsi' => 'Photo sisi kiri bagian dalam container', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 15, 'nama_titik' => 'Swab Test Dinding Container Kiri', 'deskripsi' => 'Photo swab test permukaan dinding container sebelah kiri menggunakan majun', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 16, 'nama_titik' => 'Swab Test Dinding Container Kanan', 'deskripsi' => 'Photo swab test permukaan dinding container sebelah kanan menggunakan majun', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 17, 'nama_titik' => 'Swab Test Dinding Container Depan', 'deskripsi' => 'Photo swab test permukaan dinding container bagian depan menggunakan majun', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 18, 'nama_titik' => 'Terisi Fibre/Bales Baris Pertama', 'deskripsi' => 'Photo container terisi fibre/bales baris pertama', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 19, 'nama_titik' => 'Terisi Fibre/Bales Setengah Container', 'deskripsi' => 'Photo container terisi fibre/bales setengah container', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 20, 'nama_titik' => 'Terisi Fibre/Bales Sudah Penuh', 'deskripsi' => 'Photo container terisi fibre/bales sudah penuh dan rapi', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 21, 'nama_titik' => 'Container Tertutup Satu Pintu', 'deskripsi' => 'Photo container tertutup satu pintu (no. container harus terbaca)', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => true, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 22, 'nama_titik' => 'Pintu Container Dalam Keadaan Terkunci', 'deskripsi' => 'Photo pintu container dalam keadaan tertutup dan terkunci', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 23, 'nama_titik' => 'Pintu Tertutup Tampak Segel, Container & Nopol', 'deskripsi' => 'Photo pintu container tertutup tampak segel BC, pelayaran, no. container & nopol', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => true, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 24, 'nama_titik' => 'Segel Pelayaran (Zoomed)', 'deskripsi' => 'Photo segel pelayaran di-zoom agar nomor segel terbaca jelas', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 25, 'nama_titik' => 'Dua Ban Menggunakan Ganjal / Stopper', 'deskripsi' => 'Photo dua ban truk/container menggunakan ganjal / stopper', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 26, 'nama_titik' => 'Container / Truck Checklist', 'deskripsi' => 'Photo dokumen Container Checklist (Export) / Truck Checklist (Lokal)', 'tipe_item' => 'foto', 'wajib' => false, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 27, 'nama_titik' => 'Bales Inspection Ball', 'deskripsi' => 'Photo dokumen Bales Inspection Ball', 'tipe_item' => 'foto', 'wajib' => false, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 28, 'nama_titik' => 'Surat Jalan dan Scanner OK', 'deskripsi' => 'Photo dokumen Surat Jalan dan status scanner OK', 'tipe_item' => 'foto', 'wajib' => true, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
            ['urutan' => 29, 'nama_titik' => 'Video Singkat Kondisi Loading', 'deskripsi' => 'Video singkat dokumentasi kondisi loading / pemuatan', 'tipe_item' => 'video', 'wajib' => false, 'perlu_ocr_container' => false, 'perlu_deteksi_orang' => false, 'perlu_deteksi_barcode' => false, 'jenis_pengiriman' => 'both'],
        ];
    }
}
