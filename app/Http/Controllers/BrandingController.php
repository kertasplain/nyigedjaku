<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\SiteSettingService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandingController extends Controller
{
    public function logo(SiteSettingService $settings): StreamedResponse
    {
        $logoPath = $settings->get('logo_path');

        abort_unless(
            is_string($logoPath) && $logoPath !== '' && Storage::disk('local')->exists($logoPath),
            404
        );

        return Storage::disk('local')->response(
            $logoPath,
            null,
            [
                'Cache-Control' => 'public, max-age=86400',
            ]
        );
    }

    public function favicon(SiteSettingService $settings): StreamedResponse|Response
    {
        $logoPath = $settings->get('logo_path');

        if (is_string($logoPath) && $logoPath !== '' && Storage::disk('local')->exists($logoPath)) {
            return Storage::disk('local')->response(
                $logoPath,
                null,
                [
                    'Cache-Control' => 'public, max-age=3600',
                ]
            );
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#1f504d"/><path fill="none" stroke="#ffffff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="M32 20a14 14 0 0 0-10-4c-2 0-4 .4-6 1v28a14 14 0 0 1 16 2m0-26a14 14 0 0 1 10-4c2 0 4 .4 6 1v28a14 14 0 0 0-16 2m0-26v26"/></svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function roomImage(Room $room): StreamedResponse
    {
        abort_unless(
            is_string($room->image_path) && $room->image_path !== '' && Storage::disk('local')->exists($room->image_path),
            404
        );

        return Storage::disk('local')->response(
            $room->image_path,
            null,
            [
                'Cache-Control' => 'public, max-age=86400',
            ]
        );
    }
}
