<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalClientMedia extends Model
{
    protected $table = 'rental_client_media';

    protected $fillable = [
        'rental_client_id', 'type', 'kind', 'path', 'disk', 'sort', 'alt',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(RentalClient::class, 'rental_client_id');
    }

    public function publicUrl(): string
    {
        if (! $this->path) {
            return '';
        }

        return url('storage/'.ltrim(str_replace('\\', '/', $this->path), '/'));
    }
}
