<?php

namespace App\Filament\Base\Pages;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;

abstract class BasePage extends Page implements HasForms
{
    use InteractsWithForms;
}
