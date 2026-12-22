<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Isolamento da conta de demonstracao na base de cada consulta: com ela
 * logada, o modelo so devolve registros ficticios, em qualquer tela, atual ou futura.
 */
trait IsolaDemo
{
    protected static function bootIsolaDemo(): void
    {
        static::addGlobalScope('isola_demo', function (Builder $query) {
            $user = Auth::user();
            if ($user instanceof User && $user->ehDemo()) {
                $query->where($query->getModel()->getTable() . '.is_demo', true);
            }
        });
    }
}
