<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use App\Models\Approval;
use Illuminate\Support\Facades\Log;

class SendWhatsAppNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $approval;

    /**
     * Create a new job instance.
     */
    public function __construct(Approval $approval)
    {
        $this->approval = $approval;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $token = config('services.fonnte.token');
        if (!$token) {
            Log::warning('Fonnte token not set. Skipping WhatsApp notification.');
            return;
        }

        // Notify the creator that the approval is fully decided
        $creator = $this->approval->user;
        $status = strtoupper($this->approval->status);
        $message = "Your approval request '{$this->approval->title}' has been fully decided. Status: {$status}.";

        // In a real app we would have the creator's phone number. Assuming User model has 'phone' field or similar.
        // Since User model out of box doesn't have phone, let's just log it if we can't send it,
        // or attempt to send it if we add a phone field. We'll use a placeholder target or get it from somewhere.
        // For demonstration, we'll try to send if we have a phone, otherwise log.
        $phone = $creator->phone ?? null;

        if ($phone) {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->post('https://api.fonnte.com/send', [
                'target' => $phone,
                'message' => $message,
                'countryCode' => '62', // Default to Indonesia as per standard Fonnte usage, adjust if needed
            ]);

            if ($response->failed()) {
                Log::error('Fonnte WhatsApp notification failed: ' . $response->body());
            }
        } else {
            Log::info("Would send WhatsApp to creator of Approval {$this->approval->id}, but no phone number on User.");
        }
    }
}
