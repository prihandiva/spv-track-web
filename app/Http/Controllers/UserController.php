<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\MasterExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    /**
     * Display a listing of system users.
     */
    public function index(Request $request): View
    {
        $showingTrashed = $request->boolean('trashed');
        $query = ($showingTrashed ? User::onlyTrashed() : User::query())->withCount('shipments')->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! $showingTrashed && ($role = $request->input('role'))) {
            $query->where('role', $role);
        }

        $users = $query->paginate(10)->withQueryString();

        $totalUsers = User::count();
        $totalSuperadmin = User::where('role', 'superadmin')->count();
        $totalAdmin = User::where('role', 'admin')->count();
        $totalSupervisor = User::where('role', 'supervisor')->count();
        $totalManager = User::where('role', 'manager')->count();
        $totalBondedZone = User::where('role', 'bondedzone')->count();
        $totalSecurity = User::where('role', 'security')->count();
        $totalOperator = User::where('role', 'operator')->count();
        $totalTerhapus = User::onlyTrashed()->count();

        $roles = Role::all();

        return view('settings.users.index', compact(
            'users',
            'totalUsers',
            'totalSuperadmin',
            'totalAdmin',
            'totalSupervisor',
            'totalManager',
            'totalBondedZone',
            'totalSecurity',
            'totalOperator',
            'totalTerhapus',
            'showingTrashed',
            'roles'
        ));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')->whereNull('deleted_at')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:superadmin,admin,supervisor,manager,bondedzone,security,operator'],
            'logistics_scope' => [
                Rule::requiredIf(fn () => in_array($request->input('role'), User::SCOPED_ROLES, true)),
                'nullable',
                'string',
                'in:inbound,outbound',
            ],
            'posisi' => ['nullable', 'string', 'max:150'],
            'departemen' => ['nullable', 'string', 'max:150'],
            'nomor_karyawan' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama warehouse / akun pengguna wajib diisi.',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar oleh pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'role.required' => 'Role hak akses wajib dipilih.',
            'role.in' => 'Pilihan role tidak valid.',
            'logistics_scope.required' => 'Area logistik (Inbound / Outbound) wajib dipilih untuk role Operator, Admin, dan Manager.',
            'logistics_scope.in' => 'Pilihan area logistik harus Inbound atau Outbound.',
        ]);

        if (! in_array($validated['role'], User::SCOPED_ROLES, true)) {
            $validated['logistics_scope'] = null;
        }

        if (empty($validated['username'])) {
            $validated['username'] = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $validated['email'])[0]));
        }

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return redirect()->route('settings.users.index')
            ->with('success', "Pengguna {$user->name} ({$user->username} / {$user->email}) berhasil didaftarkan dengan role {$user->role_display_name}.");
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')->whereNull('deleted_at')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:superadmin,admin,supervisor,manager,bondedzone,security,operator'],
            'logistics_scope' => [
                Rule::requiredIf(fn () => in_array($request->input('role'), User::SCOPED_ROLES, true)),
                'nullable',
                'string',
                'in:inbound,outbound',
            ],
            'posisi' => ['nullable', 'string', 'max:150'],
            'departemen' => ['nullable', 'string', 'max:150'],
            'nomor_karyawan' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama warehouse / akun pengguna wajib diisi.',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh pengguna lain.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'role.required' => 'Role hak akses wajib dipilih.',
            'role.in' => 'Pilihan role tidak valid.',
            'logistics_scope.required' => 'Area logistik (Inbound / Outbound) wajib dipilih untuk role Operator, Admin, dan Manager.',
            'logistics_scope.in' => 'Pilihan area logistik harus Inbound atau Outbound.',
        ]);

        // Safety: Do not demote the last superadmin
        if ($user->role === 'superadmin' && $validated['role'] !== 'superadmin') {
            $otherSuperadminCount = User::where('role', 'superadmin')->where('id', '!=', $user->id)->count();
            if ($otherSuperadminCount === 0) {
                return redirect()->route('settings.users.index')
                    ->with('error', 'Tidak dapat mengubah role Superadmin terakhir di sistem.');
            }
        }

        $payload = [
            'name' => $validated['name'],
            'username' => !empty($validated['username']) ? $validated['username'] : $user->username,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'logistics_scope' => in_array($validated['role'], User::SCOPED_ROLES, true)
                ? ($validated['logistics_scope'] ?? null)
                : null,
            'posisi' => $validated['posisi'] ?? null,
            'departemen' => $validated['departemen'] ?? null,
            'nomor_karyawan' => $validated['nomor_karyawan'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('settings.users.index')
            ->with('success', "Data akun pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $currentAuthId = auth()->id();
        if ($currentAuthId && $currentAuthId === $user->id) {
            return redirect()->route('settings.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.');
        }

        if (User::count() <= 1) {
            return redirect()->route('settings.users.index')
                ->with('error', 'Tidak dapat menghapus satu-satunya akun pengguna yang tersisa di sistem.');
        }

        if ($user->role === 'superadmin') {
            $superadminCount = User::where('role', 'superadmin')->count();
            if ($superadminCount <= 1) {
                return redirect()->route('settings.users.index')
                    ->with('error', 'Tidak dapat menghapus akun Superadmin satu-satunya di sistem.');
            }
        }

        $nama = $user->name;
        $user->delete();

        return redirect()->route('settings.users.index')
            ->with('success', "Pengguna {$nama} berhasil diarsipkan (soft delete).");
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        return redirect()->route('settings.users.index')
            ->with('success', "Akun pengguna {$user->name} berhasil dipulihkan dari arsip.");
    }

    public static function excelColumns(): array
    {
        return [
            'name' => 'Nama Warehouse',
            'username' => 'Username',
            'email' => 'Email',
            'password' => 'Password',
            'role' => 'Role',
            'posisi' => 'Posisi',
            'departemen' => 'Departemen',
            'nomor_karyawan' => 'Nomor Karyawan',
        ];
    }

    public function downloadTemplate(Request $request, MasterExcelService $excel)
    {
        if ($request->input('format') === 'csv') {
            return $excel->downloadTemplateCsv('Template_Master_Pengguna', self::excelColumns());
        }

        return $excel->downloadTemplateXlsx('Template_Master_Pengguna', self::excelColumns());
    }

    public function exportExcel(MasterExcelService $excel)
    {
        $rows = User::orderBy('name')->get()->map(fn (User $u) => [
            'name' => $u->name,
            'username' => $u->username ?? '',
            'email' => $u->email,
            'password' => '',
            'role' => $u->role,
            'posisi' => $u->posisi ?? '',
            'departemen' => $u->departemen ?? '',
            'nomor_karyawan' => $u->nomor_karyawan ?? '',
        ]);

        return $excel->downloadDataXlsx('Master_Pengguna_'.now('Asia/Jakarta')->format('Ymd'), self::excelColumns(), $rows);
    }

    public function importExcel(Request $request, MasterExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        try {
            $parsed = $excel->parseUploadedFile($request->file('file'), self::excelColumns(), ['name', 'email']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $updateExisting = $request->boolean('update_existing', true);
        $allowedRoles = ['operator', 'admin', 'supervisor', 'manager', 'bondedzone', 'security', 'superadmin'];
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($parsed['rows'] as $row) {
            $nama = trim((string) ($row['name'] ?? ''));
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            if ($nama === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            $role = strtolower(trim((string) ($row['role'] ?? 'operator')));
            if (! in_array($role, $allowedRoles, true)) {
                $role = 'operator';
            }

            $username = trim((string) ($row['username'] ?? ''));
            if ($username === '') {
                $username = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $email)[0]));
            }

            $existing = User::withTrashed()->where('email', $email)->first();
            if ($existing) {
                if (! $updateExisting && ! $existing->trashed()) {
                    $skipped++;
                    continue;
                }
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $payload = [
                    'name' => $nama,
                    'username' => $username ?: $existing->username,
                    'role' => $role,
                    'posisi' => trim((string) ($row['posisi'] ?? '')) ?: $existing->posisi,
                    'departemen' => trim((string) ($row['departemen'] ?? '')) ?: $existing->departemen,
                    'nomor_karyawan' => trim((string) ($row['nomor_karyawan'] ?? '')) ?: $existing->nomor_karyawan,
                ];
                $rawPass = trim((string) ($row['password'] ?? ''));
                if ($rawPass !== '' && strlen($rawPass) >= 6) {
                    $payload['password'] = Hash::make($rawPass);
                }
                $existing->update($payload);
                $updated++;
            } else {
                $rawPass = trim((string) ($row['password'] ?? ''));
                if (strlen($rawPass) < 6) {
                    $skipped++;
                    continue;
                }

                User::create([
                    'name' => $nama,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make($rawPass),
                    'role' => $role,
                    'posisi' => trim((string) ($row['posisi'] ?? '')) ?: null,
                    'departemen' => trim((string) ($row['departemen'] ?? '')) ?: null,
                    'nomor_karyawan' => trim((string) ($row['nomor_karyawan'] ?? '')) ?: null,
                ]);
                $created++;
            }
        }

        $redirect = redirect()->route('settings.users.index')
            ->with('success', "Import Pengguna selesai: {$created} baru, {$updated} diperbarui/dipulihkan, {$skipped} dilewati.");
        if ($emptyNotice = $excel->buildEmptyColumnsPopupNotice($parsed['rows'])) {
            $redirect->with('import_empty_notice', $emptyNotice);
        }

        return $redirect;
    }
}
