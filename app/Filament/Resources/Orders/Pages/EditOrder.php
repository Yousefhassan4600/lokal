<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\OrderStatusType;
use App\Services\Orders\RecordPayment;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;

class EditOrder extends BaseEditRecord
{
    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ['notes' => $data['notes'] ?? null];
    }

    protected function extraRecordActions(): array
    {
        return [
            Action::make('changeStatus')->schema([Select::make('status_id')->options(fn () => OrderStatusType::where('is_active', true)->orderBy('sort')->pluck('name', 'id'))->required()])->action(function (array $data): void {
                $this->record->orderStatuses()->create(['order_status_type_id' => OrderStatusType::where('is_active', true)->findOrFail($data['status_id'])->id]);
            }),
            Action::make('recordPayment')->visible(fn () => ! $this->record->is_paid)->requiresConfirmation()->action(function (): void {
                app(RecordPayment::class)->handle($this->record);
            }),
        ];
    }
}
