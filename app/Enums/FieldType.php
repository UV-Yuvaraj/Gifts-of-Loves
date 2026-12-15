<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum FieldType: string implements HasIcon, HasLabel
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Photo = 'photo';
    case Select = 'select';
    case Date = 'date';

    public function getLabel(): string
    {
        return match ($this) {
            self::Text => 'Short text',
            self::Textarea => 'Long text',
            self::Photo => 'Photo upload',
            self::Select => 'Choice',
            self::Date => 'Date',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Text => 'heroicon-m-pencil',
            self::Textarea => 'heroicon-m-chat-bubble-bottom-center-text',
            self::Photo => 'heroicon-m-photo',
            self::Select => 'heroicon-m-list-bullet',
            self::Date => 'heroicon-m-calendar-days',
        };
    }
}
