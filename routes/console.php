<?php

use App\Models\Product;
use App\Models\ProductOptionCombination;
use Illuminate\Support\Facades\Artisan;

// Makes the light WebP copies the 3D showroom uses, so the first visitor doesn't wait for them.
Artisan::command('showroom:images', function () {
    $paths = Product::query()->whereNotNull('image')->pluck('image')
        ->merge(ProductOptionCombination::query()->whereNotNull('image')->pluck('image'))
        ->filter()->unique();
    $this->withProgressBar($paths, fn ($path) => showroom_image($path));
    $this->newLine();
    $this->info($paths->count().' images ready.');
})->purpose('Make the small WebP product images used by the 3D showroom');
