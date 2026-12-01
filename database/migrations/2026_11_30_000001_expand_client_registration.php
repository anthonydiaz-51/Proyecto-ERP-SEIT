<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clientes')) {
            // The original ERP_SEIT schema has an invalid zero-date default
            // on `updated_at` and puts ON UPDATE on `created_at`. Normalize
            // both legacy timestamps before MySQL alters this table.
            if (Schema::hasColumn('clientes', 'updated_at')) {
                DB::statement(
                    'ALTER TABLE `clientes` MODIFY `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, MODIFY `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
                );
            }

            Schema::table('clientes', function (Blueprint $table) {
                if (!Schema::hasColumn('clientes', 'modalidad')) $table->string('modalidad', 20)->nullable();
                if (!Schema::hasColumn('clientes', 'clave')) $table->string('clave', 30)->nullable()->unique();
                if (!Schema::hasColumn('clientes', 'apellido_paterno')) $table->string('apellido_paterno', 100)->nullable();
                if (!Schema::hasColumn('clientes', 'apellido_materno')) $table->string('apellido_materno', 100)->nullable();
                if (!Schema::hasColumn('clientes', 'nombre_comercial')) $table->string('nombre_comercial', 200)->nullable();
                if (!Schema::hasColumn('clientes', 'tipo_persona')) $table->string('tipo_persona', 20)->nullable();
                if (!Schema::hasColumn('clientes', 'telefono_alternativo')) $table->string('telefono_alternativo', 30)->nullable();
                if (!Schema::hasColumn('clientes', 'email_facturacion')) $table->string('email_facturacion', 150)->nullable();
                if (!Schema::hasColumn('clientes', 'codigo_postal_fiscal')) $table->string('codigo_postal_fiscal', 10)->nullable();
                if (!Schema::hasColumn('clientes', 'regimen_fiscal')) $table->string('regimen_fiscal', 100)->nullable();
                if (!Schema::hasColumn('clientes', 'uso_cfdi')) $table->string('uso_cfdi', 10)->nullable();
                if (!Schema::hasColumn('clientes', 'sitio_web')) $table->string('sitio_web', 255)->nullable();
                if (!Schema::hasColumn('clientes', 'origen')) $table->string('origen', 100)->nullable();
                if (!Schema::hasColumn('clientes', 'preferencia_contacto')) $table->string('preferencia_contacto', 30)->nullable();
                if (!Schema::hasColumn('clientes', 'condiciones_pago')) $table->text('condiciones_pago')->nullable();
                if (!Schema::hasColumn('clientes', 'credito_autorizado')) $table->boolean('credito_autorizado')->default(false);
                if (!Schema::hasColumn('clientes', 'limite_credito')) $table->decimal('limite_credito', 12, 2)->nullable();
                if (!Schema::hasColumn('clientes', 'vendedor_id')) $table->unsignedBigInteger('vendedor_id')->nullable()->index();
                if (!Schema::hasColumn('clientes', 'usuario_registro_id')) $table->unsignedBigInteger('usuario_registro_id')->nullable()->index();
                if (!Schema::hasColumn('clientes', 'usuario_modificacion_id')) $table->unsignedBigInteger('usuario_modificacion_id')->nullable()->index();
            });
        }

        if (Schema::hasTable('contactos_cliente')) {
            Schema::table('contactos_cliente', function (Blueprint $table) {
                if (!Schema::hasColumn('contactos_cliente', 'departamento')) $table->string('departamento', 100)->nullable();
                if (!Schema::hasColumn('contactos_cliente', 'whatsapp')) $table->string('whatsapp', 30)->nullable();
                if (!Schema::hasColumn('contactos_cliente', 'tipo_contacto')) $table->string('tipo_contacto', 30)->nullable();
                if (!Schema::hasColumn('contactos_cliente', 'direccion_id')) $table->unsignedBigInteger('direccion_id')->nullable()->index();
            });
        }

        if (Schema::hasTable('direcciones_cliente')) {
            Schema::table('direcciones_cliente', function (Blueprint $table) {
                if (!Schema::hasColumn('direcciones_cliente', 'numero_interior')) $table->string('numero_interior', 20)->nullable();
                if (!Schema::hasColumn('direcciones_cliente', 'ubicacion_maps')) $table->text('ubicacion_maps')->nullable();
                if (!Schema::hasColumn('direcciones_cliente', 'foto_fachada')) $table->string('foto_fachada', 255)->nullable();
                if (!Schema::hasColumn('direcciones_cliente', 'activo')) $table->boolean('activo')->default(true);
            });
        }

        if (!Schema::hasTable('polizas_cliente')) {
            Schema::create('polizas_cliente', function (Blueprint $table) {
                $table->id();
                // Legacy client tables may use INT identifiers; keep compatible indexed references.
                $table->unsignedBigInteger('cliente_id')->index();
                $table->string('folio', 30)->unique();
                $table->string('nombre', 150);
                $table->date('fecha_contratacion')->nullable();
                $table->date('fecha_inicio')->nullable();
                $table->date('fecha_vencimiento')->nullable();
                $table->unsignedSmallInteger('duracion_meses')->nullable();
                $table->string('tipo_renovacion', 20)->nullable();
                $table->string('estado', 20)->default('ACTIVA');
                $table->decimal('importe', 12, 2)->nullable();
                $table->string('periodicidad_cobro', 20)->nullable();
                $table->unsignedTinyInteger('dia_pago')->nullable();
                $table->string('metodo_pago', 30)->nullable();
                $table->text('condiciones_pago')->nullable();
                $table->decimal('descuento_porcentaje', 5, 2)->nullable();
                $table->string('configuracion_impuestos', 100)->nullable();
                $table->text('equipos_cubiertos')->nullable();
                $table->unsignedInteger('numero_equipos')->nullable();
                $table->unsignedInteger('numero_sucursales')->nullable();
                $table->string('horario_atencion', 150)->nullable();
                $table->string('tiempo_respuesta_sla', 100)->nullable();
                $table->unsignedInteger('visitas_incluidas')->nullable();
                $table->text('mantenimientos_incluidos')->nullable();
                $table->text('servicios_adicionales')->nullable();
                $table->unsignedBigInteger('responsable_cuenta_id')->nullable()->index();
                $table->unsignedBigInteger('tecnico_responsable_id')->nullable()->index();
                $table->unsignedBigInteger('contacto_principal_id')->nullable()->index();
                $table->unsignedBigInteger('contacto_administrativo_id')->nullable()->index();
                $table->unsignedBigInteger('contacto_fallas_id')->nullable()->index();
                $table->text('observaciones_internas')->nullable();
                $table->timestamps();
                $table->index(['cliente_id', 'estado']);
            });
        }

        if (!Schema::hasTable('poliza_servicio')) {
            Schema::create('poliza_servicio', function (Blueprint $table) {
                $table->id();
                $table->foreignId('poliza_id')->constrained('polizas_cliente')->cascadeOnDelete();
                // Services are adopted from a legacy schema, so do not assume their ID width.
                $table->unsignedBigInteger('servicio_id')->index();
                $table->text('descripcion_cobertura')->nullable();
                $table->timestamps();
                $table->unique(['poliza_id', 'servicio_id']);
            });
        }

        if (!Schema::hasTable('poliza_eventos')) {
            Schema::create('poliza_eventos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('poliza_id')->constrained('polizas_cliente')->cascadeOnDelete();
                $table->string('tipo', 30);
                $table->dateTime('fecha')->nullable();
                $table->decimal('monto', 12, 2)->nullable();
                $table->string('metodo_pago', 30)->nullable();
                $table->string('referencia', 100)->nullable();
                $table->text('descripcion')->nullable();
                $table->string('archivo', 255)->nullable();
                $table->unsignedBigInteger('usuario_id')->nullable()->index();
                $table->timestamps();
                $table->index(['poliza_id', 'tipo', 'fecha']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('poliza_eventos');
        Schema::dropIfExists('poliza_servicio');
        Schema::dropIfExists('polizas_cliente');

        // Client fields are intentionally retained on rollback to protect stored data.
    }
};
