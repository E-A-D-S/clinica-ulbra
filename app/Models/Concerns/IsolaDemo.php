<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Isolamento nos DOIS sentidos, na base de cada consulta: com a conta de demonstracao
 * logada, o modelo so devolve registros ficticios; com qualquer outro usuario logado
 * (a equipe real), so devolve registros reais. Sem ninguem logado (cadastro publico,
 * console, seeder) a consulta fica como esta.
 */
trait IsolaDemo
{
    protected static function bootIsolaDemo(): void
    {
        static::addGlobalScope('isola_demo', function (Builder $query) {
            $user = Auth::user();
            if ($user instanceof User) {
                $query->where($query->getModel()->getTable() . '.is_demo', $user->ehDemo());
            }
        });
    }
}
