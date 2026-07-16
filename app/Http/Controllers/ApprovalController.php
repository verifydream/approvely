<?php
namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\Approver;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ApprovalController extends Controller {
    public function index(Request $request) {
        return Approval::where('user_id', $request->user()->id)->with('approvers')->orderBy('created_at', 'desc')->get();
    }

    public function store(Request $request) {
        $data = $request->validate(['title' => 'required', 'description' => 'nullable', 'approvers' => 'nullable|array']);
        $data['user_id'] = $request->user()->id;
        $approval = Approval::create($data);

        if ($request->approvers) {
            foreach ($request->approvers as $a) {
                $approval->approvers()->create($a);
            }
        }

        AuditLog::create(['approval_id' => $approval->id, 'action' => 'created', 'actor' => $request->user()->name]);
        return $approval->load('approvers');
    }

    public function show(Approval $approval) {
        return $approval->load(['approvers', 'auditLogs']);
    }

    // Public approval page (no auth)
    public function approvePage($approvalId, $approverId) {
        $approval = Approval::findOrFail($approvalId);
        $approver = Approver::where('id', $approverId)->where('approval_id', $approvalId)->firstOrFail();
        return view('approve', compact('approval', 'approver'));
    }

    public function decide(Request $request, $approverId) {
        $approver = Approver::findOrFail($approverId);
        $status = $request->validate(['status' => 'required|in:approved,rejected']);
        $approver->update(['status' => $status['status'], 'decided_at' => now()]);

        AuditLog::create([
            'approval_id' => $approver->approval_id,
            'action' => $status['status'],
            'actor' => $approver->name,
        ]);

        // Check if all decided
        $approvers = Approver::where('approval_id', $approver->approval_id)->get();
        if ($approvers->every(fn($a) => $a->status !== 'pending')) {
            $allApproved = $approvers->every(fn($a) => $a->status === 'approved');
            $finalStatus = $allApproved ? 'approved' : 'rejected';
            $approver->approval()->update(['status' => $finalStatus]);

            AuditLog::create([
                'approval_id' => $approver->approval_id,
                'action' => 'fully_' . $finalStatus,
                'actor' => 'system',
                'details' => 'All ' . $approvers->count() . ' approvers decided',
            ]);
        }

        return response()->json(['approver' => $approver, 'allDecided' => $approvers->every(fn($a) => $a->status !== 'pending')]);
    }
}
