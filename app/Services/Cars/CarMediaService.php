<?php

namespace App\Services\Cars;

use App\Models\Car;
use App\Models\CarMedia;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CarMediaService
{
    public function __construct(private readonly CarImageProcessor $images) {}

    public function uploadFromRequest(Request $request, Car $car): int
    {
        $uploaded = 0;
        $uploaded += $this->uploadGallery($request, $car);
        $uploaded += $this->uploadMany($request, $car, 'tech_passports', 'tech_passport');
        // Legacy single field from older forms
        if ($request->hasFile('tech_passport') && ! $request->hasFile('tech_passports')) {
            $uploaded += $this->uploadSingle($request, $car, 'tech_passport', 'tech_passport');
        }
        $uploaded += $this->uploadDocuments($request, $car);

        return $uploaded;
    }

    public function uploadMany(Request $request, Car $car, string $input, string $kind): int
    {
        if (! $request->hasFile($input)) {
            return 0;
        }

        $sort = (int) $car->media()->max('sort');
        $uploaded = 0;

        foreach ($request->file($input) as $file) {
            $this->storeFile($car, $file, $kind, $file->getClientOriginalName(), ++$sort);
            $uploaded++;
        }

        return $uploaded;
    }

    public function uploadGallery(Request $request, Car $car): int
    {
        if (! $request->hasFile('photos')) {
            return 0;
        }

        $max = (int) config('cars.photos.max_photos_per_car', 15);
        $current = $car->media()->where('kind', 'gallery')->count();
        $sort = (int) $car->media()->max('sort');
        $uploaded = 0;

        foreach ($request->file('photos') as $file) {
            if ($current + $uploaded >= $max) {
                break;
            }

            $this->storeFile($car, $file, 'gallery', $car->title(), ++$sort);
            $uploaded++;
        }

        return $uploaded;
    }

    public function uploadSingle(Request $request, Car $car, string $input, string $kind): int
    {
        if (! $request->hasFile($input)) {
            return 0;
        }

        $existing = $car->media()->where('kind', $kind)->get();
        foreach ($existing as $media) {
            $this->deleteFile($media);
            $media->delete();
        }

        $sort = ((int) $car->media()->max('sort')) + 1;
        $this->storeFile($car, $request->file($input), $kind, $kind, $sort);

        return 1;
    }

    public function uploadDocuments(Request $request, Car $car): int
    {
        if (! $request->hasFile('documents')) {
            return 0;
        }

        $sort = (int) $car->media()->max('sort');
        $uploaded = 0;

        foreach ($request->file('documents') as $file) {
            $this->storeFile($car, $file, 'document', $file->getClientOriginalName(), ++$sort);
            $uploaded++;
        }

        return $uploaded;
    }

    public function deleteByIds(Car $car, array $ids): void
    {
        foreach ($ids as $mediaId) {
            $media = CarMedia::query()->where('car_id', $car->id)->where('id', $mediaId)->first();
            if ($media) {
                $this->deleteFile($media);
                $media->delete();
            }
        }
    }

    public function deleteAll(Car $car): void
    {
        foreach ($car->media as $media) {
            $this->deleteFile($media);
            $media->delete();
        }
    }

    public function reorder(Car $car, array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            CarMedia::query()
                ->where('car_id', $car->id)
                ->where('id', $id)
                ->update(['sort' => $index + 1]);
        }
    }

    private function storeFile(Car $car, UploadedFile $file, string $kind, string $alt, int $sort): CarMedia
    {
        $mime = (string) $file->getMimeType();
        $isImage = str_starts_with($mime, 'image/');

        if ($isImage) {
            $path = $this->images->store($file, $car->id);
            $type = 'image';
        } else {
            $ext = $file->getClientOriginalExtension() ?: 'bin';
            $path = 'cars/'.$car->id.'/docs/'.uniqid('doc_', true).'.'.$ext;
            Storage::disk(config('cars.photos.disk', 'public'))->put($path, file_get_contents($file->getRealPath()));
            $type = 'document';
        }

        return CarMedia::query()->create([
            'car_id' => $car->id,
            'type' => $type,
            'kind' => $kind,
            'path' => $path,
            'disk' => config('cars.photos.disk', 'public'),
            'sort' => $sort,
            'alt' => $alt,
        ]);
    }

    private function deleteFile(CarMedia $media): void
    {
        if ($media->path) {
            Storage::disk($media->disk)->delete($media->path);
        }
    }
}
