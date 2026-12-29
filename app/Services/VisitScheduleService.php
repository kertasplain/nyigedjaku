<?php

namespace App\Services;

use App\Models\User;
use App\Models\VisitSchedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class VisitScheduleService
{
    public function __construct(
        private readonly CodeGeneratorService $codeGenerator,
        private readonly ScheduleConflictService $conflictService,
        private readonly WhatsAppService $whatsAppService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null, ?UploadedFile $letter = null): VisitSchedule
    {
        $letterPath = $letter?->store('letters/visits', 'local');

        $visit = DB::transaction(function () use ($data, $actor, $letterPath): VisitSchedule {
            $visitDate = $this->conflictService->normalizeDate((string) $data['visit_date']);
            $startTime = $this->conflictService->normalizeTime((string) $data['start_time']);
            $endTime = $this->conflictService->normalizeTime((string) $data['end_time']);

            $this->conflictService->assertVisitDateAvailable($visitDate, $startTime, $endTime);

            $status = ($actor && $actor->hasRole('superadmin') && isset($data['status']))
                ? (string) $data['status']
                : VisitSchedule::STATUS_PENDING;

            return VisitSchedule::query()->create([
                'visit_code' => $this->codeGenerator->generateVisitCode($visitDate),
                'institution_name' => (string) $data['institution_name'],
                'pic_name' => (string) $data['pic_name'],
                'phone' => $this->whatsAppService->normalizePhone((string) $data['phone']) ?: (string) $data['phone'],
                'visit_date' => $visitDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'estimated_visitors' => (int) $data['estimated_visitors'],
                'purpose' => (string) $data['purpose'],
                'letter_path' => $letterPath,
                'status' => $status,
                'approved_by' => ($status === VisitSchedule::STATUS_APPROVED && $actor) ? $actor->id : null,
            ]);
        });

        if ($visit->status === VisitSchedule::STATUS_APPROVED) {
            $this->whatsAppService->dispatchStatusNotifications($visit, VisitSchedule::STATUS_APPROVED);
        } else {
            $this->whatsAppService->dispatchSubmissionNotifications($visit);
        }

        return $visit;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(VisitSchedule $visit, array $data, User $actor, ?UploadedFile $letter = null): VisitSchedule
    {
        $oldLetterPath = $visit->letter_path;
        $newLetterPath = $letter?->store('letters/visits', 'local');

        $updated = DB::transaction(function () use ($visit, $data, $newLetterPath): VisitSchedule {
            $visitDate = $this->conflictService->normalizeDate((string) $data['visit_date']);
            $startTime = $this->conflictService->normalizeTime((string) $data['start_time']);
            $endTime = $this->conflictService->normalizeTime((string) $data['end_time']);

            $this->conflictService->assertVisitDateAvailable($visitDate, $startTime, $endTime);

            $payload = [
                'institution_name' => (string) $data['institution_name'],
                'pic_name' => (string) $data['pic_name'],
                'phone' => $this->whatsAppService->normalizePhone((string) $data['phone']) ?: (string) $data['phone'],
                'visit_date' => $visitDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'estimated_visitors' => (int) $data['estimated_visitors'],
                'purpose' => (string) $data['purpose'],
            ];

            if ($newLetterPath !== null) {
                $payload['letter_path'] = $newLetterPath;
            }

            $visit->update($payload);

            return $visit->fresh();
        });

        if ($newLetterPath !== null && $oldLetterPath && Storage::disk('local')->exists($oldLetterPath)) {
            Storage::disk('local')->delete($oldLetterPath);
        }

        return $updated;
    }

    public function delete(VisitSchedule $visit): void
    {
        $letterPath = $visit->letter_path;
        $visit->delete();

        if ($letterPath && Storage::disk('local')->exists($letterPath)) {
            Storage::disk('local')->delete($letterPath);
        }
    }

    public function updateStatus(VisitSchedule $visit, string $status, User $actor, ?string $rejectionReason = null): VisitSchedule
    {
        $updated = DB::transaction(function () use ($visit, $status, $actor, $rejectionReason): VisitSchedule {
            if ($status === VisitSchedule::STATUS_APPROVED) {
                $this->conflictService->assertVisitDateAvailable(
                    $visit->visit_date->toDateString(),
                    (string) $visit->start_time,
                    (string) $visit->end_time
                );
            }

            $payload = ['status' => $status];

            if ($status === VisitSchedule::STATUS_REJECTED) {
                $reason = trim((string) ($rejectionReason ?? ''));
                $payload['rejection_reason'] = $reason !== '' ? $reason : null;
            } elseif ($status === VisitSchedule::STATUS_APPROVED) {
                $payload['approved_by'] = $actor->id;
                $payload['rejection_reason'] = null;
            }

            $visit->update($payload);

            return $visit->fresh();
        });

        if (in_array($status, [VisitSchedule::STATUS_APPROVED, VisitSchedule::STATUS_REJECTED, VisitSchedule::STATUS_CANCELLED], true)) {
            $this->whatsAppService->dispatchStatusNotifications($updated, $status);
        }

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function recordAttendance(VisitSchedule $visit, array $data, User $actor): VisitSchedule
    {
        if ($visit->status !== VisitSchedule::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Pencatatan kehadiran hanya dapat dilakukan untuk kunjungan yang sudah disetujui.',
            ]);
        }

        $action = $data['action'] ?? null;
        $payload = [
            'recorded_by' => $actor->id,
        ];

        if (array_key_exists('actual_visitors', $data) && $data['actual_visitors'] !== null && $data['actual_visitors'] !== '') {
            $payload['actual_visitors'] = (int) $data['actual_visitors'];
        }

        if (array_key_exists('security_notes', $data)) {
            $payload['security_notes'] = $data['security_notes'];
        }

        if ($action === 'check_in' && $visit->checked_in_at === null) {
            $payload['checked_in_at'] = now();
        }

        if ($action === 'check_out') {
            if ($visit->checked_in_at === null) {
                $payload['checked_in_at'] = now();
            }
            $payload['checked_out_at'] = now();
        }

        $visit->update($payload);

        return $visit->fresh('recorder');
    }
}
