<?php

namespace App\Filament\Resources\MessageLogs;

use App\Filament\Concerns\HasSentenceCaseLabels;
use App\Filament\Resources\MessageLogs\Pages\ListMessageLogs;
use App\Filament\Resources\MessageLogs\Tables\MessageLogsTable;
use App\Models\MessageLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MessageLogResource extends Resource
{
    use HasSentenceCaseLabels;

    protected static ?string $model = MessageLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'monitoring';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('message');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages envoyés');
    }

    public static function table(Table $table): Table
    {
        return MessageLogsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMessageLogs::route('/'),
        ];
    }
}
