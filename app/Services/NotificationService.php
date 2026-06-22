<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    private string $sid;
    private string $token;
    private string $from;

    public function __construct()
    {
        $this->sid   = config('services.twilio.sid', 'ACXXXXX');
        $this->token = config('services.twilio.token', 'XXXXXXX');
        $this->from  = config('services.twilio.whatsapp_from', 'whatsapp:+14155238886');
    }

    /**
     * Send a WhatsApp message via Twilio.
     */
    public function sendWhatsApp(User $user, string $message): bool
    {
        if (! $user->phone) {
            return false;
        }

        try {
            // Simulated Twilio API call
            Log::info("Sending WhatsApp to {$user->phone}: {$message}");
            
            /*
            $response = Http::withBasicAuth($this->sid, $this->token)
                ->asForm()
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json", [
                    'From' => $this->from,
                    'To'   => "whatsapp:{$user->phone}",
                    'Body' => $message,
                ]);

            return $response->successful();
            */
            return true;
        } catch (\Exception $e) {
            Log::error("Twilio Error: " . $e->getMessage());
            return false;
        }
    }

    public function notifyBookIssued(User $user, string $bookTitle, string $dueDate): void
    {
        $message = "Hello {$user->name}, the book '{$bookTitle}' has been issued to you. Please return it by {$dueDate}. Thank you!";
        $this->sendWhatsApp($user, $message);
    }

    public function notifyBookReturned(User $user, string $bookTitle, ?float $fineAmount = null): void
    {
        $message = "Hello {$user->name}, you have successfully returned '{$bookTitle}'.";
        if ($fineAmount > 0) {
            $message .= " A fine of ₹{$fineAmount} has been recorded.";
        }
        $this->sendWhatsApp($user, $message);
    }
}
