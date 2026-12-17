<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardPost extends Model
{
    protected $fillable = ['area', 'name', 'checkpoint', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function label(): string
    {
        return $this->area && $this->area !== $this->name ? "{$this->area} · {$this->name}" : $this->name;
    }
}