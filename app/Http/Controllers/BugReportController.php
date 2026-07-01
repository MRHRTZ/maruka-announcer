<?php

namespace App\Http\Controllers;

use App\Models\BugReport;
use App\Services\BugReportService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BugReportController extends Controller
{
    protected BugReportService $bugReportService;
    protected AuditLogService $auditLogService;

    public function __construct(BugReportService $bugReportService, AuditLogService $auditLogService)
    {
        $this->bugReportService = $bugReportService;
        $this->auditLogService = $auditLogService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();
        if ($user->isOwner()) {
            // Owner can see all bug reports
            $bugReports = BugReport::with(['station', 'user'])->latest()->paginate(15);
        } else {
            // Non-owner roles only see the reports they submitted
            $bugReports = BugReport::where('user_id', $user->id)->with(['station', 'user'])->latest()->paginate(15);
        }

        return view('bugs.index', compact('bugReports'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|string|in:LOW,MEDIUM,HIGH,CRITICAL',
            'screenshot' => 'nullable|image|max:2048', // max 2MB
        ]);

        $report = $this->bugReportService->createReport(
            Auth::user(),
            $request->only(['title', 'description', 'priority']),
            $request->file('screenshot')
        );

        $this->auditLogService->log('Bug Report Submit', "Mengirimkan laporan bug '{$report->title}'.", $report->station_id);

        return back()->with('success', 'Laporan bug berhasil dikirim. Terima kasih atas kontribusi Anda.');
    }

    /**
     * Update bug report status (Owner only).
     */
    public function updateStatus(Request $request, BugReport $bugReport)
    {
        if (!Auth::user()->isOwner()) {
            abort(403);
        }

        $request->validate([
            'status' => 'required|string|in:OPEN,IN_PROGRESS,RESOLVED,CLOSED',
        ]);

        $bugReport->update(['status' => $request->status]);
        $this->auditLogService->log('Bug Report Status Update', "Mengubah status laporan bug #{$bugReport->id} menjadi {$request->status}.", $bugReport->station_id);

        return back()->with('success', "Status bug #{$bugReport->id} berhasil diperbarui.");
    }
}
