<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_profiles')) {
            Schema::create('company_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('profile_code', 60)->unique();
                $table->string('mother_company_name', 150);
                $table->string('mother_company_display', 180)->nullable();
                $table->string('standards_label', 180)->nullable();
                $table->string('company_name', 200);
                $table->string('company_short_name', 60)->nullable();
                $table->string('company_tagline', 200)->nullable();
                $table->text('company_address')->nullable();
                $table->string('company_phone', 80)->nullable();
                $table->string('company_email', 120)->nullable();
                $table->string('company_website', 150)->nullable();
                $table->string('document_footer_text', 255)->nullable();
                $table->string('logo_path')->nullable();
                $table->unsignedSmallInteger('logo_width_px')->nullable();
                $table->unsignedSmallInteger('logo_height_px')->nullable();
                $table->unsignedSmallInteger('logo_max_height_pdf')->default(42);
                $table->unsignedSmallInteger('logo_max_height_web')->default(36);
                $table->timestamp('effective_from')->nullable()->index();
                $table->boolean('is_active')->default(false)->index();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('shipments') && ! Schema::hasColumn('shipments', 'company_profile_id')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->foreignId('company_profile_id')
                    ->nullable()
                    ->after('karyawan_id')
                    ->constrained('company_profiles')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('gate_passes') && ! Schema::hasColumn('gate_passes', 'company_profile_id')) {
            Schema::table('gate_passes', function (Blueprint $table) {
                $table->foreignId('company_profile_id')
                    ->nullable()
                    ->after('shipment_id')
                    ->constrained('company_profiles')
                    ->nullOnDelete();
            });
        }

        // Seed initial active profile (Lenzing / PT. South Pacific Viscose)
        $existingProfileId = DB::table('company_profiles')
            ->where('profile_code', 'INITIAL_LENZING')
            ->value('id');

        if (! $existingProfileId) {
            $companyName = 'PT. South Pacific Viscose';
            if (Schema::hasTable('system_settings')) {
                $settingName = DB::table('system_settings')->where('key', 'company_name')->value('value');
                if (is_string($settingName) && trim($settingName) !== '') {
                    $companyName = trim($settingName);
                }
            }

            // Copy initial logo to storage/app/public/branding/ so it is preserved independently
            $logoPath = null;
            $logoWidth = null;
            $logoHeight = null;
            $logoCandidates = [
                public_path('images/Logo-lenzing.png'),
                public_path('Logo-lenzing.png'),
            ];
            foreach ($logoCandidates as $candidate) {
                if (File::exists($candidate)) {
                    $target = 'branding/initial-logo-lenzing.png';
                    Storage::disk('public')->put($target, File::get($candidate));
                    $logoPath = $target;
                    $size = @getimagesize($candidate);
                    if (is_array($size)) {
                        $logoWidth = $size[0] ?? null;
                        $logoHeight = $size[1] ?? null;
                    }
                    break;
                }
            }

            $existingProfileId = DB::table('company_profiles')->insertGetId([
                'profile_code' => 'INITIAL_LENZING',
                'mother_company_name' => 'Lenzing',
                'mother_company_display' => 'Lenzing Group',
                'standards_label' => 'Lenzing Standards',
                'company_name' => $companyName,
                'company_short_name' => 'PT. SPV',
                'company_tagline' => 'Innovative by nature',
                'company_address' => 'Desa Cicadas, Purwakarta, Jawa Barat',
                'company_phone' => null,
                'company_email' => null,
                'company_website' => null,
                'document_footer_text' => 'Dokumen resmi sistem logistik & inspeksi.',
                'logo_path' => $logoPath,
                'logo_width_px' => $logoWidth,
                'logo_height_px' => $logoHeight,
                'logo_max_height_pdf' => 42,
                'logo_max_height_web' => 36,
                'effective_from' => '2020-01-01 00:00:00',
                'is_active' => true,
                'notes' => 'Profil awal bawaan sistem sebelum perubahan mother company.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Backfill all existing shipments & gate passes so old issued documents remain locked forever
        if ($existingProfileId) {
            if (Schema::hasTable('shipments') && Schema::hasColumn('shipments', 'company_profile_id')) {
                DB::table('shipments')
                    ->whereNull('company_profile_id')
                    ->update(['company_profile_id' => $existingProfileId]);
            }
            if (Schema::hasTable('gate_passes') && Schema::hasColumn('gate_passes', 'company_profile_id')) {
                DB::table('gate_passes')
                    ->whereNull('company_profile_id')
                    ->update(['company_profile_id' => $existingProfileId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gate_passes') && Schema::hasColumn('gate_passes', 'company_profile_id')) {
            Schema::table('gate_passes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('company_profile_id');
            });
        }

        if (Schema::hasTable('shipments') && Schema::hasColumn('shipments', 'company_profile_id')) {
            Schema::table('shipments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('company_profile_id');
            });
        }

        Schema::dropIfExists('company_profiles');
    }
};
