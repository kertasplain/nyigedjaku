<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubmissionLinkRequest;
use App\Models\SubmissionLink;
use App\Services\SubmissionLinkService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubmissionLinkController extends Controller
{
    public function __construct(
        private readonly SubmissionLinkService $submissionLinkService,
        private readonly WhatsAppService $whatsAppService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->canGenerateSubmissionLinks(), 403);

        $allowedTypes = $user->allowedSubmissionLinkTypes();

        $links = SubmissionLink::query()
            ->with('creator:id,name')
            ->when(! $user->hasRole('superadmin'), fn ($q) => $q->whereIn('type', $allowedTypes))
            ->latest()
            ->paginate(15);

        $generatedLink = null;
        if (session()->has('generated_link_id')) {
            $generatedLink = SubmissionLink::query()
                ->whereIn('type', $allowedTypes)
                ->find(session('generated_link_id'));
        }

        $defaultType = in_array((string) $request->query('type'), $allowedTypes, true)
            ? (string) $request->query('type')
            : $allowedTypes[0];

        return view('admin.submission-links.index', [
            'links' => $links,
            'allowedTypes' => $allowedTypes,
            'defaultType' => $defaultType,
            'generatedLink' => $generatedLink,
            'whatsAppService' => $this->whatsAppService,
        ]);
    }

    public function store(StoreSubmissionLinkRequest $request): RedirectResponse
    {
        $link = $this->submissionLinkService->generate($request->validated(), $request->user());

        $redirect = redirect()
            ->route('admin.submission-links.index', ['type' => $link->type])
            ->with('generated_link_id', $link->id);

        if ($link->recipient_phone && $request->boolean('send_via_gowa', true)) {
            $result = $this->whatsAppService->sendSubmissionLinkViaGowa($link);

            if ($result['ok']) {
                return $redirect->with(
                    'success',
                    "Link formulir {$link->typeLabel()} berhasil dibuat dan otomatis dikirim ke WhatsApp {$link->recipient_phone} melalui GOWA."
                );
            }

            return $redirect->with(
                'error',
                "Link formulir berhasil dibuat, namun pengiriman otomatis via GOWA gagal ({$result['response']}). Anda tetap dapat menyalin link atau mengirim via wa.me."
            );
        }

        return $redirect->with('success', "Link formulir {$link->typeLabel()} berhasil dibuat dan siap dikirim ke pengaju.");
    }

    public function sendViaGowa(Request $request, SubmissionLink $submissionLink): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canGenerateSubmissionLinks(), 403);

        if (! $user->hasRole('superadmin') && ! in_array($submissionLink->type, $user->allowedSubmissionLinkTypes(), true)) {
            abort(403);
        }

        if (! $submissionLink->isUsable()) {
            return back()->with('error', 'Link formulir sudah digunakan atau kedaluwarsa.');
        }

        if (! $submissionLink->recipient_phone) {
            return back()->with('error', 'Nomor WhatsApp pengaju belum diisi pada link ini.');
        }

        $result = $this->whatsAppService->sendSubmissionLinkViaGowa($submissionLink);

        if ($result['ok']) {
            return back()->with('success', "Link formulir berhasil dikirim ke WhatsApp {$submissionLink->recipient_phone} melalui GOWA.");
        }

        return back()->with('error', "Gagal mengirim link via GOWA ({$result['response']}).");
    }

    public function destroy(Request $request, SubmissionLink $submissionLink): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canGenerateSubmissionLinks(), 403);

        if (! $user->hasRole('superadmin') && ! in_array($submissionLink->type, $user->allowedSubmissionLinkTypes(), true)) {
            abort(403);
        }

        if ($submissionLink->isUsed()) {
            return back()->with('error', 'Link yang sudah digunakan tidak dapat dihapus.');
        }

        $submissionLink->delete();

        return back()->with('success', 'Link formulir berhasil dihapus.');
    }
}
