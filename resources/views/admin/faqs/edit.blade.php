@extends('layouts.internal')

@section('title', 'Edit FAQ')
@section('header', 'Edit FAQ')

@section('content')
<div class="max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.faqs.update', $faq) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-700">Pertanyaan *</label>
            <input type="text" name="question" value="{{ old('question', $faq->question) }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Jawaban *</label>
            <textarea name="answer" rows="4" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">{{ old('answer', $faq->answer) }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700">Urutan Tampil</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $faq->sort_order) }}" min="0" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600">
        </div>
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="hidden" name="is_published" value="0">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $faq->is_published)) class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
            <span>Publikasikan di halaman depan</span>
        </label>
        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.faqs.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">Perbarui</button>
        </div>
    </form>
</div>
@endsection
