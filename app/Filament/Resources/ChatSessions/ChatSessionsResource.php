<?php

namespace App\Filament\Resources\ChatSessions;

use App\Filament\Resources\ChatSessions\Pages\CreateChatSessions;
use App\Filament\Resources\ChatSessions\Pages\EditChatSessions;
use App\Filament\Resources\ChatSessions\Pages\ListChatSessions;
use App\Filament\Resources\ChatSessions\RelationManagers\MessagesRelationManager;
use App\Filament\Resources\ChatSessions\Schemas\ChatSessionsForm;
use App\Filament\Resources\ChatSessions\Tables\ChatSessionsTable;
use App\Models\ChatSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ChatSessionsResource extends Resource
{
    protected static ?string $model = ChatSession::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Percakapan KostBot';

    protected static ?string $modelLabel = 'percakapan';

    protected static ?string $pluralModelLabel = 'percakapan';

    protected static UnitEnum|string|null $navigationGroup = 'Chat';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function form(Schema $schema): Schema
    {
        return ChatSessionsForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ChatSessionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MessagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChatSessions::route('/'),
            'create' => CreateChatSessions::route('/create'),
            'edit' => EditChatSessions::route('/{record}/edit'),
        ];
    }
}
