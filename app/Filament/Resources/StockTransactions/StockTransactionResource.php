<?php

namespace App\Filament\Resources\StockTransactions;

use App\Filament\Base\BaseResource;
use App\Models\StockTransaction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class StockTransactionResource extends BaseResource
{
    protected static ?int $navigationSort = 4;

    protected static ?string $model = StockTransaction::class;

    public static function getNavigationGroup(): ?string
    {
        return __('Products');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('product_id')->numeric()->required(),
            TextInput::make('product_option_combination_id')->numeric(),
            TextInput::make('quantity_before')->numeric(),
            TextInput::make('quantity_delta')->numeric()->required(),
            TextInput::make('quantity_after')->numeric(),
            TextInput::make('reason')->maxLength(255)->required(),
            TextInput::make('order_item_id')->numeric(),
            TextInput::make('user_id')->numeric(),
            Textarea::make('notes')->columnSpanFull()])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return Tables\StockTransactionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListStockTransactions::route('/')];
    }
}
