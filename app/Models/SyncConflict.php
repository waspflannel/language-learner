<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A row both this client and origin changed since the client's last pull. The local row is left as it is until
 * the user keeps one side.
 *
 * @property int $id
 * @property string $table
 * @property string $uuid
 * @property int $base_version
 * @property array{version: int, deleted: bool, data: array<string, mixed>} $server_data
 * @property array<string, mixed> $client_data
 */
#[Fillable(['table', 'uuid', 'base_version', 'server_data', 'client_data'])]
class SyncConflict extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'server_data' => 'array',
            'client_data' => 'array',
        ];
    }
}
