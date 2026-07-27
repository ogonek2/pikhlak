<?php

namespace App\Services\ClientPortal;

use App\Models\RentalClient;
use App\Models\RentalClientMedia;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ClientMediaService
{
    public function uploadFromRequest(Request $request, RentalClient $client, string $kind): int
    {
        $input = match ($kind) {
            'photo' => 'photos',
            'license' => 'licenses',
            default => 'documents',
        };

        if (! $request->hasFile($input)) {
            return 0;
        }

        $sort = (int) $client->media()->max('sort');
        $uploaded = 0;

        foreach ($request->file($input) as $file) {
            if ($kind === 'photo' && $client->media()->where('kind', 'photo')->count() + $uploaded >= 5) {
                break;
            }
            $this->storeFile($client, $file, $kind, ++$sort);
            $uploaded++;
        }

        return $uploaded;
    }

    public function delete(RentalClientMedia $media): void
    {
        if ($media->path) {
            Storage::disk($media->disk)->delete($media->path);
        }
        $media->delete();
    }

    public function deleteAll(RentalClient $client): void
    {
        foreach ($client->media as $media) {
            $this->delete($media);
        }
    }

    private function storeFile(RentalClient $client, UploadedFile $file, string $kind, int $sort): RentalClientMedia
    {
        $mime = (string) $file->getMimeType();
        $isImage = str_starts_with($mime, 'image/');
        $disk = 'public';

        if ($isImage) {
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $path = 'clients/'.$client->id.'/'.$kind.'/'.uniqid('img_', true).'.'.$ext;
            Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()));
            $type = 'image';
        } else {
            $ext = $file->getClientOriginalExtension() ?: 'bin';
            $path = 'clients/'.$client->id.'/docs/'.uniqid('doc_', true).'.'.$ext;
            Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()));
            $type = 'document';
        }

        return RentalClientMedia::query()->create([
            'rental_client_id' => $client->id,
            'type' => $type,
            'kind' => $kind,
            'path' => $path,
            'disk' => $disk,
            'sort' => $sort,
            'alt' => $file->getClientOriginalName(),
        ]);
    }
}
