<?php

namespace App\Enums;

enum AiFeature: string
{
    case Classification = 'classification';
    case Extraction = 'extraction';
    case Repair = 'repair';
    case Chat = 'chat';
    case Embedding = 'embedding';
    case ConnectionCheck = 'connection_check';

    public function label(): string
    {
        return match ($this) {
            self::Classification => 'Classification',
            self::Extraction => 'Extraction',
            self::Repair => 'Extraction repair',
            self::Chat => 'Chat',
            self::Embedding => 'Embedding',
            self::ConnectionCheck => 'Connection check',
        };
    }
}
