<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white">Editar cliente</h2>
    </x-slot>

    @include('comercial.clientes._form', ['editing' => true])
</x-app-layout>
