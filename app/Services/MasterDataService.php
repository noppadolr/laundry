<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MasterDataService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Create or edit a machine, ward, cart or shift, and audit the change.
     *
     * @template TModel of Machine|OrgUnit|Cart|Shift
     *
     * @param  TModel  $record
     * @param  array<string, mixed>  $attributes
     * @return TModel
     */
    public function save(Machine|OrgUnit|Cart|Shift $record, array $attributes, User $actor): Machine|OrgUnit|Cart|Shift
    {
        return DB::transaction(function () use ($record, $attributes, $actor) {
            $action = $record->getMorphClass().($record->exists ? '.updated' : '.created');
            $record->fill($attributes);
            $this->audit->save($actor, $record, $action);

            return $record;
        });
    }

    /**
     * Import wards from a CSV file with the columns code and name. Existing codes are left unchanged.
     *
     * Either every row is accepted or nothing is imported.
     *
     * @return array{created: int, skipped: int}
     */
    public function importOrgUnits(string $contents, User $actor): array
    {
        $rows = $this->parseOrgUnits($contents);

        return DB::transaction(function () use ($rows, $actor) {
            $existing = OrgUnit::query()->pluck('code')->flip();
            $new = array_filter($rows, fn (string $name, string|int $code) => ! $existing->has($code), ARRAY_FILTER_USE_BOTH);

            foreach ($new as $code => $name) {
                $this->save(new OrgUnit, ['code' => (string) $code, 'name' => $name, 'is_active' => true], $actor);
            }

            return ['created' => count($new), 'skipped' => count($rows) - count($new)];
        });
    }

    /**
     * @return array<array-key, string> Names keyed by code.
     */
    private function parseOrgUnits(string $contents): array
    {
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $converted = iconv('CP874', 'UTF-8//IGNORE', $contents);
            $contents = $converted === false ? '' : $converted;
        }

        $lines = preg_split('/\R/', trim(Str::chopStart($contents, "\u{FEFF}"))) ?: [];
        $header = array_map(fn (?string $cell) => Str::lower(trim((string) $cell)), str_getcsv((string) array_shift($lines), escape: ''));

        if ($header !== ['code', 'name']) {
            throw new BusinessRuleException('บรรทัดแรกของไฟล์ต้องเป็น code,name');
        }

        $rows = [];

        foreach ($lines as $index => $line) {
            if (trim($line, " \t,") === '') {
                continue;
            }

            $number = $index + 2;
            $cells = array_map(fn (?string $cell) => trim((string) $cell), str_getcsv($line, escape: ''));
            [$code, $name] = [$cells[0], $cells[1] ?? ''];

            if ($code === '' || $name === '' || mb_strlen($code) > 30 || mb_strlen($name) > 255) {
                throw new BusinessRuleException("บรรทัดที่ {$number}: ต้องมีรหัสไม่เกิน 30 ตัวอักษร และชื่อหอ");
            }

            if (isset($rows[$code])) {
                throw new BusinessRuleException("บรรทัดที่ {$number}: รหัส {$code} ซ้ำในไฟล์");
            }

            $rows[$code] = $name;
        }

        if ($rows === []) {
            throw new BusinessRuleException('ไม่พบรายชื่อหอในไฟล์');
        }

        return $rows;
    }
}
