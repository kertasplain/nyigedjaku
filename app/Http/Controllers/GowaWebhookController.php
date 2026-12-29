<?php

namespace App\Http\Controllers;

use App\Models\SubmissionLink;
use App\Services\SiteSettingService;
use App\Services\SubmissionLinkService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class GowaWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        SubmissionLinkService $linkService,
        WhatsAppService $whatsAppService,
    ): JsonResponse {
        $secret = trim((string) config('services.whatsapp.webhook_secret', ''));
        if ($secret !== '' && ! $this->hasValidSecret($request, $secret)) {
            return response()->json([
                'status' => 'unauthorized',
                'message' => 'Signature atau secret webhook tidak valid.',
            ], 401);
        }

        $data = $request->all();
        $payload = is_array($data['payload'] ?? null) ? $data['payload'] : $data;

        $event = strtolower(trim((string) ($data['event'] ?? '')));
        if ($event !== '' && ! in_array($event, ['message', 'message.received'], true)) {
            return response()->json(['status' => 'ignored', 'reason' => 'non_message_event']);
        }

        $isFromMe = $payload['is_from_me']
            ?? $payload['from_me']
            ?? $payload['fromMe']
            ?? $data['is_from_me']
            ?? $data['from_me']
            ?? $data['fromMe']
            ?? false;

        if (filter_var($isFromMe, FILTER_VALIDATE_BOOLEAN)) {
            return response()->json(['status' => 'ignored', 'reason' => 'from_me']);
        }

        $rawChatCandidates = [
            $payload['chat_id'] ?? null,
            $payload['from'] ?? null,
            $payload['sender'] ?? null,
            $data['chat_id'] ?? null,
            $data['from'] ?? null,
            $data['sender_id'] ?? null,
        ];

        foreach ($rawChatCandidates as $candidate) {
            $str = strtolower(trim((string) $candidate));
            if ($str !== '' && (str_contains($str, '@g.us') || str_contains($str, '@broadcast'))) {
                return response()->json(['status' => 'ignored', 'reason' => 'group_or_broadcast']);
            }
        }

        $rawSender = '';
        foreach ([
            $payload['from'] ?? null,
            $payload['sender'] ?? null,
            $payload['chat_id'] ?? null,
            $data['from'] ?? null,
            $data['sender_id'] ?? null,
            $data['chat_id'] ?? null,
        ] as $candidate) {
            $str = trim((string) $candidate);
            if ($str !== '') {
                $rawSender = $str;
                break;
            }
        }

        $phone = $whatsAppService->extractPersonalPhone($rawSender);
        if ($phone === '' || strlen($phone) < 10 || strlen($phone) > 15) {
            return response()->json(['status' => 'ignored', 'reason' => 'invalid_sender']);
        }

        $messageText = $this->extractMessageText($payload, $data);
        if (! $this->matchesKeyword($messageText)) {
            return response()->json(['status' => 'ignored', 'reason' => 'no_keyword_match']);
        }

        $cooldownKey = "gowa_webhook_cooldown:{$phone}";
        if (Cache::has($cooldownKey)) {
            return response()->json(['status' => 'ignored', 'reason' => 'cooldown']);
        }

        $cooldownSeconds = max(10, (int) config('services.whatsapp.webhook_cooldown_seconds', 120));
        Cache::put($cooldownKey, true, now()->addSeconds($cooldownSeconds));

        $senderName = trim((string) (
            $payload['from_name']
            ?? $payload['push_name']
            ?? $payload['pushname']
            ?? $data['from_name']
            ?? $data['pushname']
            ?? $data['sender_name']
            ?? ''
        ));

        $link = $linkService->generate([
            'type' => SubmissionLink::TYPE_ALL,
            'recipient_name' => $senderName !== '' ? $senderName : null,
            'recipient_phone' => $phone,
            'expires_in_hours' => 48,
            'notes' => 'Dibuat otomatis dari pesan WhatsApp (GOWA Webhook).',
        ], null);

        $result = $whatsAppService->sendSubmissionLinkViaGowa($link, $phone);

        return response()->json([
            'status' => $result['ok'] ? 'sent' : 'failed',
            'link_id' => $link->id,
            'log_id' => $result['log']?->id,
        ]);
    }

    private function hasValidSecret(Request $request, string $secret): bool
    {
        $signatureHeader = trim((string) $request->header('X-Hub-Signature-256', ''));
        if ($signatureHeader !== '') {
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            if (hash_equals($expected, $signatureHeader)) {
                return true;
            }
        }

        $secretHeader = trim((string) $request->header('X-Webhook-Secret', ''));
        if ($secretHeader !== '' && hash_equals($secret, $secretHeader)) {
            return true;
        }

        $querySecret = trim((string) $request->query('secret', ''));
        if ($querySecret !== '' && hash_equals($secret, $querySecret)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $data
     */
    private function extractMessageText(array $payload, array $data): string
    {
        $candidates = [
            $payload['body'] ?? null,
            is_array($payload['message'] ?? null) ? ($payload['message']['text'] ?? null) : null,
            is_array($payload['message'] ?? null) ? ($payload['message']['conversation'] ?? null) : null,
            $payload['text'] ?? null,
            is_array($data['message'] ?? null) ? ($data['message']['text'] ?? null) : null,
            is_array($data['message'] ?? null) ? ($data['message']['conversation'] ?? null) : null,
            is_string($data['message'] ?? null) ? $data['message'] : null,
            $data['body'] ?? null,
            $data['text'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return '';
    }

    private function matchesKeyword(string $text): bool
    {
        if ($text === '') {
            return false;
        }

        $lowerText = mb_strtolower($text);
        $rawKeywords = app(SiteSettingService::class)->getWebhookKeywords();

        foreach (explode(',', $rawKeywords) as $keyword) {
            $kw = mb_strtolower(trim($keyword));
            if ($kw !== '' && str_contains($lowerText, $kw)) {
                return true;
            }
        }

        return false;
    }
}
