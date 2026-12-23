<?php

namespace App\Support;

use App\Models\DryLoad;
use App\Models\LinenRequest;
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
        LinenRequest::class => ['orgUnit'],
    ];

    public static function describe(SoiledReceipt|WashLoad|DryLoad|LinenRequest $record): string
    {
        return match (true) {
            $record instanceof SoiledReceipt => "รับผ้า {$record->orgUnit->name} {$record->net_kg} กก. "
                .ThaiDate::dateTime($record->received_at),
            $record instanceof WashLoad => "ซัก {$record->machine->code} {$record->load_kg} กก. "
                .ThaiDate::dateTime($record->started_at),
            $record instanceof LinenRequest => "จ่ายผ้า {$record->orgUnit->name} {$record->issued_kg} กก. "
                .ThaiDate::dateTime($record->issued_at),
            default => "อบ {$record->machine->code} ".($record->dry_kg === null ? '' : "{$record->dry_kg} กก. ")
                .ThaiDate::dateTime($record->started_at),
        };
    }
}
