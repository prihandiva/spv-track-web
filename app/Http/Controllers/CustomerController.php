<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\MasterExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $showingTrashed = $request->boolean('trashed');
        $query = ($showingTrashed ? Customer::onlyTrashed() : Customer::query())
            ->orderBy('name')
            ->orderBy('customer_no');

        if ($search = trim((string) $request->input('search'))) {
            $term = '%'.strtolower($search).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(customer_no, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(name_2, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(street, \'\')) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(incoterms_part_2, \'\')) LIKE ?', [$term]);
            });
        }

        if (! $showingTrashed && ($status = $request->input('status'))) {
            if (in_array($status, ['aktif', 'nonaktif'], true)) {
                $query->where('status', $status);
            }
        }

        if ($salesOrg = $request->input('sales_organization')) {
            $query->where('sales_organization', $salesOrg);
        }

        $customers = $query->paginate(20)->withQueryString();

        $totalCustomers = Customer::count();
        $totalAktif = Customer::where('status', 'aktif')->count();
        $totalNonaktif = Customer::where('status', 'nonaktif')->count();
        $totalTerhapus = Customer::onlyTrashed()->count();
        $uniqueNamesCount = count(Customer::getDropdownOptions());
        $salesOrgs = Customer::whereNotNull('sales_organization')
            ->where('sales_organization', '!=', '')
            ->distinct()
            ->orderBy('sales_organization')
            ->pluck('sales_organization');

        return view('settings.customers.index', compact(
            'customers',
            'totalCustomers',
            'totalAktif',
            'totalNonaktif',
            'totalTerhapus',
            'uniqueNamesCount',
            'salesOrgs',
            'showingTrashed'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_no' => ['nullable', 'string', 'max:50'],
            'sales_organization' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'name_2' => ['nullable', 'string', 'max:255'],
            'street' => ['nullable', 'string', 'max:255'],
            'street_2' => ['nullable', 'string', 'max:255'],
            'street_3' => ['nullable', 'string', 'max:255'],
            'street_4' => ['nullable', 'string', 'max:255'],
            'street_5' => ['nullable', 'string', 'max:255'],
            'incoterms_part_2' => ['nullable', 'string', 'max:150'],
            'shipping_conditions' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [
            'name.required' => 'Nama Customer wajib diisi.',
        ]);

        $customer = Customer::create($validated);

        return redirect()->route('settings.customers.index')
            ->with('success', "Customer \"{$customer->name}\" berhasil ditambahkan ke master data.");
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'customer_no' => ['nullable', 'string', 'max:50'],
            'sales_organization' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'name_2' => ['nullable', 'string', 'max:255'],
            'street' => ['nullable', 'string', 'max:255'],
            'street_2' => ['nullable', 'string', 'max:255'],
            'street_3' => ['nullable', 'string', 'max:255'],
            'street_4' => ['nullable', 'string', 'max:255'],
            'street_5' => ['nullable', 'string', 'max:255'],
            'incoterms_part_2' => ['nullable', 'string', 'max:150'],
            'shipping_conditions' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [
            'name.required' => 'Nama Customer wajib diisi.',
        ]);

        $customer->update($validated);

        return redirect()->route('settings.customers.index')
            ->with('success', "Data Customer \"{$customer->name}\" berhasil diperbarui.");
    }

    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $newStatus = $customer->status === 'aktif' ? 'nonaktif' : 'aktif';
        $customer->update(['status' => $newStatus]);
        $label = $newStatus === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Customer \"{$customer->name}\" berhasil {$label}.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $name = $customer->name;
        $customer->delete();

        return redirect()->route('settings.customers.index')
            ->with('success', "Customer \"{$name}\" berhasil diarsipkan (soft delete). Teks tujuan pengiriman di shipment lama tetap terjaga.");
    }

    public function restore(int $id): RedirectResponse
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);
        $customer->restore();

        return redirect()->route('settings.customers.index')
            ->with('success', "Customer \"{$customer->name}\" berhasil dipulihkan dari arsip.");
    }

    public static function excelColumns(): array
    {
        return [
            'customer_no' => 'Customer No',
            'sales_organization' => 'Sales Organization',
            'description' => 'Description',
            'name' => 'Name',
            'name_2' => 'Name 2',
            'street' => 'Street',
            'street_2' => 'Street 2',
            'street_3' => 'Street 3',
            'street_4' => 'Street 4',
            'street_5' => 'Street 5',
            'incoterms_part_2' => 'Incoterms (Part 2)',
            'shipping_conditions' => 'Shipping Conditions',
            'status' => 'Status',
        ];
    }

    public function downloadTemplate(Request $request, MasterExcelService $excel)
    {
        if ($request->input('format') === 'csv') {
            return $excel->downloadTemplateCsv('Template_Master_Customer', self::excelColumns());
        }

        return $excel->downloadTemplateXlsx('Template_Master_Customer', self::excelColumns());
    }

    public function exportExcel(MasterExcelService $excel)
    {
        $rows = Customer::orderBy('name')->orderBy('customer_no')->get()->map(fn (Customer $c) => [
            'customer_no' => $c->customer_no ?? '',
            'sales_organization' => $c->sales_organization ?? '',
            'description' => $c->description ?? '',
            'name' => $c->name,
            'name_2' => $c->name_2 ?? '',
            'street' => $c->street ?? '',
            'street_2' => $c->street_2 ?? '',
            'street_3' => $c->street_3 ?? '',
            'street_4' => $c->street_4 ?? '',
            'street_5' => $c->street_5 ?? '',
            'incoterms_part_2' => $c->incoterms_part_2 ?? '',
            'shipping_conditions' => $c->shipping_conditions ?? '',
            'status' => $c->status ?: 'aktif',
        ]);

        return $excel->downloadDataXlsx('Master_Customer_'.now('Asia/Jakarta')->format('Ymd'), self::excelColumns(), $rows);
    }

    public function importExcel(Request $request, MasterExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:20480'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx atau .csv) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx atau .csv.',
        ]);

        try {
            $parsed = $excel->parseUploadedFile($request->file('file'), self::excelColumns(), ['name']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $updateExisting = $request->boolean('update_existing', true);
        $autoDeactivateObsolete = $request->boolean('auto_deactivate_obsolete', true);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($parsed['rows'] as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                $skipped++;
                continue;
            }

            $customerNo = trim((string) ($row['customer_no'] ?? '')) ?: null;
            $salesOrg = trim((string) ($row['sales_organization'] ?? '')) ?: null;
            $description = trim((string) ($row['description'] ?? '')) ?: null;
            $name2 = trim((string) ($row['name_2'] ?? '')) ?: null;
            $street = trim((string) ($row['street'] ?? '')) ?: null;

            $rawStatus = strtolower(trim((string) ($row['status'] ?? '')));
            if (in_array($rawStatus, ['aktif', 'nonaktif'], true)) {
                $status = $rawStatus;
            } elseif ($autoDeactivateObsolete && Customer::looksObsoleteOrDuplicate($name, $name2)) {
                $status = 'nonaktif';
            } else {
                $status = 'aktif';
            }

            $payload = [
                'customer_no' => $customerNo,
                'sales_organization' => $salesOrg,
                'description' => $description,
                'name' => $name,
                'name_2' => $name2,
                'street' => $street,
                'street_2' => trim((string) ($row['street_2'] ?? '')) ?: null,
                'street_3' => trim((string) ($row['street_3'] ?? '')) ?: null,
                'street_4' => trim((string) ($row['street_4'] ?? '')) ?: null,
                'street_5' => trim((string) ($row['street_5'] ?? '')) ?: null,
                'incoterms_part_2' => trim((string) ($row['incoterms_part_2'] ?? '')) ?: null,
                'shipping_conditions' => trim((string) ($row['shipping_conditions'] ?? '')) ?: null,
                'status' => $status,
            ];

            $existingQuery = Customer::withTrashed();
            if ($customerNo !== null) {
                $existingQuery->where('customer_no', $customerNo)
                    ->where('sales_organization', $salesOrg)
                    ->where('description', $description);
            } else {
                $existingQuery->whereNull('customer_no')
                    ->where('name', $name)
                    ->where('name_2', $name2);
            }
            $existing = $existingQuery->first();

            if ($existing) {
                if (! $updateExisting && ! $existing->trashed()) {
                    $skipped++;
                    continue;
                }
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update($payload);
                $updated++;
            } else {
                Customer::create($payload);
                $created++;
            }
        }

        $redirect = redirect()->route('settings.customers.index')
            ->with('success', "Import Customer selesai: {$created} baru, {$updated} diperbarui/dipulihkan, {$skipped} dilewati.");
        if ($emptyNotice = $excel->buildEmptyColumnsPopupNotice($parsed['rows'])) {
            $redirect->with('import_empty_notice', $emptyNotice);
        }

        return $redirect;
    }
}
