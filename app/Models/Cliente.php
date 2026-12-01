<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'tipo_cliente',
        'modalidad',
        'clave',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'nombre_comercial',
        'tipo_persona',
        'razon_social',
        'rfc',
        'telefono',
        'telefono_alternativo',
        'email',
        'email_facturacion',
        'codigo_postal_fiscal',
        'regimen_fiscal',
        'uso_cfdi',
        'sitio_web',
        'origen',
        'preferencia_contacto',
        'condiciones_pago',
        'credito_autorizado',
        'limite_credito',
        'vendedor_id',
        'usuario_registro_id',
        'usuario_modificacion_id',
        'notas',
        'activo',
    ];

    protected $casts = [
        'credito_autorizado' => 'boolean',
        'limite_credito' => 'decimal:2',
        'activo' => 'boolean',
    ];

    public function contactos(): HasMany
    {
        return $this->hasMany(ContactoCliente::class, 'cliente_id');
    }

    public function direcciones(): HasMany
    {
        return $this->hasMany(DireccionCliente::class, 'cliente_id');
    }

    public function polizas(): HasMany
    {
        return $this->hasMany(PolizaCliente::class, 'cliente_id');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'vendedor_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->nombre,
            $this->apellido_paterno,
            $this->apellido_materno,
        ])));
    }

    public function getNombreMostrarAttribute(): string
    {
        return $this->tipo_cliente === 'EMPRESA'
            ? ($this->nombre_comercial ?: $this->razon_social ?: $this->nombre)
            : ($this->nombre_completo ?: $this->nombre);
    }
}
