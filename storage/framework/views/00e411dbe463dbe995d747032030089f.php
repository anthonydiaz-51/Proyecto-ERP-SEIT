<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
     <?php $__env->slot('header', null, []); ?> 
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#00A8FF]">Compra recibida</p>
                <h1 class="mt-1 text-2xl font-semibold text-white">Compra #<?php echo e(str_pad((string) $compra->id, 6, '0', STR_PAD_LEFT)); ?></h1>
            </div>
            <a href="<?php echo e(route('compras.index')); ?>" class="rounded-lg border border-white/10 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/5">← Regresar a compras</a>
        </div>
     <?php $__env->endSlot(); ?>

    <div class="mx-auto max-w-6xl space-y-6">
        <?php if(session('success')): ?><div class="rounded-lg border border-[#00A8FF]/30 bg-[#00A8FF]/10 px-4 py-3 text-sm text-white" role="status"><?php echo e(session('success')); ?></div><?php endif; ?>

        <section class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-white/10 bg-[#111820] p-5 md:col-span-2">
                <p class="text-xs font-bold uppercase tracking-wide text-[#00A8FF]">Proveedor</p>
                <h2 class="mt-2 text-lg font-semibold text-white"><?php echo e($compra->proveedor?->nombre ?? 'Proveedor eliminado'); ?></h2>
                <?php if($compra->proveedor?->razon_social): ?><p class="mt-1 text-sm text-[#a7b4c1]"><?php echo e($compra->proveedor->razon_social); ?></p><?php endif; ?>
                <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <p class="text-[#a7b4c1]">RFC: <span class="text-white"><?php echo e($compra->proveedor?->rfc ?: '—'); ?></span></p>
                    <p class="text-[#a7b4c1]">Contacto: <span class="text-white"><?php echo e($compra->proveedor?->contacto ?: '—'); ?></span></p>
                    <p class="text-[#a7b4c1]">Teléfono: <span class="text-white"><?php echo e($compra->proveedor?->telefono ?: '—'); ?></span></p>
                    <p class="text-[#a7b4c1]">Correo: <span class="text-white"><?php echo e($compra->proveedor?->email ?: '—'); ?></span></p>
                </div>
            </div>
            <div class="rounded-xl border border-[#00A8FF]/20 bg-[#00A8FF]/[0.06] p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-[#80d6ff]">Datos de recepción</p>
                <p class="mt-3 text-sm text-[#a7b4c1]">Fecha</p><p class="font-semibold text-white"><?php echo e($compra->fecha?->format('d/m/Y')); ?></p>
                <p class="mt-3 text-sm text-[#a7b4c1]">Referencia del proveedor</p><p class="font-semibold text-white"><?php echo e($compra->referencia_proveedor ?: '—'); ?></p>
                <p class="mt-3 text-sm text-[#a7b4c1]">Registró</p><p class="font-semibold text-white"><?php echo e($compra->usuario?->nombre ?? 'Usuario eliminado'); ?></p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-white/10 bg-[#111820]">
            <div class="border-b border-white/10 px-5 py-4"><h2 class="font-semibold text-white">Detalle de productos recibidos</h2><p class="mt-1 text-xs text-[#81909e]">La existencia se actualizó al guardar esta compra.</p></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-white/10">
                    <thead class="bg-white/[0.03]"><tr>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wide text-[#81909e]">Producto</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wide text-[#81909e]">Cantidad</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wide text-[#81909e]">Costo unitario</th>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wide text-[#81909e]">Ubicación</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wide text-[#81909e]">Importe</th>
                    </tr></thead>
                    <tbody class="divide-y divide-white/[0.06]">
                        <?php $__currentLoopData = $compra->detalles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $detalle): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="px-5 py-4"><p class="text-sm font-semibold text-white"><?php echo e($detalle->producto?->nombre ?? 'Producto eliminado'); ?></p><p class="mt-1 text-xs text-[#81909e]"><?php echo e($detalle->producto?->codigo ?: 'Sin código'); ?></p></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm text-white"><?php echo e(number_format((float) $detalle->cantidad, 2)); ?></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm text-[#c7d0d9]">$<?php echo e(number_format((float) $detalle->precio_unitario, 2)); ?></td>
                                <td class="px-5 py-4 text-sm text-[#c7d0d9]"><?php echo e($detalle->ubicacion ?: '—'); ?></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold text-white">$<?php echo e(number_format((float) $detalle->subtotal, 2)); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
            <div class="ml-auto max-w-sm space-y-2 border-t border-white/10 p-5 text-sm">
                <div class="flex justify-between text-[#a7b4c1]"><span>Subtotal</span><span>$<?php echo e(number_format((float) $compra->subtotal, 2)); ?></span></div>
                <div class="flex justify-between text-[#a7b4c1]"><span>Impuesto (<?php echo e(number_format((float) $compra->tasa_impuesto, 2)); ?>%)</span><span>$<?php echo e(number_format((float) $compra->impuestos, 2)); ?></span></div>
                <div class="flex justify-between border-t border-white/10 pt-2 text-base font-bold text-white"><span>Total</span><span class="text-[#00A8FF]">$<?php echo e(number_format((float) $compra->total, 2)); ?></span></div>
            </div>
            <?php if($compra->observaciones): ?><div class="border-t border-white/10 px-5 py-4"><p class="text-xs font-semibold uppercase tracking-wide text-[#81909e]">Observaciones</p><p class="mt-1 whitespace-pre-line text-sm text-[#c7d0d9]"><?php echo e($compra->observaciones); ?></p></div><?php endif; ?>
        </section>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php /**PATH /Users/anthonydiaz/Documents/Projecto_ERP_Seit/erp-seit-backend/resources/views/compras/show.blade.php ENDPATH**/ ?>