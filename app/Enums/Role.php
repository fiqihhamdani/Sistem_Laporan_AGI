<?php

namespace App\Enums;

enum Role: string
{
    case Director = 'director';
    case Program = 'program';
    case Mel = 'mel';
    case Finance = 'finance';
    case Lead = 'lead';
    case Field = 'field';

    public const COORDINATOR_ROLES = [self::Lead, self::Program];

    public function label(): string
    {
        return match ($this) {
            self::Director => 'Direktur Utama',
            self::Program => 'Manager Program',
            self::Mel => 'Manager MEL',
            self::Finance => 'Tim Keuangan',
            self::Lead => 'Kepala Program Kerja',
            self::Field => 'Staf Lapangan',
        };
    }

    public function isAssignedTeam(): bool
    {
        return in_array($this, [self::Lead, self::Field], true);
    }
}
