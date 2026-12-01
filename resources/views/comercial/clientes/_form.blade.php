@php
    $editing = $editing ?? false;
    $oldAddressRows = old('domicilios');
    $initialAddresses = $oldAddressRows ?? ($editing
        ? $cliente->direcciones->map(fn ($direccion) => $direccion->toArray())->values()->all()
        : [[
            'tipo' => 'PARTICULAR', 'calle' => '', 'numero' => '', 'numero_interior' => '',
            'colonia' => '', 'municipio' => '', 'estado' => '', 'cp' => '',
            'referencias' => '', 'ubicacion_maps' => '', 'foto_fachada' => '', 'principal' => true,
        ]]);
    if (empty($initialAddresses)) $initialAddresses = [['tipo' => 'PARTICULAR', 'principal' => true]];

    $oldContactRows = old('contactos');
    $initialContacts = $oldContactRows ?? ($editing
        ? $cliente->contactos->map(function ($contacto) use ($initialAddresses) {
            $row = $contacto->toArray();
            $row['direccion_indice'] = collect($initialAddresses)->search(fn ($direccion) => (string) ($direccion['id'] ?? '') === (string) $contacto->direccion_id);
            if ($row['direccion_indice'] === false) $row['direccion_indice'] = '';
            return $row;
        })->values()->all()
        : []);

    $initialPolicy = old('poliza', $editing && $cliente->polizas->isNotEmpty()
        ? $cliente->polizas->sortByDesc('id')->first()->toArray()
        : []);
    $initialCoveredServices = old('servicios_cubiertos', $editing && $cliente->polizas->isNotEmpty()
        ? $cliente->polizas->sortByDesc('id')->first()->servicios->pluck('id')->all()
        : []);

    $initialType = old('tipo_cliente', $editing ? $cliente->tipo_cliente : 'PERSONA');
    $initialModality = old('modalidad', $editing ? ($cliente->modalidad ?: ($cliente->tipo_cliente === 'PERSONA' ? 'PARTICULAR' : 'SERVICIO')) : 'PARTICULAR');
@endphp

