<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExceptionLog;

class ExceptionLogController extends Controller
{
    public function index()
    {
        $query = ExceptionLog::query()->latest();

        if (request('level') === 'error') {
            $query->where('level', 'error');
        }

        if (in_array(request('status'), ['open', 'resolved'], true)) {
            $query->where('status', request('status'));
        }

        return view('admin.logs.index', [
            'logs' => $query->paginate(20)->withQueryString(),
            'totalCount' => ExceptionLog::count(),
            'todayCount' => ExceptionLog::whereDate('created_at', today())->count(),
        ]);
    }

    public function show(ExceptionLog $log)
    {
        return view('admin.logs.show', compact('log'));
    }

    public function resolve(ExceptionLog $log)
    {
        $log->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by' => request()->user()->id,
        ]);

        return back()->with('toast', 'Hata kaydı çözüldü olarak işaretlendi.');
    }

    public function reopen(ExceptionLog $log)
    {
        $log->update(['status' => 'open', 'resolved_at' => null, 'resolved_by' => null]);

        return back()->with('toast', 'Hata kaydı yeniden açıldı.');
    }

    public function destroy(ExceptionLog $log)
    {
        $log->delete();

        return redirect()->route('admin.logs.index')->with('toast', 'Hata kaydı silindi.');
    }
}
