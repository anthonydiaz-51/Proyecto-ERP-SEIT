<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white">Nuevo cliente</h2>
    </x-slot>

    @include('comercial.clientes._form', ['editing' => false])
</x-app-layout>
