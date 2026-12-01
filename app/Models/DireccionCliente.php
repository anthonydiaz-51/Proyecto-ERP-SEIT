<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DireccionCliente extends Model
{
    protected $table = 'direcciones_cliente';
    public $timestamps = false;

    protected $fillable = [
        'cliente_id', 'tipo', 'calle', 'numero', 'numero_interior', 'colonia',
        'municipio', 'estado', 'cp', 'referencias', 'ubicacion_maps',
        'foto_fachada', 'principal', 'activo',
    ];

    protected $casts = ['principal' => 'boolean', 'activo' => 'boolean'];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function contactos()
    {
        return $this->hasMany(ContactoCliente::class, 'direccion_id');
    }
}
