<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Marca extends Model
{
    protected $casts = ['activo' => 'boolean'];

    protected $fillable = ['nombre'];
}
