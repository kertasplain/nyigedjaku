@extends('layouts.internal')

@section('title', 'Edit Peminjaman')
@section('header', 'Edit Peminjaman Gedung')

@section('content')
<div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')
        @include('admin.bookings._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.bookings.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">Perbarui</button>
        </div>
    </form>
</div>
@endsection
