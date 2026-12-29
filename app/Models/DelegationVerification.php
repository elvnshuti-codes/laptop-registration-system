<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// The e-mailed code that proves who is asking. Only a hash is stored.
class DelegationVerification extends Model
{
    protected $fillable = ['employee_id', 'code_hash', 'expires_at', 'attempts', 'consumed_at', 'ip'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime'];
    }
}