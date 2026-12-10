<?php

namespace App\Enums;

enum RegimeTributario: string
{
    case Mei = 'mei';
    case SimplesNacional = 'simples_nacional';
    case LucroPresumido = 'lucro_presumido';
    case LucroReal = 'lucro_real';

    public function descricao(): string
    {
        return match ($this) {
            self::Mei => 'MEI',
            self::SimplesNacional => 'Simples Nacional',
            self::LucroPresumido => 'Lucro Presumido',
            self::LucroReal => 'Lucro Real',
        };
    }
}
