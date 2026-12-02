<div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
    <h3 class="text-sm font-semibold"><?php echo e(__('3D preview')); ?></h3>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($modelUrl): ?>
        <div
            <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'product-model-'.e(md5($modelUrl)).''; ?>wire:key="product-model-<?php echo e(md5($modelUrl)); ?>"
            wire:ignore
            x-data="{ status: 'loading' }"
            x-init="import(<?php echo \Illuminate\Support\Js::from(asset('js/vendor/model-viewer/model-viewer-4.4.0.min.js'))->toHtml() ?>).catch(() => status = 'error')"
        >
            <model-viewer
                src="<?php echo e($modelUrl); ?>"
                alt="<?php echo e(__('3D preview')); ?>"
                camera-controls
                touch-action="pan-y"
                shadow-intensity="0.5"
                exposure="1"
                style="display: block; width: 100%; height: 420px; background: #e5e7eb; border-radius: 12px; margin-top: 12px;"
                x-on:load="status = 'ready'"
                x-on:error="status = 'error'"
            ></model-viewer>
            <p x-show="status === 'loading'" role="status" class="mt-2 text-sm text-gray-500"><?php echo e(__('Loading 3D model...')); ?></p>
            <p x-show="status === 'error'" x-cloak role="alert" class="mt-2 text-sm text-danger-600"><?php echo e(__('Unable to load the 3D model.')); ?></p>
            <p class="mt-2 text-sm text-gray-500"><?php echo e(__('Drag to rotate. Scroll or pinch to zoom.')); ?></p>
        </div>
    <?php else: ?>
        <p class="mt-2 text-sm text-gray-500"><?php echo e(__('Save the product after uploading a GLB to preview it.')); ?></p>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php /**PATH /Users/flyfox/laravel/lokal/resources/views/filament/components/product-model-preview.blade.php ENDPATH**/ ?>