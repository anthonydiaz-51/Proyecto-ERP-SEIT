<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolizaEvento extends Model
{
    protected $table = 'poliza_eventos';

    protected $fillable = [
        'poliza_id', 'tipo', 'fecha', 'monto', 'metodo_pago', 'referencia',
        'descripcion', 'archivo', 'usuario_id',
    ];

    protected $casts = ['fecha' => 'datetime', 'monto' => 'decimal:2'];

    public function poliza()
    {
        return $this->belongsTo(PolizaCliente::class, 'poliza_id');
    }
}
