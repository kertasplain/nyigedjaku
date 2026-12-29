<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlackoutDateRequest;
use App\Http\Requests\Admin\UpdateBlackoutDateRequest;
use App\Models\BlackoutDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BlackoutDateController extends Controller
{
    public function index(): View
    {
        $blackoutDates = BlackoutDate::query()
            ->orderByDesc('date')
            ->paginate(15);

        return view('admin.blackout-dates.index', compact('blackoutDates'));
    }

    public function create(): View
    {
        return view('admin.blackout-dates.create', [
            'blackoutDate' => new BlackoutDate(['scope' => BlackoutDate::SCOPE_ALL]),
        ]);
    }

    public function store(StoreBlackoutDateRequest $request): RedirectResponse
    {
        BlackoutDate::query()->create($request->validated());

        return redirect()
            ->route('admin.blackout-dates.index')
            ->with('success', 'Tanggal tutup/libur berhasil ditambahkan.');
    }

    public function edit(BlackoutDate $blackoutDate): View
    {
        return view('admin.blackout-dates.edit', compact('blackoutDate'));
    }

    public function update(UpdateBlackoutDateRequest $request, BlackoutDate $blackoutDate): RedirectResponse
    {
        $blackoutDate->update($request->validated());

        return redirect()
            ->route('admin.blackout-dates.index')
            ->with('success', 'Tanggal tutup/libur berhasil diperbarui.');
    }

    public function destroy(BlackoutDate $blackoutDate): RedirectResponse
    {
        $blackoutDate->delete();

        return redirect()
            ->route('admin.blackout-dates.index')
            ->with('success', 'Tanggal tutup/libur berhasil dihapus.');
    }
}
