<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un ajuste del sistema. No se consulta directo: se usa AjustesDelSistema,
 * que los mantiene en caché.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];
}
