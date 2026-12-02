<?php

namespace App\Filament\Clusters\Locations;

use App\Filament\Base\BaseCluster;
use Filament\Pages\Enums\SubNavigationPosition;

class LocationsCluster extends BaseCluster
{
    protected static ?string $slug = 'locations';

    protected static ?int $navigationSort = 3;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function getNavigationGroup(): ?string
    {
        return __('Settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('Locations');
    }

    public static function getClusterBreadcrumb(): string
    {
        return __('Locations');
    }

    public function getTitle(): string
    {
        return __('Locations');
    }

    public function getHeading(): string
    {
        return __('Locations');
    }
}
