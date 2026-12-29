@extends('layouts.internal')

@section('title', 'Log Notifikasi WA')
@section('header', 'Log Notifikasi WhatsApp (GOWA)')

@section('content')
<div class="mb-5 grid gap-4 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Konfigurasi Gateway Aktif</h2>
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $gateway['enabled'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                {{ $gateway['enabled'] ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
        <dl class="mt-3 space-y-1.5 text-xs text-slate-600">
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Driver</dt>
                <dd class="font-semibold text-slate-900">{{ $gateway['driver'] }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Endpoint</dt>
                <dd class="font-mono text-slate-900 break-all text-right">{{ $gateway['endpoint'] ?: '-' }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Basic Auth</dt>
                <dd class="font-medium text-slate-800">{{ $gateway['has_basic_auth'] ? 'Terkonfigurasi' : 'Tidak diset' }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">X-Device-Id</dt>
                <dd class="font-mono text-slate-800">{{ $gateway['device_id'] ?: 'Default' }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Target Admin</dt>
                <dd class="font-mono text-slate-800">{{ $gateway['admin_phone'] ?: '-' }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Admin / Superadmin</dt>
                <dd class="font-semibold text-slate-800">{{ $gateway['admin_count'] }} nomor aktif</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Verifikator Peminjaman</dt>
                <dd class="font-semibold text-slate-800">{{ $gateway['booking_verifier_count'] }} nomor aktif</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Verifikator Kunjungan</dt>
                <dd class="font-semibold text-slate-800">{{ $gateway['visit_verifier_count'] }} nomor aktif</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Kabid Perpustakaan</dt>
                <dd class="font-semibold text-slate-800">{{ $gateway['kabid_count'] }} nomor aktif</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Petugas Lapangan</dt>
                <dd class="font-semibold text-slate-800">{{ $gateway['officer_count'] }} nomor/grup aktif</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Jeda Anti-Suspend</dt>
                <dd class="font-semibold text-emerald-700">{{ $gateway['min_delay'] }}–{{ $gateway['max_delay'] }} detik (maks. {{ $gateway['rate_limit'] }} pesan/menit)</dd>
            </div>
            <div class="flex justify-between gap-4 pt-1 border-t border-slate-100">
                <dt class="text-slate-500">Webhook GOWA</dt>
                <dd class="font-mono text-[11px] text-slate-900 break-all text-right">{{ $gateway['webhook_url'] }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Secret Webhook</dt>
                <dd class="font-medium text-slate-800">{{ $gateway['webhook_has_secret'] ? 'Aktif (WA_WEBHOOK_SECRET)' : 'Belum diset' }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Kata Kunci Auto-Link</dt>
                <dd class="font-mono text-[11px] text-slate-700 text-right">{{ $gateway['webhook_keywords'] }}</dd>
            </div>
        </dl>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900">Uji Koneksi / Kirim Pesan Tes GOWA</h2>
        <p class="mt-0.5 text-xs text-slate-500">Mendukung nomor pribadi (`628xxx` / `08xxx`) maupun ID grup WhatsApp (`120363...@g.us`).</p>
        <form method="POST" action="{{ route('admin.notifications.test') }}" class="mt-3 space-y-2.5">
            @csrf
            <div class="grid gap-2.5 sm:grid-cols-2">
                <input type="text" name="phone" value="{{ old('phone', $gateway['admin_phone']) }}" placeholder="62812xxxx atau ...@g.us" required
                    class="w-full rounded-lg border-slate-300 text-xs focus:border-brand-600 focus:ring-brand-600">
                <input type="text" name="message" value="{{ old('message') }}" placeholder="Pesan tes (opsional)"
                    class="w-full rounded-lg border-slate-300 text-xs focus:border-brand-600 focus:ring-brand-600">
            </div>
            <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-800 transition">
                Kirim Pesan Tes
            </button>
        </form>

        <div class="mt-5 border-t border-slate-100 pt-4">
            <h3 class="text-sm font-bold text-slate-900">Edit Kata Kunci Webhook GOWA</h3>
            <p class="mt-0.5 text-xs text-slate-500">Pisahkan dengan tanda koma (tidak peka huruf besar/kecil). Pesan WhatsApp masuk yang mengandung salah satu kata kunci akan otomatis dibalas dengan link formulir terpadu.</p>
            <form method="POST" action="{{ route('admin.notifications.webhook-keywords.update') }}" class="mt-3 space-y-2.5">
                @csrf
                @method('PUT')
                <textarea name="webhook_keywords" rows="2" required maxlength="1000" placeholder="ajukan, pengajuan, pinjam, kunjungan, formulir"
                    class="w-full rounded-lg border-slate-300 font-mono text-xs focus:border-brand-600 focus:ring-brand-600">{{ old('webhook_keywords', $gateway['webhook_keywords']) }}</textarea>
                @error('webhook_keywords')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                    Simpan Kata Kunci
                </button>
            </form>
        </div>
    </div>
</div>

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
                <option value="{{ $event }}" @selected(request('event') === $event)>{{ \App\Models\NotificationLog::eventLabel($event) }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-800 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-900">Filter</button>
    </form>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Waktu / Jadwal Kirim</th>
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
                        <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                            <p>{{ $log->created_at->format('d/m/Y H:i') }}</p>
                            @if ($log->scheduled_at)
                                <p class="text-[11px] text-brand-700">Kirim: {{ $log->scheduled_at->format('H:i:s') }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-800">{{ $log->recipient_phone }}</td>
                        <td class="px-4 py-3 text-xs font-semibold text-slate-700">{{ \App\Models\NotificationLog::eventLabel($log->event) }}</td>
                        <td class="px-4 py-3 max-w-md">
                            <p class="text-xs text-slate-700 whitespace-pre-line line-clamp-2">{{ $log->message }}</p>
                            @if ($log->response_body)
                                <p class="mt-1 text-[11px] {{ $log->status === 'sent' ? 'text-emerald-600' : 'text-rose-600' }} truncate">{{ $log->response_body }}</p>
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
