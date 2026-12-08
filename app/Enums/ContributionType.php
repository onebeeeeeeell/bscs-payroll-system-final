<?php

namespace App\Enums;

/*
 * LABEL: Contribution types
 * Purpose: Fixed na listahan ng government contributions. Parang employment
 * status dati: pili lang sa dropdown, hindi na ginagawa/ine-edit/dine-delete
 * ng user. Ang value ay ang mismong label, kaya ito na ang naka-save sa
 * contribution_rates.contribution_type at ang lumalabas sa payslip.
 */
enum ContributionType: string
{
    case Sss = 'SSS';
    case PhilHealth = 'PhilHealth';
    case PagIbig = 'Pag-IBIG';

    /**
     * Para sa dropdown ng rate form at sa validation.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}