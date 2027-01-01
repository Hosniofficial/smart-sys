<?php

declare(strict_types=1);

namespace App\Services\Eta;

final class EtaTaxTypeRegistry
{
    private const SUBTYPES = [
        'T1' => [
            'V001' => 'V001',
            'V002' => 'V002',
            'V003' => 'V003',
            'V004' => 'V004',
            'V005' => 'V005',
            'V006' => 'V006',
            'V007' => 'V007',
            'V008' => 'V008',
            'V009' => 'V009',
            'V010' => 'V010',
        ],
        'T2' => ['TBL01' => 'Tbl01'],
        'T3' => ['TBL02' => 'Tbl02'],
        'T4' => [
            'W001' => 'W001',
            'W002' => 'W002',
            'W003' => 'W003',
            'W004' => 'W004',
            'W005' => 'W005',
            'W006' => 'W006',
            'W007' => 'W007',
            'W008' => 'W008',
            'W009' => 'W009',
            'W010' => 'W010',
            'W011' => 'W011',
            'W012' => 'W012',
            'W013' => 'W013',
            'W014' => 'W014',
            'W015' => 'W015',
            'W016' => 'W016',
        ],
        'T5' => ['ST01' => 'ST01'],
        'T6' => ['ST02' => 'ST02'],
        'T7' => ['ENT01' => 'Ent01', 'ENT02' => 'Ent02'],
        'T8' => ['RD01' => 'RD01', 'RD02' => 'RD02'],
        'T9' => ['SC01' => 'SC01', 'SC02' => 'SC02'],
        'T10' => ['MN01' => 'Mn01', 'MN02' => 'Mn02'],
        'T11' => ['MI01' => 'MI01', 'MI02' => 'MI02'],
        'T12' => ['OF01' => 'OF01', 'OF02' => 'OF02'],
        'T13' => ['ST03' => 'ST03'],
        'T14' => ['ST04' => 'ST04'],
        'T15' => ['ENT03' => 'Ent03', 'ENT04' => 'Ent04'],
        'T16' => ['RD03' => 'RD03', 'RD04' => 'RD04'],
        'T17' => ['SC03' => 'SC03', 'SC04' => 'SC04'],
        'T18' => ['MN03' => 'Mn03', 'MN04' => 'Mn04'],
        'T19' => ['MI03' => 'MI03', 'MI04' => 'MI04'],
        'T20' => ['OF03' => 'OF03', 'OF04' => 'OF04'],
    ];

    public static function canonicalSubtype(string $taxType, string $subtype): ?string
    {
        $type = strtoupper(trim($taxType));
        $subtypeCode = strtoupper(trim($subtype));

        return self::SUBTYPES[$type][$subtypeCode] ?? null;
    }
}
