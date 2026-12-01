<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactoCliente extends Model
{
    protected $table = 'contactos_cliente';
    public $timestamps = false;

    protected $fillable = [
        'cliente_id', 'direccion_id', 'nombre', 'tipo_contacto', 'departamento', 'puesto',
        'telefono', 'whatsapp', 'email', 'principal', 'activo',
    ];

    protected $casts = ['principal' => 'boolean', 'activo' => 'boolean'];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function direccion()
    {
        return $this->belongsTo(DireccionCliente::class, 'direccion_id');
    }
}
