<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ContactoCliente;
use App\Models\DireccionCliente;
use App\Models\PolizaCliente;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    public function index()
    {
        $clientes = Cliente::orderBy('nombre')->paginate(15);

        return view('comercial.clientes.index', compact('clientes'));
    }

    public function create()
    {
        return view('comercial.clientes.create', $this->formOptions());
    }

    public function store(Request $request)
    {
        $validated = $this->validateClient($request);

        DB::transaction(function () use ($request, $validated) {
            $clientData = $this->clientData($validated);
            $clientData['activo'] = true;
            $clientData['usuario_registro_id'] = Auth::id();
            $clientData['vendedor_id'] = Auth::id();

            $cliente = Cliente::create($clientData);
            $cliente->forceFill(['clave' => 'CLI-'.str_pad((string) $cliente->id, 6, '0', STR_PAD_LEFT)])->save();

            $direcciones = $this->syncAddresses($request, $cliente, $validated['domicilios'] ?? []);
            $contactos = $this->syncContacts($cliente, $validated['contactos'] ?? [], $direcciones);

            if ($validated['modalidad'] === 'POLIZA') {
            $this->savePolicy($request, $cliente, $validated['poliza'], $validated['servicios_cubiertos'] ?? [], $contactos, $validated['poliza_eventos'] ?? []);
            }
        });

        return redirect()->route('comercial.clientes.index')->with('success', 'Cliente creado correctamente.');
    }

    public function show(string $id)
    {
        return redirect()->route('comercial.clientes.edit', $id);
    }

    public function edit(string $id)
    {
        $cliente = Cliente::with(['contactos', 'direcciones', 'polizas.servicios', 'polizas.eventos'])->findOrFail($id);

        return view('comercial.clientes.edit', array_merge(
            $this->formOptions(),
            compact('cliente')
        ));
    }

    public function update(Request $request, string $id)
    {
        $cliente = Cliente::with(['contactos', 'direcciones', 'polizas.eventos'])->findOrFail($id);
        $validated = $this->validateClient($request, $cliente);

        DB::transaction(function () use ($request, $validated, $cliente) {
            $clientData = $this->clientData($validated);
            $clientData['usuario_modificacion_id'] = Auth::id();
            $cliente->update($clientData);

            $direcciones = $this->syncAddresses($request, $cliente, $validated['domicilios'] ?? []);
            $contactos = $this->syncContacts($cliente, $validated['contactos'] ?? [], $direcciones);

            if ($validated['modalidad'] === 'POLIZA') {
                $this->savePolicy($request, $cliente, $validated['poliza'], $validated['servicios_cubiertos'] ?? [], $contactos, $validated['poliza_eventos'] ?? []);
            }
        });

        return redirect()->route('comercial.clientes.index')->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->update(['activo' => false]);

        return redirect()->route('comercial.clientes.index')->with('success', 'Cliente desactivado correctamente.');
    }

    private function formOptions(): array
    {
        return [
            'servicios' => Servicio::where('activo', true)->orderBy('servicio')->get(['id', 'servicio']),
            'usuarios' => Usuario::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'apellido']),
        ];
    }

    private function validateClient(Request $request, ?Cliente $cliente = null): array
    {
        $isPerson = $request->input('tipo_cliente') === 'PERSONA';
        $isPolicy = $request->input('modalidad') === 'POLIZA';

        $rules = [
            'tipo_cliente' => ['required', Rule::in(['PERSONA', 'EMPRESA'])],
            'modalidad' => ['required', Rule::in(['PARTICULAR', 'SERVICIO', 'POLIZA'])],
            'nombre' => [$isPerson ? 'required' : 'nullable', 'string', 'max:150'],
            'apellido_paterno' => [$isPerson ? 'required' : 'nullable', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'razon_social' => [$isPerson ? 'nullable' : 'required', 'string', 'max:200'],
            'nombre_comercial' => ['nullable', 'string', 'max:200'],
            'tipo_persona' => [$isPerson ? 'nullable' : 'required', Rule::in(['FISICA', 'MORAL'])],
            'rfc' => [$isPerson ? 'nullable' : 'required', 'string', 'max:20'],
            'telefono' => ['required', 'string', 'max:30'],
            'telefono_alternativo' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'email_facturacion' => ['nullable', 'email', 'max:150'],
            'codigo_postal_fiscal' => [$isPerson ? 'nullable' : 'required', 'string', 'max:10'],
            'regimen_fiscal' => ['nullable', 'string', 'max:100'],
            'uso_cfdi' => ['nullable', 'string', 'max:10'],
            'sitio_web' => ['nullable', 'url', 'max:255'],
            'origen' => ['nullable', 'string', 'max:100'],
            'preferencia_contacto' => ['nullable', Rule::in(['WHATSAPP', 'LLAMADA', 'CORREO'])],
            'condiciones_pago' => ['nullable', 'string', 'max:5000'],
            'credito_autorizado' => ['nullable', 'boolean'],
            'limite_credito' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'notas' => ['nullable', 'string', 'max:10000'],
            'activo' => ['sometimes', 'boolean'],
            'domicilios' => ['required', 'array', 'min:1'],
            'domicilios.*.id' => ['nullable', 'integer'],
            'domicilios.*.tipo' => ['required', Rule::in(['FISCAL', 'ADMINISTRATIVO', 'SERVICIO', 'SUCURSAL', 'PARTICULAR'])],
            'domicilios.*.calle' => ['nullable', 'string', 'max:150'],
            'domicilios.*.numero' => ['nullable', 'string', 'max:20'],
            'domicilios.*.numero_interior' => ['nullable', 'string', 'max:20'],
            'domicilios.*.colonia' => ['nullable', 'string', 'max:100'],
            'domicilios.*.municipio' => ['nullable', 'string', 'max:100'],
            'domicilios.*.estado' => ['nullable', 'string', 'max:100'],
            'domicilios.*.cp' => ['nullable', 'string', 'max:10'],
            'domicilios.*.referencias' => ['nullable', 'string', 'max:3000'],
            'domicilios.*.ubicacion_maps' => [$isPerson ? 'required' : 'nullable', 'nullable', 'string', 'max:2000'],
            'domicilios.*.foto_fachada' => [$isPerson && !$cliente ? 'required' : 'nullable', 'image', 'max:5120'],
            'domicilios.*.principal' => ['nullable', 'boolean'],
            'contactos' => ['nullable', 'array'],
            'contactos.*.id' => ['nullable', 'integer'],
            'contactos.*.direccion_indice' => ['nullable', 'integer'],
            'contactos.*.nombre' => ['required_with:contactos.*.telefono,contactos.*.email', 'nullable', 'string', 'max:250'],
            'contactos.*.tipo_contacto' => ['nullable', Rule::in(['GENERAL', 'PRINCIPAL', 'ADMINISTRATIVO', 'FALLAS', 'COMPRAS', 'CONTABILIDAD', 'SISTEMAS'])],
            'contactos.*.departamento' => ['nullable', 'string', 'max:100'],
            'contactos.*.puesto' => ['nullable', 'string', 'max:100'],
            'contactos.*.telefono' => ['nullable', 'string', 'max:30'],
            'contactos.*.whatsapp' => ['nullable', 'string', 'max:30'],
            'contactos.*.email' => ['nullable', 'email', 'max:150'],
            'contactos.*.principal' => ['nullable', 'boolean'],
            'poliza' => [$isPolicy ? 'required' : 'nullable', 'array'],
            'poliza.nombre' => [$isPolicy ? 'required' : 'nullable', 'string', 'max:150'],
            'poliza.fecha_contratacion' => ['nullable', 'date'],
            'poliza.fecha_inicio' => ['nullable', 'date'],
            'poliza.fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:poliza.fecha_inicio'],
            'poliza.duracion_meses' => ['nullable', 'integer', 'min:1', 'max:1200'],
            'poliza.tipo_renovacion' => ['nullable', Rule::in(['AUTOMATICA', 'MANUAL'])],
            'poliza.estado' => ['nullable', Rule::in(['ACTIVA', 'SUSPENDIDA', 'VENCIDA', 'CANCELADA'])],
            'poliza.importe' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'poliza.periodicidad_cobro' => ['nullable', Rule::in(['MENSUAL', 'BIMESTRAL', 'TRIMESTRAL', 'SEMESTRAL', 'ANUAL'])],
            'poliza.dia_pago' => ['nullable', 'integer', 'between:1,31'],
            'poliza.metodo_pago' => ['nullable', 'string', 'max:30'],
            'poliza.condiciones_pago' => ['nullable', 'string', 'max:5000'],
            'poliza.descuento_porcentaje' => ['nullable', 'numeric', 'between:0,100'],
            'poliza.configuracion_impuestos' => ['nullable', 'string', 'max:100'],
            'poliza.equipos_cubiertos' => ['nullable', 'string', 'max:10000'],
            'poliza.numero_equipos' => ['nullable', 'integer', 'min:0'],
            'poliza.numero_sucursales' => ['nullable', 'integer', 'min:0'],
            'poliza.horario_atencion' => ['nullable', 'string', 'max:150'],
            'poliza.tiempo_respuesta_sla' => ['nullable', 'string', 'max:100'],
            'poliza.visitas_incluidas' => ['nullable', 'integer', 'min:0'],
            'poliza.mantenimientos_incluidos' => ['nullable', 'string', 'max:5000'],
            'poliza.servicios_adicionales' => ['nullable', 'string', 'max:5000'],
            'poliza.responsable_cuenta_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            'poliza.tecnico_responsable_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            'poliza.contacto_principal_id' => ['nullable', 'integer'],
            'poliza.contacto_administrativo_id' => ['nullable', 'integer'],
            'poliza.contacto_fallas_id' => ['nullable', 'integer'],
            'poliza.observaciones_internas' => ['nullable', 'string', 'max:10000'],
            'servicios_cubiertos' => ['nullable', 'array'],
            'servicios_cubiertos.*' => ['integer', 'exists:servicios,id'],
            'poliza_eventos' => ['nullable', 'array'],
            'poliza_eventos.*.tipo' => ['required', Rule::in(['RENOVACION', 'PAGO', 'SERVICIO', 'INCIDENCIA', 'FUERA_COBERTURA', 'DOCUMENTO', 'NOTA'])],
            'poliza_eventos.*.fecha' => ['nullable', 'date'],
            'poliza_eventos.*.monto' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'poliza_eventos.*.metodo_pago' => ['nullable', 'string', 'max:30'],
            'poliza_eventos.*.referencia' => ['nullable', 'string', 'max:100'],
            'poliza_eventos.*.descripcion' => ['nullable', 'string', 'max:5000'],
            'poliza_eventos.*.archivo' => ['nullable', 'file', 'max:10240'],
        ];

        $validated = $request->validate($rules);

        if ($validated['tipo_cliente'] === 'PERSONA' && $validated['modalidad'] !== 'PARTICULAR') {
            abort(422, 'Los clientes particulares deben usar la modalidad Particular.');
        }
        if ($cliente) {
            foreach ($validated['domicilios'] as $direccion) {
                if (!empty($direccion['id']) && !$cliente->direcciones->contains('id', $direccion['id'])) {
                    abort(422, 'Uno de los domicilios no pertenece a este cliente.');
                }
            }
            foreach ($validated['contactos'] ?? [] as $contacto) {
                if (!empty($contacto['id']) && !$cliente->contactos->contains('id', $contacto['id'])) {
                    abort(422, 'Uno de los contactos no pertenece a este cliente.');
                }
            }
        }

        return $validated;
    }

    private function clientData(array $validated): array
    {
        $fields = [
            'tipo_cliente', 'modalidad', 'nombre', 'apellido_paterno', 'apellido_materno',
            'razon_social', 'nombre_comercial', 'tipo_persona', 'rfc', 'telefono',
            'telefono_alternativo', 'email', 'email_facturacion', 'codigo_postal_fiscal',
            'regimen_fiscal', 'uso_cfdi', 'sitio_web', 'origen', 'preferencia_contacto',
            'condiciones_pago', 'credito_autorizado', 'limite_credito', 'notas', 'activo',
        ];
        $data = array_intersect_key($validated, array_flip($fields));

        if ($data['tipo_cliente'] === 'PERSONA') {
            $data['razon_social'] = null;
            $data['tipo_persona'] = null;
            $data['modalidad'] = 'PARTICULAR';
        } else {
            $data['nombre'] = $data['razon_social'];
            $data['apellido_paterno'] = null;
            $data['apellido_materno'] = null;
        }

        $data['credito_autorizado'] = (bool) ($data['credito_autorizado'] ?? false);
        if (!$data['credito_autorizado']) $data['limite_credito'] = null;

        return $data;
    }

    private function syncAddresses(Request $request, Cliente $cliente, array $rows): array
    {
        $saved = [];
        $keepIds = [];

        foreach ($rows as $index => $row) {
            $direccion = !empty($row['id'])
                ? $cliente->direcciones()->whereKey($row['id'])->firstOrFail()
                : new DireccionCliente();
            $data = collect($row)->only([
                'tipo', 'calle', 'numero', 'numero_interior', 'colonia', 'municipio',
                'estado', 'cp', 'referencias', 'ubicacion_maps', 'principal',
            ])->all();
            $data['cliente_id'] = $cliente->id;
            $data['activo'] = true;

            if ($request->hasFile("domicilios.$index.foto_fachada")) {
                $oldPhoto = $direccion->foto_fachada;
                $data['foto_fachada'] = $request->file("domicilios.$index.foto_fachada")->store('clientes/fachadas', 'public');
                if ($oldPhoto) {
                    DB::afterCommit(fn () => Storage::disk('public')->delete($oldPhoto));
                }
            }

            $direccion->fill($data)->save();
            $saved[$index] = $direccion;
            $keepIds[] = $direccion->id;
        }

        $removed = $cliente->direcciones()->whereNotIn('id', $keepIds ?: [0])->get();
        foreach ($removed as $direccion) {
            if ($direccion->foto_fachada) {
                $oldPhoto = $direccion->foto_fachada;
                DB::afterCommit(fn () => Storage::disk('public')->delete($oldPhoto));
            }
            $direccion->delete();
        }

        return $saved;
    }

    private function syncContacts(Cliente $cliente, array $rows, array $direcciones): array
    {
        $saved = [];
        $keepIds = [];

        foreach ($rows as $row) {
            if (empty($row['nombre']) && empty($row['telefono']) && empty($row['email'])) continue;
            $contacto = !empty($row['id'])
                ? $cliente->contactos()->whereKey($row['id'])->firstOrFail()
                : new ContactoCliente();
            $direccionIndex = $row['direccion_indice'] ?? null;
            $direccion = $direccionIndex !== null ? ($direcciones[$direccionIndex] ?? null) : null;
            $contacto->fill([
                'cliente_id' => $cliente->id,
                'direccion_id' => $direccion?->id,
                'nombre' => $row['nombre'] ?? null,
                'tipo_contacto' => $row['tipo_contacto'] ?? 'GENERAL',
                'departamento' => $row['departamento'] ?? null,
                'puesto' => $row['puesto'] ?? null,
                'telefono' => $row['telefono'] ?? null,
                'whatsapp' => $row['whatsapp'] ?? null,
                'email' => $row['email'] ?? null,
                'principal' => (bool) ($row['principal'] ?? false),
                'activo' => true,
            ])->save();
            $saved[] = $contacto;
            $keepIds[] = $contacto->id;
        }

        $cliente->contactos()->whereNotIn('id', $keepIds ?: [0])->delete();

        return $saved;
    }

    private function savePolicy(Request $request, Cliente $cliente, array $data, array $serviceIds, array $contacts, array $events): void
    {
        $policy = $cliente->polizas()->latest('id')->first() ?? new PolizaCliente();
        $fields = [
            'nombre', 'fecha_contratacion', 'fecha_inicio', 'fecha_vencimiento', 'duracion_meses',
            'tipo_renovacion', 'estado', 'importe', 'periodicidad_cobro', 'dia_pago', 'metodo_pago',
            'condiciones_pago', 'descuento_porcentaje', 'configuracion_impuestos', 'equipos_cubiertos', 'numero_equipos',
            'numero_sucursales', 'horario_atencion', 'tiempo_respuesta_sla', 'visitas_incluidas',
            'mantenimientos_incluidos', 'servicios_adicionales', 'responsable_cuenta_id',
            'tecnico_responsable_id', 'observaciones_internas',
        ];
        $attributes = collect($data)->only($fields)->all();
        $attributes['cliente_id'] = $cliente->id;
        $attributes['estado'] = $attributes['estado'] ?? 'ACTIVA';
        if (!$policy->exists) {
            $attributes['folio'] = 'POL-'.Str::upper(Str::random(10));
        }

        $byType = collect($contacts)->keyBy('tipo_contacto');
        $attributes['contacto_principal_id'] = $byType->get('PRINCIPAL')?->id;
        $attributes['contacto_administrativo_id'] = $byType->get('ADMINISTRATIVO')?->id;
        $attributes['contacto_fallas_id'] = $byType->get('FALLAS')?->id;

        $policy->fill($attributes)->save();
        $policy->servicios()->sync($serviceIds);

        foreach ($events as $index => $eventData) {
            $event = collect($eventData)->only(['tipo', 'fecha', 'monto', 'metodo_pago', 'referencia', 'descripcion'])->all();
            $event['poliza_id'] = $policy->id;
            $event['usuario_id'] = Auth::id();
            if ($request->hasFile("poliza_eventos.$index.archivo")) {
                $event['archivo'] = $request->file("poliza_eventos.$index.archivo")->store('polizas/eventos', 'public');
            }
            PolizaEvento::create($event);
        }
    }
}
