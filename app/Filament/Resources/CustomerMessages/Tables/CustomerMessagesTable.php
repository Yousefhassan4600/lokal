<?php

namespace App\Filament\Resources\CustomerMessages\Tables;

use App\Filament\Base\BaseTable;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class CustomerMessagesTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'customer',
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->sortable()
                ->searchable(),
            TextColumn::make('customer.fullName')
                ->label(__('Customer'))
                ->sortable()
                ->searchable()
                ->color('info')
                ->url(fn ($record) => CustomerResource::getUrl('view', ['record' => $record->customer])),
            TextColumn::make('message')
                ->label(__('Message'))
                ->sortable()
                ->searchable(),
            IconColumn::make('is_read')
                ->label(__('Mark as read'))
                ->boolean(),
        ];
    }

    protected function recordActions(): array
    {
        return array_merge(
            [
                Action::make('markAsRead')
                    ->hiddenLabel()
                    ->color('gray')
                    ->size('lg')
                    ->color('info')
                    ->tooltip(__('Mark as read'))
                    ->icon(Heroicon::Check)
                    ->visible(fn ($record) => ! $record->is_read)
                    ->requiresConfirmation()
                    ->modalHeading(__('Mark as read'))
                    ->modalDescription(__('Are you sure you want to mark this message as read?'))
                    ->action(function ($record) {
                        $record->markAsRead();
                        Notification::make()
                            ->success()
                            ->title(__('Message marked as read'))
                            ->send();
                    }),

                DeleteAction::make()
                    ->hiddenLabel()
                    ->color('gray')
                    ->size('lg')
                    ->color('primary')
                    ->tooltip(__('Delete'))
                    ->icon(Heroicon::Trash),
                RestoreAction::make()
                    ->hiddenLabel()
                    ->tooltip(__('Restore'))
                    ->size('lg')
                    ->color('danger')
                    ->icon(Heroicon::ArrowPath)
                    ->visible(fn ($record) => method_exists($record, 'trashed') && $record->trashed()),
            ],
            $this->extraRecordActions()
        );
    }

    protected function extraFilters(): array
    {
        return [
            SelectFilter::make('is_read')
                ->label(__('Mark as read'))
                ->options([
                    '1' => __('Yes'),
                    '0' => __('No'),
                ])
                ->default('0'),
        ];
    }
}
