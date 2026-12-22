<?php

namespace App\Models;

use App\Models\Concerns\IsolaDemo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuthorizedUser extends Model
{
    use HasFactory, IsolaDemo;

    protected $fillable = ['email', 'role', 'invited_by', 'active', 'is_demo'];

    protected $casts = [
        'active'  => 'boolean',
        'is_demo' => 'boolean',
    ];

    // rotulos amigaveis dos papeis
    public const PAPEIS = [
        'dono'       => 'Dono',
        'tutor'      => 'Tutor',
        'estagiario' => 'Estagiário',
    ];

    public function rotuloPapel(): string
    {
        return self::PAPEIS[$this->role] ?? $this->role;
    }
}
