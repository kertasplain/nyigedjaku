@extends('layouts.internal')

@section('title', 'Kelola FAQ')
@section('header', 'FAQ Peminjaman Gedung')

@section('content')
<div class="mb-4 flex items-center justify-between">
    <p class="text-sm text-slate-600">Kelola tanya jawab yang ditampilkan pada halaman publik.</p>
    <a href="{{ route('admin.faqs.create') }}" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">+ Tambah FAQ</a>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3">Pertanyaan</th>
                <th class="px-4 py-3">Urutan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($faqs as $faq)
                <tr>
                    <td class="px-4 py-3">
                        <p class="font-semibold text-slate-900">{{ $faq->question }}</p>
                        <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">{{ $faq->answer }}</p>
                    </td>
                    <td class="px-4 py-3 text-slate-600">{{ $faq->sort_order }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $faq->is_published ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $faq->is_published ? 'Publik' : 'Draf' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="text-xs font-semibold text-brand-700 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" class="inline" onsubmit="return confirm('Hapus FAQ ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada FAQ.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="border-t border-slate-100 px-4 py-3">{{ $faqs->links() }}</div>
</div>
@endsection
