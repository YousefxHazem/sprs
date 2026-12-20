<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $action = $request->query('action');
        $logs = AuditLog::with('user')->when($action, fn ($q) => $q->where('action', 'like', $action.'%'))
            ->latest('id')->paginate(40)->withQueryString();
        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action')
            ->map(fn ($a) => explode('.', $a)[0])->unique()->values();

        return view('admin.audit', compact('logs', 'action', 'actions'));
    }
}
