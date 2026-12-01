<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolizaCliente extends Model
{
    protected $table = 'polizas_cliente';

    protected $fillable = [
        'cliente_id', 'folio', 'nombre', 'fecha_contratacion', 'fecha_inicio',
        'fecha_vencimiento', 'duracion_meses', 'tipo_renovacion', 'estado',
        'importe', 'periodicidad_cobro', 'dia_pago', 'metodo_pago',
        'condiciones_pago', 'descuento_porcentaje', 'configuracion_impuestos', 'equipos_cubiertos',
        'numero_equipos', 'numero_sucursales', 'horario_atencion',
        'tiempo_respuesta_sla', 'visitas_incluidas', 'mantenimientos_incluidos',
        'servicios_adicionales', 'responsable_cuenta_id', 'tecnico_responsable_id',
        'contacto_principal_id', 'contacto_administrativo_id', 'contacto_fallas_id',
        'observaciones_internas',
    ];

    protected $casts = [
        'fecha_contratacion' => 'date',
        'fecha_inicio' => 'date',
        'fecha_vencimiento' => 'date',
        'importe' => 'decimal:2',
        'descuento_porcentaje' => 'decimal:2',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function servicios()
    {
        return $this->belongsToMany(Servicio::class, 'poliza_servicio', 'poliza_id', 'servicio_id')
            ->withPivot('descripcion_cobertura')->withTimestamps();
    }

    public function eventos()
    {
        return $this->hasMany(PolizaEvento::class, 'poliza_id');
    }
}
