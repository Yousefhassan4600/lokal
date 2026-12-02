<?php

namespace App\Filament\Resources\OrderReviews;

use App\Filament\Base\BaseResource;
use App\Models\OrderReview;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class OrderReviewResource extends BaseResource
{
    protected static ?int $navigationSort = 2;

    protected static ?string $model = OrderReview::class;

    public static function getNavigationGroup(): ?string
    {
        return __('Orders');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('order_id')->numeric()->required(),
            Select::make('customer_id')->relationship('customer', 'full_name')->searchable()->preload(),
            TextInput::make('product_rating')->numeric(),
            TextInput::make('store_rating')->numeric(),
            Textarea::make('comment')->columnSpanFull(),
            FileUpload::make('attachment')->image()->disk('public')->visibility('public')->directory('order_reviews'),
            Toggle::make('is_visible')->default(true)])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return Tables\OrderReviewsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListOrderReviews::route('/')];
    }
}
