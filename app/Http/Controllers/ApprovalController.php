<?php
namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\Approver;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use App\Http\Requests\StoreApprovalRequest;
use App\Http\Requests\DecideApprovalRequest;
use App\Jobs\SendWhatsAppNotification;

/**
 * Controller for handling Approvals
 */
class ApprovalController extends Controller {
    /**
     * Get a list of approvals for the authenticated user
     */
    public function index(Request $request) {
        return Approval::where('user_id', $request->user()->id)->with('approvers')->orderBy('created_at', 'desc')->get();
    }

    /**
     * Store a newly created approval in storage.
     */
    public function store(StoreApprovalRequest $request) {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $approval = Approval::create($data);

        if ($request->approvers) {
            foreach ($request->approvers as $a) {
                $approval->approvers()->create($a);
            }
        }

        AuditLog::create([
            'approval_id' => $approval->id,
            'action' => 'created',
            'actor' => $request->user()->name,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);
        return $approval->load('approvers');
    }

    /**
     * Display the specified approval.
     */
    public function show(Request $request, Approval $approval) {
        if ($approval->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized');
        }
        return $approval->load(['approvers', 'auditLogs']);
    }

    /**
     * Public approval page (no auth). Validates token and expiry.
     */
    public function approvePage($token) {
        $approver = Approver::where('token', $token)->firstOrFail();

        if ($approver->expires_at && $approver->expires_at->isPast()) {
            abort(403, 'This approval link has expired.');
        }

        $approval = $approver->approval;
        return view('approve', compact('approval', 'approver'));
    }

    /**
     * Decide on an approval (Approve/Reject). Validates token and expiry.
     */
    public function decide(DecideApprovalRequest $request, $token) {
        $approver = Approver::where('token', $token)->firstOrFail();

        if ($approver->expires_at && $approver->expires_at->isPast()) {
            return response()->json(['error' => 'This approval link has expired.'], 403);
        }

        $status = $request->validated()['status'];
        $approver->update(['status' => $status, 'decided_at' => now()]);

        AuditLog::create([
            'approval_id' => $approver->approval_id,
            'action' => $status,
            'actor' => $approver->name,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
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
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            // Dispatch notification job
            SendWhatsAppNotification::dispatch($approver->approval);
        }

        return response()->json(['approver' => $approver, 'allDecided' => $approvers->every(fn($a) => $a->status !== 'pending')]);
    }
}
