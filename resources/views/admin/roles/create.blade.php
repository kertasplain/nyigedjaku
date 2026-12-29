@extends('layouts.internal')

@section('title', 'Tambah Role')
@section('header', 'Tambah Role Baru')

@section('content')
<div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-5">
        @csrf
        @include('admin.roles._form')
        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.roles.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">Simpan Role</button>
        </div>
    </form>
</div>
@endsection
