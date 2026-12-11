<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index()
    {
        $users = \App\Models\User::select('id', 'name')->get();
        return view('admin.audit.index', compact('users'));
    }

    public function data(Request $request)
    {
        $query = Activity::with('causer')->latest();

        if ($request->filled('user_id')) {
            $query->where('causer_id', $request->user_id);
        }

        if ($request->filled('model')) {
            $query->where('log_name', $request->model);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        return datatables()->of($query)
            ->addIndexColumn()
            ->addColumn('user', fn($r) => $r->causer?->name ?? '-')
            ->addColumn('time', fn($r) => $r->created_at->diffForHumans())
            ->editColumn('properties', fn($r) => json_encode($r->properties))
            ->make(true);
    }
}
