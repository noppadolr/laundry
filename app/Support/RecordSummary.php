<?php

namespace App\Support;

use App\Models\DryLoad;
use App\Models\SoiledReceipt;
use App\Models\WashLoad;

class RecordSummary
{
    /**
     * Relations that a summary reads, for use with morphWith().
     */
    public const RELATIONS = [
        SoiledReceipt::class => ['orgUnit'],
        WashLoad::class => ['machine'],
        DryLoad::class => ['machine'],
    ];

    public static function describe(SoiledReceipt|WashLoad|DryLoad $record): string
    {
        return match (true) {
            $record instanceof SoiledReceipt => "รับผ้า {$record->orgUnit->name} {$record->net_kg} กก. "
                .$record->received_at->format('d/m/Y H:i'),
            $record instanceof WashLoad => "ซัก {$record->machine->code} {$record->load_kg} กก. "
                .$record->started_at->format('d/m/Y H:i'),
            default => "อบ {$record->machine->code} ".($record->dry_kg === null ? '' : "{$record->dry_kg} กก. ")
                .$record->started_at->format('d/m/Y H:i'),
        };
    }
}
