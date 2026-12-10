<?php

namespace App\Enums;

enum StatusNota: string
{
    case Processando = 'processando';
    case Autorizada = 'autorizada';
    case Rejeitada = 'rejeitada';
    case Cancelada = 'cancelada';

    public function descricao(): string
    {
        return match ($this) {
            self::Processando => 'Processando',
            self::Autorizada => 'Autorizada',
            self::Rejeitada => 'Rejeitada',
            self::Cancelada => 'Cancelada',
        };
    }

    /** Somente notas que chegaram a ser autorizadas possuem documento (PDF/XML). */
    public function possuiDocumento(): bool
    {
        return in_array($this, [self::Autorizada, self::Cancelada], true);
    }
}
