<?php

namespace App\Services;

use App\Models\SubmissionLink;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SubmissionLinkService
{
    public function __construct(private readonly WhatsAppService $whatsAppService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function generate(array $data, ?User $actor = null): SubmissionLink
    {
        do {
            $token = Str::random(40);
        } while (SubmissionLink::query()->where('token', $token)->exists());

        $phone = $this->whatsAppService->extractPersonalPhone($data['recipient_phone'] ?? null);
        $expiresInHours = max(1, (int) ($data['expires_in_hours'] ?? 48));

        return SubmissionLink::query()->create([
            'token' => $token,
            'type' => (string) ($data['type'] ?? SubmissionLink::TYPE_ALL),
            'recipient_name' => filled($data['recipient_name'] ?? null) ? trim((string) $data['recipient_name']) : null,
            'recipient_phone' => $phone !== '' ? $phone : null,
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            'expires_at' => now()->addHours($expiresInHours),
            'created_by' => $actor?->id,
        ]);
    }

    public function markUsed(SubmissionLink $link, Model $submitted): SubmissionLink
    {
        $link->update([
            'used_at' => now(),
            'submitted_type' => $submitted::class,
            'submitted_id' => $submitted->getKey(),
        ]);

        return $link->fresh();
    }
}
