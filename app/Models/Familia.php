<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Familia extends Model
{
    protected $table = 'familias';

    protected $casts = ['activo' => 'boolean'];

    protected $fillable = ['nombre'];

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class);
    }
}