<div class="max-w-6xl mx-auto px-4 py-6"
     x-data="{
        tipoCliente: @js($initialType),
        modalidad: @js($initialModality),
        domicilios: @js($initialAddresses),
        contactos: @js($initialContacts),
        eventos: @js(old('poliza_eventos', [])),
        init() { if (this.tipoCliente === 'PERSONA') this.modalidad = 'PARTICULAR'; },
        limpiarFormulario(event) {
            event.preventDefault();

            this.tipoCliente = '';
            this.modalidad = '';
            this.domicilios = [{
                tipo: '', calle: '', numero: '', numero_interior: '', colonia: '',
                municipio: '', estado: '', cp: '', referencias: '',
                ubicacion_maps: '', foto_fachada: '', principal: false
            }];
            this.contactos = [];
            this.eventos = [];

            this.$nextTick(() => {
                const form = event.target;
                form.querySelectorAll('input, select, textarea').forEach(campo => {
                    if (campo.name === '_token' || campo.name === '_method') return;

                    if (campo.type === 'checkbox' || campo.type === 'radio') {
                        campo.checked = false;
                    } else if (campo.tagName === 'SELECT') {
                        campo.selectedIndex = -1;
                    } else {
                        campo.value = '';
                    }
                });
            });
        },
        agregarDomicilio() {
            this.domicilios.push({tipo: this.tipoCliente === 'PERSONA' ? 'PARTICULAR' : 'SUCURSAL', principal: false});
        },
        agregarContacto() {
            this.contactos.push({tipo_contacto: 'GENERAL', principal: false});
        },
        agregarEvento() {
            this.eventos.push({tipo: 'NOTA'});
        },
        direccionMaps(domicilio) {
            return [domicilio.calle, domicilio.numero, domicilio.numero_interior, domicilio.colonia, domicilio.municipio, domicilio.estado, domicilio.cp]
                .filter(valor => valor && String(valor).trim())
                .join(', ');
        },
        abrirGoogleMaps(domicilio) {
            const direccion = this.direccionMaps(domicilio);
            const url = domicilio.ubicacion_maps?.trim()
                || (direccion
                    ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(direccion)}`
                    : 'https://www.google.com/maps');

            if (!domicilio.ubicacion_maps?.trim() && direccion) {
                domicilio.ubicacion_maps = url;
            }

            window.open(url, '_blank', 'noopener,noreferrer');
        },
        obtenerUbicacion(domicilio) {
            if (!navigator.geolocation) {
                domicilio.mapsStatus = 'Este dispositivo o navegador no permite obtener la ubicación.';
                return;
            }

            domicilio.mapsStatus = 'Solicitando permiso de ubicación…';
            navigator.geolocation.getCurrentPosition(
                ({ coords }) => {
                    domicilio.ubicacion_maps = `https://www.google.com/maps/search/?api=1&query=${coords.latitude},${coords.longitude}`;
                    domicilio.mapsStatus = 'Ubicación agregada. Puedes abrirla en Google Maps para comprobarla.';
                },
                (error) => {
                    domicilio.mapsStatus = error.code === 1
                        ? 'No se concedió permiso de ubicación. Puedes buscar el domicilio en Google Maps.'
                        : 'No se pudo obtener la ubicación. Verifica el permiso y vuelve a intentarlo.';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        }
     }">
    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Revisa los campos marcados:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $editing ? route('comercial.clientes.update', $cliente) : route('comercial.clientes.store') }}"
          enctype="multipart/form-data"
          class="space-y-6"
          @reset.prevent="limpiarFormulario($event)">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-5">
                <h3 class="text-lg font-semibold text-gray-900">Registro de clientes</h3>
                @if ($editing && $cliente->clave)
                    <p class="mt-1 text-sm text-gray-500">Clave de cliente: <span class="font-semibold text-gray-700">{{ $cliente->clave }}</span></p>
                @else
                    <p class="mt-1 text-sm text-gray-500">La clave, fecha de registro y usuario se asignan automáticamente.</p>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="tipo_cliente" class="block text-sm font-medium text-gray-700">Tipo de cliente <span class="text-red-600">*</span></label>
                    <select id="tipo_cliente" name="tipo_cliente" x-model="tipoCliente"
                            required
                            @change="if (tipoCliente === 'PERSONA') modalidad = 'PARTICULAR'; else if (tipoCliente === 'EMPRESA' && !['SERVICIO', 'POLIZA'].includes(modalidad)) modalidad = 'SERVICIO'; else if (tipoCliente === '') modalidad = ''"
                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                        <option value="">Selecciona tipo de cliente</option>
                        <option value="PERSONA">Particular</option>
                        <option value="EMPRESA">Empresa</option>
                    </select>
                    @error('tipo_cliente') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div x-show="tipoCliente === 'EMPRESA'" x-cloak>
                    <label for="modalidad" class="block text-sm font-medium text-gray-700">Modalidad de la empresa <span class="text-red-600">*</span></label>
                    <select id="modalidad" name="modalidad" x-model="modalidad" :disabled="tipoCliente !== 'EMPRESA'"
                            class="mt-1 block w-full rounded-md border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                        <option value="">Selecciona modalidad</option>
                        <option value="SERVICIO">Por servicio</option>
                        <option value="POLIZA">Por póliza</option>
                    </select>
                    @error('modalidad') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <input type="hidden" name="modalidad" value="PARTICULAR" :disabled="tipoCliente !== 'PERSONA'">
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold text-gray-900" x-text="tipoCliente === 'PERSONA' ? 'Datos personales' : 'Datos fiscales y comerciales'"></h3>
            <fieldset x-show="tipoCliente === 'PERSONA'" :disabled="tipoCliente !== 'PERSONA'" class="m-0 min-w-0 border-0 p-0 grid gap-4 md:grid-cols-3">
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700">Nombre(s) <span class="text-red-600">*</span></label>
                    <input name="nombre" value="{{ old('nombre', $editing && $cliente->tipo_cliente === 'PERSONA' ? $cliente->nombre : '') }}" maxlength="150"
                           class="mt-1 block w-full rounded-md border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                    @error('nombre') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Apellido paterno <span class="text-red-600">*</span></label>
                    <input name="apellido_paterno" value="{{ old('apellido_paterno', $editing ? $cliente->apellido_paterno : '') }}" maxlength="100"
                           class="mt-1 block w-full rounded-md border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                    @error('apellido_paterno') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Apellido materno</label>
                    <input name="apellido_materno" value="{{ old('apellido_materno', $editing ? $cliente->apellido_materno : '') }}" maxlength="100"
                           class="mt-1 block w-full rounded-md border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">RFC</label>
                    <input name="rfc" value="{{ old('rfc', $editing ? $cliente->rfc : '') }}" maxlength="20" class="mt-1 block w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Teléfono principal <span class="text-red-600">*</span></label>
                    <input name="telefono" value="{{ old('telefono', $editing ? $cliente->telefono : '') }}" maxlength="30" required class="mt-1 block w-full rounded-md border-gray-300">
                    @error('telefono') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Teléfono alternativo</label>
                    <input name="telefono_alternativo" value="{{ old('telefono_alternativo', $editing ? $cliente->telefono_alternativo : '') }}" maxlength="30" class="mt-1 block w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Correo electrónico</label>
                    <input type="email" name="email" value="{{ old('email', $editing ? $cliente->email : '') }}" maxlength="150" class="mt-1 block w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Preferencia de contacto</label>
                    <select name="preferencia_contacto" class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="">Selecciona una opción</option>
                        @foreach (['WHATSAPP' => 'WhatsApp', 'LLAMADA' => 'Llamada telefónica', 'CORREO' => 'Correo electrónico'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('preferencia_contacto', $editing ? $cliente->preferencia_contacto : '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Origen del cliente</label>
                    <select name="origen" class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="">Selecciona una opción</option>
                        @foreach (['Facebook', 'WhatsApp', 'Recomendación', 'Página web', 'Otro'] as $origen)
                            <option value="{{ $origen }}" @selected(old('origen', $editing ? $cliente->origen : '') === $origen)>{{ $origen }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium text-gray-700">Observaciones generales</label>
                    <textarea name="notas" rows="3" class="mt-1 w-full rounded-md border-gray-300">{{ old('notas', $editing ? $cliente->notas : '') }}</textarea>
                </div>
            </fieldset>

            <fieldset x-show="tipoCliente === 'EMPRESA'" x-cloak :disabled="tipoCliente !== 'EMPRESA'" class="m-0 min-w-0 border-0 p-0 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Razón social <span class="text-red-600">*</span></label>
                    <input name="razon_social" value="{{ old('razon_social', $editing && $cliente->tipo_cliente === 'EMPRESA' ? $cliente->razon_social : '') }}" maxlength="200" class="mt-1 block w-full rounded-md border-gray-300">
                    @error('razon_social') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nombre comercial</label>
                    <input name="nombre_comercial" value="{{ old('nombre_comercial', $editing ? $cliente->nombre_comercial : '') }}" maxlength="200" class="mt-1 block w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Tipo de persona <span class="text-red-600">*</span></label>
                    <select name="tipo_persona" class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="">Selecciona una opción</option>
                        <option value="FISICA" @selected(old('tipo_persona', $editing ? $cliente->tipo_persona : '') === 'FISICA')>Física</option>
                        <option value="MORAL" @selected(old('tipo_persona', $editing ? $cliente->tipo_persona : '') === 'MORAL')>Moral</option>
                    </select>
                    @error('tipo_persona') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">RFC <span class="text-red-600">*</span></label>
                    <input name="rfc" value="{{ old('rfc', $editing ? $cliente->rfc : '') }}" maxlength="20" class="mt-1 block w-full rounded-md border-gray-300">
                    @error('rfc') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Código postal fiscal <span class="text-red-600">*</span></label>
                    <input name="codigo_postal_fiscal" value="{{ old('codigo_postal_fiscal', $editing ? $cliente->codigo_postal_fiscal : '') }}" maxlength="10" class="mt-1 block w-full rounded-md border-gray-300">
                    @error('codigo_postal_fiscal') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Régimen fiscal</label>
                    <select name="regimen_fiscal" class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="">Selecciona una opción</option>
                        @foreach (['601' => '601 - General de Ley Personas Morales', '603' => '603 - Personas Morales con Fines no Lucrativos', '605' => '605 - Sueldos y Salarios', '606' => '606 - Arrendamiento', '612' => '612 - Personas Físicas con Actividades Empresariales', '616' => '616 - Sin obligaciones fiscales', '621' => '621 - Incorporación Fiscal', '626' => '626 - Régimen Simplificado de Confianza'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('regimen_fiscal', $editing ? $cliente->regimen_fiscal : '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Uso habitual de CFDI</label>
                    <select name="uso_cfdi" class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="">Selecciona una opción</option>
                        @foreach (['G01' => 'G01 - Adquisición de mercancías', 'G03' => 'G03 - Gastos en general', 'I01' => 'I01 - Construcciones', 'I04' => 'I04 - Equipo de cómputo y accesorios', 'P01' => 'P01 - Por definir', 'S01' => 'S01 - Sin efectos fiscales'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('uso_cfdi', $editing ? $cliente->uso_cfdi : '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Correo de facturación</label>
                    <input type="email" name="email_facturacion" value="{{ old('email_facturacion', $editing ? $cliente->email_facturacion : '') }}" maxlength="150" class="mt-1 block w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Teléfono empresarial <span class="text-red-600">*</span></label>
                    <input name="telefono" value="{{ old('telefono', $editing ? $cliente->telefono : '') }}" maxlength="30" class="mt-1 block w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Página web</label>
                    <input type="url" name="sitio_web" value="{{ old('sitio_web', $editing ? $cliente->sitio_web : '') }}" maxlength="255" placeholder="https://" class="mt-1 block w-full rounded-md border-gray-300">
                    @error('sitio_web') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </fieldset>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Domicilios</h3>
                    <p class="mt-1 text-sm text-gray-500">Puedes registrar domicilio fiscal, administrativo, de servicio, particular o sucursal.</p>
                </div>
                <button type="button" @click="agregarDomicilio()" class="seit-footer-link">+ Agregar domicilio</button>
            </div>
            @error('domicilios') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror

            <template x-for="(domicilio, index) in domicilios" :key="domicilio.id || index">
                <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <div class="mb-3 flex justify-between gap-3">
                        <h4 class="font-medium text-gray-800" x-text="'Domicilio ' + (index + 1)"></h4>
                        <button type="button" x-show="domicilios.length > 1" @click="domicilios.splice(index, 1)" class="text-sm text-red-600 hover:underline">Quitar</button>
                    </div>
                    <input type="hidden" x-show="domicilio.id" :name="`domicilios[${index}][id]`" :value="domicilio.id">
                    <div class="grid gap-3 md:grid-cols-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tipo de domicilio <span class="text-red-600">*</span></label>
                            <select x-model="domicilio.tipo" :name="`domicilios[${index}][tipo]`" required class="mt-1 w-full rounded-md border-gray-300">
                                <option value="">Selecciona tipo de domicilio</option>
                                <option value="PARTICULAR">Particular</option><option value="FISCAL">Fiscal</option><option value="ADMINISTRATIVO">Administrativo</option><option value="SERVICIO">Servicio</option><option value="SUCURSAL">Sucursal</option>
                            </select>
                        </div>
                        <div><label class="block text-sm font-medium text-gray-700">Calle</label><input x-model="domicilio.calle" :name="`domicilios[${index}][calle]`" maxlength="150" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="block text-sm font-medium text-gray-700">Número exterior</label><input x-model="domicilio.numero" :name="`domicilios[${index}][numero]`" maxlength="20" class="mt-1 w-full rounded-md border-gray-300"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Número interior</label><input x-model="domicilio.numero_interior" :name="`domicilios[${index}][numero_interior]`" maxlength="20" class="mt-1 w-full rounded-md border-gray-300"></div>
                        </div>
                        <div><label class="block text-sm font-medium text-gray-700">Colonia</label><input x-model="domicilio.colonia" :name="`domicilios[${index}][colonia]`" maxlength="100" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Municipio</label><input x-model="domicilio.municipio" :name="`domicilios[${index}][municipio]`" maxlength="100" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Estado</label><input x-model="domicilio.estado" :name="`domicilios[${index}][estado]`" maxlength="100" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Código postal</label><input x-model="domicilio.cp" :name="`domicilios[${index}][cp]`" maxlength="10" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Ubicación en Maps <span x-show="tipoCliente === 'PERSONA'" class="text-red-600">*</span></label>
                            <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                                <input x-model="domicilio.ubicacion_maps" :name="`domicilios[${index}][ubicacion_maps]`" :required="tipoCliente === 'PERSONA'" maxlength="2000" placeholder="El enlace se genera al buscar la dirección o usar la ubicación del dispositivo" class="min-w-0 flex-1 rounded-md border-gray-300">
                                <button type="button" @click="abrirGoogleMaps(domicilio)" class="seit-footer-link">Abrir Google Maps</button>
                                <button type="button" @click="obtenerUbicacion(domicilio)" class="rounded-md bg-sky-700 px-3 py-2 text-sm font-medium text-white hover:bg-sky-800">Usar ubicación actual</button>
                            </div>
                            <p x-show="domicilio.mapsStatus" x-text="domicilio.mapsStatus" class="mt-1 text-xs text-sky-800" role="status"></p>
                        </div>
                        <div class="md:col-span-3"><label class="block text-sm font-medium text-gray-700">Referencias</label><textarea x-model="domicilio.referencias" :name="`domicilios[${index}][referencias]`" rows="2" class="mt-1 w-full rounded-md border-gray-300"></textarea></div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Foto de fachada <span x-show="tipoCliente === 'PERSONA' && !domicilio.foto_fachada" class="text-red-600">*</span></label>
                            <input type="file" accept="image/*" capture="environment" :name="`domicilios[${index}][foto_fachada]`" :required="tipoCliente === 'PERSONA' && !domicilio.foto_fachada" class="mt-1 block w-full text-sm text-gray-700">
                            <p class="mt-1 text-xs text-gray-500">En celulares compatibles se abrirá la cámara trasera; en computadora podrás seleccionar una imagen.</p>
                            <template x-if="domicilio.foto_fachada"><p class="mt-1 text-xs text-gray-500">Ya hay una foto guardada; elige otra solo si deseas reemplazarla.</p></template>
                        </div>
                        <label class="inline-flex items-center gap-2 self-end text-sm text-gray-700"><input type="checkbox" x-model="domicilio.principal" :name="`domicilios[${index}][principal]`" value="1" class="rounded border-gray-300"> Domicilio principal</label>
                    </div>
                </div>
            </template>
        </section>

        <section x-show="tipoCliente === 'EMPRESA'" x-cloak class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div><h3 class="text-lg font-semibold text-gray-900">Contactos de la empresa</h3><p class="mt-1 text-sm text-gray-500">Agrega las personas y el domicilio con el que se relaciona cada una.</p></div>
                <button type="button" @click="agregarContacto()" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">+ Agregar contacto</button>
            </div>
            <template x-for="(contacto, index) in contactos" :key="contacto.id || index">
                <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <div class="mb-3 flex justify-between"><h4 class="font-medium text-gray-800" x-text="'Contacto ' + (index + 1)"></h4><button type="button" @click="contactos.splice(index, 1)" class="text-sm text-red-600 hover:underline">Quitar</button></div>
                    <input type="hidden" x-show="contacto.id" :name="`contactos[${index}][id]`" :value="contacto.id">
                    <div class="grid gap-3 md:grid-cols-3">
                        <div><label class="block text-sm font-medium text-gray-700">Nombre</label><input x-model="contacto.nombre" :name="`contactos[${index}][nombre]`" maxlength="250" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Departamento</label><input x-model="contacto.departamento" :name="`contactos[${index}][departamento]`" maxlength="100" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Cargo</label><input x-model="contacto.puesto" :name="`contactos[${index}][puesto]`" maxlength="100" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Teléfono</label><input x-model="contacto.telefono" :name="`contactos[${index}][telefono]`" maxlength="30" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">WhatsApp</label><input x-model="contacto.whatsapp" :name="`contactos[${index}][whatsapp]`" maxlength="30" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Correo electrónico</label><input type="email" x-model="contacto.email" :name="`contactos[${index}][email]`" maxlength="150" class="mt-1 w-full rounded-md border-gray-300"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Tipo de contacto</label><select x-model="contacto.tipo_contacto" :name="`contactos[${index}][tipo_contacto]`" class="mt-1 w-full rounded-md border-gray-300"><option value="GENERAL">General</option><option value="PRINCIPAL">Principal</option><option value="ADMINISTRATIVO">Administrativo</option><option value="FALLAS">Reportar fallas</option><option value="COMPRAS">Compras</option><option value="CONTABILIDAD">Contabilidad</option><option value="SISTEMAS">Sistemas</option></select></div>
                        <div><label class="block text-sm font-medium text-gray-700">Domicilio relacionado</label><select x-model="contacto.direccion_indice" :name="`contactos[${index}][direccion_indice]`" class="mt-1 w-full rounded-md border-gray-300"><option value="">Sin asignar</option><template x-for="(domicilio, dIndex) in domicilios" :key="dIndex"><option :value="dIndex" x-text="domicilio.tipo + ' ' + (dIndex + 1)"></option></template></select></div>
                        <label class="inline-flex items-center gap-2 self-end text-sm text-gray-700"><input type="checkbox" x-model="contacto.principal" :name="`contactos[${index}][principal]`" value="1" class="rounded border-gray-300"> Contacto principal</label>
                    </div>
                </div>
            </template>
        </section>

        <section x-show="tipoCliente === 'EMPRESA'" x-cloak class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <fieldset :disabled="tipoCliente !== 'EMPRESA'" class="m-0 min-w-0 border-0 p-0">
            <h3 class="mb-4 text-lg font-semibold text-gray-900">Información comercial</h3>
            <div class="grid gap-4 md:grid-cols-2">
                <div><label class="block text-sm font-medium text-gray-700">Origen del cliente</label><select name="origen" class="mt-1 w-full rounded-md border-gray-300"><option value="">Selecciona una opción</option>@foreach (['Facebook', 'WhatsApp', 'Recomendación', 'Página web', 'Otro'] as $origen)<option value="{{ $origen }}" @selected(old('origen', $editing ? $cliente->origen : '') === $origen)>{{ $origen }}</option>@endforeach</select></div>
                <div><label class="block text-sm font-medium text-gray-700">Condiciones de pago</label><input name="condiciones_pago" value="{{ old('condiciones_pago', $editing ? $cliente->condiciones_pago : '') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700"><input type="hidden" name="credito_autorizado" value="0"><input type="checkbox" name="credito_autorizado" value="1" @checked(old('credito_autorizado', $editing ? $cliente->credito_autorizado : false)) class="rounded border-gray-300"> Crédito autorizado</label>
                <div><label class="block text-sm font-medium text-gray-700">Límite de crédito</label><input type="number" min="0" step="0.01" name="limite_credito" value="{{ old('limite_credito', $editing ? $cliente->limite_credito : '') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                <div class="md:col-span-2"><label class="block text-sm font-medium text-gray-700">Observaciones comerciales / internas</label><textarea name="notas" rows="3" class="mt-1 w-full rounded-md border-gray-300">{{ old('notas', $editing ? $cliente->notas : '') }}</textarea></div>
            </div>
            </fieldset>
        </section>

        <section x-show="modalidad === 'POLIZA'" x-cloak class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <fieldset :disabled="tipoCliente !== 'EMPRESA' || modalidad !== 'POLIZA'" class="m-0 min-w-0 border-0 p-0 space-y-6">
            <div><h3 class="text-lg font-semibold text-gray-900">Administración de póliza</h3><p class="mt-1 text-sm text-gray-500">Esta información se guarda en un registro de póliza separado del cliente.</p></div>

            <div>
                <h4 class="mb-3 font-semibold text-gray-800">Contrato y vigencia</h4>
                <div class="grid gap-4 md:grid-cols-3">
                    <div class="md:col-span-2"><label class="block text-sm font-medium text-gray-700">Nombre de la póliza <span class="text-red-600">*</span></label><input name="poliza[nombre]" value="{{ data_get($initialPolicy, 'nombre') }}" :required="modalidad === 'POLIZA'" maxlength="150" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Folio</label><input value="{{ $editing && $cliente->polizas->isNotEmpty() ? $cliente->polizas->sortByDesc('id')->first()->folio : 'Se asigna automáticamente' }}" disabled class="mt-1 w-full rounded-md border-gray-300 bg-gray-100"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Fecha de contratación</label><input type="date" name="poliza[fecha_contratacion]" value="{{ data_get($initialPolicy, 'fecha_contratacion') ? \Illuminate\Support\Carbon::parse(data_get($initialPolicy, 'fecha_contratacion'))->format('Y-m-d') : '' }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Fecha de inicio</label><input type="date" name="poliza[fecha_inicio]" value="{{ data_get($initialPolicy, 'fecha_inicio') ? \Illuminate\Support\Carbon::parse(data_get($initialPolicy, 'fecha_inicio'))->format('Y-m-d') : '' }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Fecha de vencimiento</label><input type="date" name="poliza[fecha_vencimiento]" value="{{ data_get($initialPolicy, 'fecha_vencimiento') ? \Illuminate\Support\Carbon::parse(data_get($initialPolicy, 'fecha_vencimiento'))->format('Y-m-d') : '' }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Duración (meses)</label><input type="number" min="1" name="poliza[duracion_meses]" value="{{ data_get($initialPolicy, 'duracion_meses') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Tipo de renovación</label><select name="poliza[tipo_renovacion]" class="mt-1 w-full rounded-md border-gray-300"><option value="">Selecciona una opción</option><option value="AUTOMATICA" @selected(data_get($initialPolicy, 'tipo_renovacion') === 'AUTOMATICA')>Automática</option><option value="MANUAL" @selected(data_get($initialPolicy, 'tipo_renovacion') === 'MANUAL')>Manual</option></select></div>
                    <div><label class="block text-sm font-medium text-gray-700">Estado</label><select name="poliza[estado]" class="mt-1 w-full rounded-md border-gray-300">@foreach (['ACTIVA' => 'Activa', 'SUSPENDIDA' => 'Suspendida', 'VENCIDA' => 'Vencida', 'CANCELADA' => 'Cancelada'] as $value => $label)<option value="{{ $value }}" @selected(data_get($initialPolicy, 'estado', 'ACTIVA') === $value)>{{ $label }}</option>@endforeach</select></div>
                </div>
            </div>

            <div>
                <h4 class="mb-3 font-semibold text-gray-800">Condiciones comerciales de la póliza</h4>
                <div class="grid gap-4 md:grid-cols-3">
                    <div><label class="block text-sm font-medium text-gray-700">Importe</label><input type="number" min="0" step="0.01" name="poliza[importe]" value="{{ data_get($initialPolicy, 'importe') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Periodicidad de cobro</label><select name="poliza[periodicidad_cobro]" class="mt-1 w-full rounded-md border-gray-300"><option value="">Selecciona una opción</option>@foreach (['MENSUAL', 'BIMESTRAL', 'TRIMESTRAL', 'SEMESTRAL', 'ANUAL'] as $periodo)<option value="{{ $periodo }}" @selected(data_get($initialPolicy, 'periodicidad_cobro') === $periodo)>{{ ucfirst(strtolower($periodo)) }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-gray-700">Día de pago</label><input type="number" min="1" max="31" name="poliza[dia_pago]" value="{{ data_get($initialPolicy, 'dia_pago') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Método de pago</label><select name="poliza[metodo_pago]" class="mt-1 w-full rounded-md border-gray-300"><option value="">Selecciona una opción</option>@foreach (['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia', 'TARJETA' => 'Tarjeta', 'DEPOSITO' => 'Depósito', 'OTRO' => 'Otro'] as $value => $label)<option value="{{ $value }}" @selected(data_get($initialPolicy, 'metodo_pago') === $value)>{{ $label }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-gray-700">Descuento (%)</label><input type="number" min="0" max="100" step="0.01" name="poliza[descuento_porcentaje]" value="{{ data_get($initialPolicy, 'descuento_porcentaje') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Configuración de impuestos</label><input name="poliza[configuracion_impuestos]" value="{{ data_get($initialPolicy, 'configuracion_impuestos') }}" placeholder="Ej. IVA 16%" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div class="md:col-span-3"><label class="block text-sm font-medium text-gray-700">Condiciones de pago</label><textarea name="poliza[condiciones_pago]" rows="2" class="mt-1 w-full rounded-md border-gray-300">{{ data_get($initialPolicy, 'condiciones_pago') }}</textarea></div>
                </div>
            </div>

            <div>
                <h4 class="mb-3 font-semibold text-gray-800">Cobertura de servicios</h4>
                <p class="mb-3 text-sm text-gray-500">Elige del catálogo actual los servicios que cubre esta póliza.</p>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($servicios as $servicio)
                        <label class="inline-flex items-center gap-2 rounded-md border border-gray-200 p-2 text-sm text-gray-700">
                            <input type="checkbox" name="servicios_cubiertos[]" value="{{ $servicio->id }}" @checked(in_array($servicio->id, $initialCoveredServices)) class="rounded border-gray-300">
                            {{ $servicio->servicio }}
                        </label>
                    @endforeach
                </div>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    <div><label class="block text-sm font-medium text-gray-700">Número de equipos cubiertos</label><input type="number" min="0" name="poliza[numero_equipos]" value="{{ data_get($initialPolicy, 'numero_equipos') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Número de sucursales</label><input type="number" min="0" name="poliza[numero_sucursales]" value="{{ data_get($initialPolicy, 'numero_sucursales') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Visitas incluidas</label><input type="number" min="0" name="poliza[visitas_incluidas]" value="{{ data_get($initialPolicy, 'visitas_incluidas') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Horario de atención</label><input name="poliza[horario_atencion]" value="{{ data_get($initialPolicy, 'horario_atencion') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Tiempo de respuesta (SLA)</label><input name="poliza[tiempo_respuesta_sla]" value="{{ data_get($initialPolicy, 'tiempo_respuesta_sla') }}" class="mt-1 w-full rounded-md border-gray-300"></div>
                    <div class="md:col-span-3"><label class="block text-sm font-medium text-gray-700">Equipos cubiertos (referencias)</label><textarea name="poliza[equipos_cubiertos]" rows="2" class="mt-1 w-full rounded-md border-gray-300">{{ data_get($initialPolicy, 'equipos_cubiertos') }}</textarea></div>
                    <div class="md:col-span-3"><label class="block text-sm font-medium text-gray-700">Mantenimientos incluidos</label><textarea name="poliza[mantenimientos_incluidos]" rows="2" class="mt-1 w-full rounded-md border-gray-300">{{ data_get($initialPolicy, 'mantenimientos_incluidos') }}</textarea></div>
                    <div class="md:col-span-3"><label class="block text-sm font-medium text-gray-700">Servicios adicionales fuera de cobertura</label><textarea name="poliza[servicios_adicionales]" rows="2" class="mt-1 w-full rounded-md border-gray-300">{{ data_get($initialPolicy, 'servicios_adicionales') }}</textarea></div>
                </div>
            </div>

            <div>
                <h4 class="mb-3 font-semibold text-gray-800">Responsables y control</h4>
                <div class="grid gap-4 md:grid-cols-2">
                    <div><label class="block text-sm font-medium text-gray-700">Responsable de cuenta en SEIT</label><select name="poliza[responsable_cuenta_id]" class="mt-1 w-full rounded-md border-gray-300"><option value="">Sin asignar</option>@foreach ($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected((string) data_get($initialPolicy, 'responsable_cuenta_id') === (string) $usuario->id)>{{ trim($usuario->nombre.' '.$usuario->apellido) }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-gray-700">Técnico responsable</label><select name="poliza[tecnico_responsable_id]" class="mt-1 w-full rounded-md border-gray-300"><option value="">Sin asignar</option>@foreach ($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected((string) data_get($initialPolicy, 'tecnico_responsable_id') === (string) $usuario->id)>{{ trim($usuario->nombre.' '.$usuario->apellido) }}</option>@endforeach</select></div>
                    <div class="md:col-span-2"><label class="block text-sm font-medium text-gray-700">Observaciones internas</label><textarea name="poliza[observaciones_internas]" rows="3" class="mt-1 w-full rounded-md border-gray-300">{{ data_get($initialPolicy, 'observaciones_internas') }}</textarea></div>
                </div>
            </div>

            <div>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <div><h4 class="font-semibold text-gray-800">Historial y documentos de póliza</h4><p class="mt-1 text-sm text-gray-500">Registra renovaciones, pagos, servicios, incidencias y documentos.</p></div>
                    <button type="button" @click="agregarEvento()" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">+ Agregar registro</button>
                </div>
                @if ($editing && $cliente->polizas->isNotEmpty())
                    @php $latestPolicy = $cliente->polizas->sortByDesc('id')->first(); @endphp
                    @if ($latestPolicy->eventos->isNotEmpty())
                        <div class="mb-4 overflow-x-auto rounded-lg border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-left text-gray-600"><tr><th class="px-3 py-2">Fecha</th><th class="px-3 py-2">Tipo</th><th class="px-3 py-2">Descripción</th><th class="px-3 py-2">Archivo</th></tr></thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($latestPolicy->eventos->sortByDesc('fecha') as $evento)
                                        <tr><td class="px-3 py-2">{{ $evento->fecha?->format('d/m/Y') ?? '—' }}</td><td class="px-3 py-2">{{ str_replace('_', ' ', $evento->tipo) }}</td><td class="px-3 py-2">{{ $evento->descripcion ?: '—' }}</td><td class="px-3 py-2">@if ($evento->archivo)<a href="{{ asset('storage/'.$evento->archivo) }}" target="_blank" rel="noopener" class="text-sky-700 hover:underline">Abrir</a>@else — @endif</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif
                <template x-for="(evento, index) in eventos" :key="index">
                    <div class="mb-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <div class="mb-3 flex justify-between"><h5 class="font-medium text-gray-800" x-text="'Registro ' + (index + 1)"></h5><button type="button" @click="eventos.splice(index, 1)" class="text-sm text-red-600 hover:underline">Quitar</button></div>
                        <div class="grid gap-3 md:grid-cols-3">
                            <div><label class="block text-sm font-medium text-gray-700">Tipo de registro <span class="text-red-600">*</span></label><select x-model="evento.tipo" :name="`poliza_eventos[${index}][tipo]`" required class="mt-1 w-full rounded-md border-gray-300"><option value="RENOVACION">Renovación</option><option value="PAGO">Pago</option><option value="SERVICIO">Servicio realizado</option><option value="INCIDENCIA">Incidencia</option><option value="FUERA_COBERTURA">Fuera de cobertura</option><option value="DOCUMENTO">Documento</option><option value="NOTA">Nota interna</option></select></div>
                            <div><label class="block text-sm font-medium text-gray-700">Fecha</label><input type="date" x-model="evento.fecha" :name="`poliza_eventos[${index}][fecha]`" class="mt-1 w-full rounded-md border-gray-300"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Monto (si aplica)</label><input type="number" min="0" step="0.01" x-model="evento.monto" :name="`poliza_eventos[${index}][monto]`" class="mt-1 w-full rounded-md border-gray-300"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Método de pago</label><input x-model="evento.metodo_pago" :name="`poliza_eventos[${index}][metodo_pago]`" maxlength="30" class="mt-1 w-full rounded-md border-gray-300"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Referencia</label><input x-model="evento.referencia" :name="`poliza_eventos[${index}][referencia]`" maxlength="100" class="mt-1 w-full rounded-md border-gray-300"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Adjunto</label><input type="file" :name="`poliza_eventos[${index}][archivo]`" class="mt-1 block w-full text-sm text-gray-700"></div>
                            <div class="md:col-span-3"><label class="block text-sm font-medium text-gray-700">Descripción</label><textarea x-model="evento.descripcion" :name="`poliza_eventos[${index}][descripcion]`" rows="2" class="mt-1 w-full rounded-md border-gray-300"></textarea></div>
                        </div>
                    </div>
                </template>
            </div>
            </fieldset>
        </section>

        @if ($editing)
            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="inline-flex items-center gap-2 self-center text-sm text-gray-700"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $cliente->activo)) class="rounded border-gray-300"> Cliente activo</label>
                </div>
            </section>
        @endif

        <div class="flex flex-wrap justify-end gap-3">
            <button type="reset" class="seit-footer-link">Limpiar</button>
            <a href="{{ route('comercial.clientes.index') }}" class="seit-footer-link">Cancelar</a>
            <button type="submit" class="rounded-md bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ $editing ? 'Guardar cambios' : 'Guardar cliente' }}</button>
        </div>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('comercial.clientes.destroy', $cliente) }}" onsubmit="return confirm('¿Desactivar este cliente?');" class="mt-3 text-right">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm text-red-600 hover:underline">Desactivar cliente</button>
        </form>
    @endif
</div>
