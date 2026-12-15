<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Who changed what in the admin panel (read-only). */
class ActivityLogResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'activity';

    protected static ?string $model = ActivityLog::class;

    protected static ?string $modelLabel = 'activity';

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?string $slug = 'activity-log';

    protected static ?string $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('admin'))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M Y, g:i A')
                    ->description(fn (ActivityLog $record) => $record->created_at->diffForHumans())
                    ->sortable(),
                Tables\Columns\TextColumn::make('admin.name')
                    ->label('Who')
                    ->placeholder('System'),
                Tables\Columns\TextColumn::make('action')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        default => 'info',
                    }),
                Tables\Columns\TextColumn::make('description')
                    ->label('What')
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('changes')
                    ->label('Changes')
                    ->state(fn (ActivityLog $record) => static::formatChanges($record))
                    ->html()
                    ->wrap(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('admin_id')->label('Who')->relationship('admin', 'name'),
                Tables\Filters\SelectFilter::make('action')->options(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100]);
    }

    protected static function formatChanges(ActivityLog $record): HtmlString|string
    {
        $new = $record->changes['new'] ?? null;

        if (! $new) {
            return '—';
        }

        $old = $record->changes['old'] ?? [];

        return new HtmlString(collect($new)->take(4)->map(function ($value, $key) use ($old) {
            $render = fn ($v) => e(Str::limit(is_scalar($v) || $v === null ? var_export($v, true) : json_encode($v), 40));

            return '<span class="text-xs"><b>'.e(Str::headline($key)).'</b>: <s class="text-gray-400">'.$render($old[$key] ?? null).'</s> → '.$render($value).'</span>';
        })->implode('<br>'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
        ];
    }
}
