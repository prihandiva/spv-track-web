<?php

namespace App\Http\Controllers;

use App\Models\OperationalAuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $module = (string) $request->query('module', '');
        $search = trim((string) $request->query('search', ''));
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $query = OperationalAuditLog::query()->latest('created_at')->latest('id');

        if ($module !== '') {
            $query->where('module', $module);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('subject_label', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->paginate(30)->withQueryString();

        $modules = [
            'gate_entry' => 'Gate Entry',
            'weighbridge' => 'Weighbridge (WB)',
            'inbound' => 'Inbound & BondedZone',
            'gate_pass' => 'Gate Pass',
            'settings' => 'Parameter Sistem',
        ];

        return view('audit-logs.index', compact('logs', 'modules', 'module', 'search', 'dateFrom', 'dateTo'));
    }
}
