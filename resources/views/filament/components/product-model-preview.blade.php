<div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
    <h3 class="text-sm font-semibold">{{ __('3D preview') }}</h3>
    @if ($modelUrl)
        <div
            wire:key="product-model-{{ md5($modelUrl) }}"
            wire:ignore
            x-data="{ status: 'loading' }"
            x-init="import(@js(asset('js/vendor/model-viewer/model-viewer-4.4.0.min.js'))).catch(() => status = 'error')"
        >
            <model-viewer
                src="{{ $modelUrl }}"
                alt="{{ __('3D preview') }}"
                camera-controls
                touch-action="pan-y"
                shadow-intensity="0.5"
                exposure="1"
                style="display: block; width: 100%; height: 420px; background: #e5e7eb; border-radius: 12px; margin-top: 12px;"
                x-on:load="status = 'ready'"
                x-on:error="status = 'error'"
            ></model-viewer>
            <p x-show="status === 'loading'" role="status" class="mt-2 text-sm text-gray-500">{{ __('Loading 3D model...') }}</p>
            <p x-show="status === 'error'" x-cloak role="alert" class="mt-2 text-sm text-danger-600">{{ __('Unable to load the 3D model.') }}</p>
            <p class="mt-2 text-sm text-gray-500">{{ __('Drag to rotate. Scroll or pinch to zoom.') }}</p>
        </div>
    @else
        <p class="mt-2 text-sm text-gray-500">{{ __('Save the product after uploading a GLB to preview it.') }}</p>
    @endif
</div>
