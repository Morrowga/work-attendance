<?php

namespace App\Services;

use App\Models\User;
use App\Models\System\Attendance;
use App\Models\System\BreakRecord;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DiscordNotificationService
{
    private $webhookUrl;

    public function __construct()
    {
        $this->webhookUrl = config('discord.webhook_url');
    }

    /**
     * Send clock in notification
     */
    public function sendClockInNotification(User $user, Attendance $attendance)
    {
        $message = $this->formatClockInMessage($user, $attendance);
        $this->sendToDiscord($message);
    }

    /**
     * Send start break notification
     */
    public function sendStartBreakNotification(User $user, BreakRecord $breakRecord)
    {
        $message = $this->formatStartBreakMessage($user, $breakRecord);
        $this->sendToDiscord($message);
    }

    /**
     * Send end break notification
     */
    public function sendEndBreakNotification(User $user, BreakRecord $breakRecord)
    {
        $message = $this->formatEndBreakMessage($user, $breakRecord);
        $this->sendToDiscord($message);
    }

    /**
     * Send clock out notification
     */
    public function sendClockOutNotification(User $user, Attendance $attendance)
    {
        $message = $this->formatClockOutMessage($user, $attendance);
        $this->sendToDiscord($message);
    }

    /**
     * Format clock in message
     */
    private function formatClockInMessage(User $user, Attendance $attendance): array
    {
        $description = $attendance->clock_in_description ?? '';
        $date = Carbon::parse($attendance->date)->format('Y年m月d日');

        $content = "🟢 **出勤** ( {$date} )\n {$user->name}  ( Clock In Time - {$attendance->clock_in_time}  )\n{$description}\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";

        return [
            'content' => $content
        ];
    }

    /**
     * Format start break message
     */
    private function formatStartBreakMessage(User $user, BreakRecord $breakRecord): array
    {
        $time = Carbon::parse($breakRecord->break_start)->format('H:i:s');

        $content = "🟡 **休憩**\n {$user->name}  ( Break Start Time - {$time}  )\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";

        return [
            'content' => $content
        ];
    }

    /**
     * Format end break message
     */
    private function formatEndBreakMessage(User $user, BreakRecord $breakRecord): array
    {
        $time = Carbon::parse($breakRecord->break_end)->format('H:i:s');

        $content = "🟢 **再開**\n {$user->name}  ( Break End Time - {$time}  )\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";

        return [
            'content' => $content
        ];
    }

    /**
     * Format clock out message
     */

    private function formatClockOutMessage(User $user, Attendance $attendance): array
    {
        $description = $attendance->clock_out_description ?? 'Finished Working';
        $date = Carbon::parse($attendance->date)->format('Y年m月d日');

        // Format total working hours (minutes to H:mm時間)
        $totalHours = $attendance->total_hours
            ? floor($attendance->total_hours / 60) . ':' . str_pad($attendance->total_hours % 60, 2, '0', STR_PAD_LEFT) . '時間'
            : '計算中';

        // Format total breaks count
        $totalBreaks = $attendance->total_breaks ? $attendance->total_breaks . '回' : '0回';

        $content = "🔴 **退勤** ( {$date} )\n {$user->name}  ( Clock Out Time - {$attendance->clock_out_time}  )\n総労働時間: {$totalHours}\n休憩回数: {$totalBreaks}\n{$description}\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━";

        return [
            'content' => $content
        ];
    }
    /**
     * Send message to Discord
     */
    private function sendToDiscord(array $message)
    {
        if (!$this->webhookUrl) {
            Log::warning('Discord webhook URL not configured');
            return;
        }

        try {
            $response = Http::timeout(10)->post($this->webhookUrl, $message);

            if (!$response->successful()) {
                Log::error('Failed to send Discord notification', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Discord notification error: ' . $e->getMessage());
        }
    }
}
