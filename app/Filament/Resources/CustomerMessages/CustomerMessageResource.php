<?php

namespace App\Filament\Resources\CustomerMessages;

use App\Filament\Base\BaseResource;
use App\Filament\Resources\CustomerMessages\Pages\ListCustomerMessages;
use App\Filament\Resources\CustomerMessages\Tables\CustomerMessagesTable;
use App\Models\CustomerMessage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CustomerMessageResource extends BaseResource
{
    protected static ?string $model = CustomerMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationGroup(): ?string
    {
        return __('Customers');
    }

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('Customer Messages');
    }

    public static function getModelLabel(): string
    {
        return __('Customer Message');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Customer Messages');
    }

    public static function table(Table $table): Table
    {
        return CustomerMessagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomerMessages::route('/'),

        ];
    }
}
