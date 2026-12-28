<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Deposito extends Model
{
    protected $table = 'depositos';

    public const TIPO_TIENDA = 'tienda';
    public const TIPO_DEPOSITO = 'deposito';

    protected $fillable = ['codigo', 'nombre', 'tipo', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function existencias(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Existencia::class);
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
