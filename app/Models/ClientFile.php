<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientFile extends Model
{
    protected $table = 'client_files';

    protected $fillable = [
        'client_id',
        'title',
        'filename',
        'admin_only',
    ];

    protected function casts(): array
    {
        return [
            'admin_only' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
