<?php

namespace App\Services;

use App\Models\Room;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RoomService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $image = null): Room
    {
        $payload = $this->extractPayload($data);

        if ($image !== null) {
            $payload['image_path'] = Storage::disk('local')->putFile('rooms', $image);
        }

        return Room::query()->create($payload);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Room $room, array $data, ?UploadedFile $image = null, bool $removeImage = false): Room
    {
        $payload = $this->extractPayload($data);
        $oldImagePath = $room->image_path;

        if ($image !== null) {
            $newImagePath = Storage::disk('local')->putFile('rooms', $image);
            $payload['image_path'] = $newImagePath;

            if ($oldImagePath && $oldImagePath !== $newImagePath && Storage::disk('local')->exists($oldImagePath)) {
                Storage::disk('local')->delete($oldImagePath);
            }
        } elseif ($removeImage) {
            $payload['image_path'] = null;

            if ($oldImagePath && Storage::disk('local')->exists($oldImagePath)) {
                Storage::disk('local')->delete($oldImagePath);
            }
        }

        $room->update($payload);

        return $room->fresh();
    }

    public function delete(Room $room): void
    {
        $imagePath = $room->image_path;
        $room->delete();

        if ($imagePath && Storage::disk('local')->exists($imagePath)) {
            Storage::disk('local')->delete($imagePath);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function extractPayload(array $data): array
    {
        return [
            'name' => $data['name'],
            'code' => $data['code'],
            'capacity' => $data['capacity'],
            'location' => $data['location'],
            'facilities' => $data['facilities'] ?? [],
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
