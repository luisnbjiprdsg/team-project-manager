<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Agendado = 'agendado';
    case EnProceso = 'en_proceso';
    case Finalizado = 'finalizado';

    public function label(): string
    {
        return match ($this) {
            self::Agendado => 'Agendado',
            self::EnProceso => 'En proceso',
            self::Finalizado => 'Finalizado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Agendado => 'bg-gray-100 text-gray-700',
            self::EnProceso => 'bg-blue-100 text-blue-700',
            self::Finalizado => 'bg-green-100 text-green-700',
        };
    }
}