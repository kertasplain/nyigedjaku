@extends('layouts.internal')

@section('title', 'Log Notifikasi WA')
@section('header', 'Log Notifikasi WhatsApp')

@section('content')
<div class="mb-4 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route('admin.notifications.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            <option value="">Semua Status</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="sent" @selected(request('status') === 'sent')>Terkirim</option>
            <option value="failed" @selected(request('status') === 'failed')>Gagal</option>
        </select>
        <select name="event" class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
            <option value="">Semua Event</option>
            @foreach (\App\Models\NotificationLog::EVENTS as $event)
                <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-800 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-900">Filter</button>
    </form>
    <p class="text-xs text-slate-500">Status Gateway: <strong>{{ config('services.whatsapp.enabled') ? 'Aktif' : 'Nonaktif' }}</strong></p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Tujuan</th>
                    <th class="px-4 py-3">Event</th>
                    <th class="px-4 py-3">Pesan &amp; Respon</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-800">{{ $log->recipient_phone }}</td>
                        <td class="px-4 py-3 text-xs font-semibold text-slate-700">{{ $log->event }}</td>
                        <td class="px-4 py-3 max-w-md">
                            <p class="text-xs text-slate-700 whitespace-pre-line line-clamp-2">{{ $log->message }}</p>
                            @if ($log->response_body)
                                <p class="mt-1 text-[11px] text-rose-600 truncate">{{ $log->response_body }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $badge = match($log->status) {
                                    'sent' => 'bg-emerald-50 text-emerald-700',
                                    'failed' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-amber-50 text-amber-700',
                                };
                            @endphp
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge }}">{{ strtoupper($log->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($log->status !== 'sent')
                                <form method="POST" action="{{ route('admin.notifications.retry', $log) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded bg-brand-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-brand-800">Kirim Ulang</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada log notifikasi WhatsApp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
</div>
@endsection
