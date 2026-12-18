<?php

namespace App\Services;

use App\Data\DashboardMetrics;
use App\Data\DashboardReport;
use App\Data\ExecutiveSummary;
use App\Enums\MachineStatus;
use App\Models\Machine;
use App\Support\Figure;

class ExecutiveSummaryService
{
    public const DAYS = 30;

    public function __construct(private DashboardService $dashboard) {}

    public function summary(): ExecutiveSummary
    {
        $from = today()->subDays(self::DAYS - 1)->toDateString();
        $to = today()->toDateString();
        $report = $this->dashboard->report($from, $to);
        $previous = $this->dashboard->report(
            today()->subDays(self::DAYS * 2 - 1)->toDateString(),
            today()->subDays(self::DAYS)->toDateString(),
        );
        $target = $report->total->productivityTarget() ?? $this->dashboard->targetOn($to);
        $downMachines = Machine::query()->where('status', MachineStatus::Down)->count();

        return new ExecutiveSummary(
            $from,
            $to,
            $report->total,
            $report->trend,
            $target,
            $this->soiledChange($report, $previous),
            Machine::query()->where('status', MachineStatus::Active)->count(),
            $downMachines,
            $this->attention($report, $target, $downMachines),
            $report->orgUnits,
        );
    }

    /**
     * Today is left out because it is not complete and would look like a drop.
     */
    private function soiledChange(DashboardReport $report, DashboardReport $previous): ?float
    {
        $completeDays = collect($report->days)
            ->except(today()->toDateString())
            ->filter(fn (DashboardMetrics $day) => $day->soiledKg > 0);
        $before = $previous->total->averageSoiledPerDay();

        if ($completeDays->isEmpty() || $before === null) {
            return null;
        }

        return ($completeDays->avg('soiledKg') - $before) / $before;
    }

    /**
     * @return array<int, string>
     */
    private function attention(DashboardReport $report, float $target, int $downMachines): array
    {
        $total = $report->total;
        $failedWashes = $total->finishedWashes - $total->passedWashes;
        $daysWithoutAttendance = count($report->daysWithoutAttendance);

        return array_keys(array_filter([
            "มีรอบซักที่ไม่ผ่านเกณฑ์ {$failedWashes} รอบ จาก {$total->finishedWashes} รอบ" => $failedWashes > 0,
            'ผลผลิต '.Figure::number($total->productivity()).' กก./ชม.คน ต่ำกว่าเป้าหมาย '.Figure::number($target) => $total->productivity() !== null && $total->productivity() < $target,
            'เวลาอบเฉลี่ย '.Figure::number($total->averageDryMinutes()).' นาที เกินค่าที่ตั้งไว้ '.Figure::number($total->averageDryLimit(), 0).' นาที' => $total->isDryingTooLong(),
            "มีเครื่องเสียหรือหยุดใช้ {$downMachines} เครื่อง" => $downMachines > 0,
            "มีผ้าแต่ไม่มีการลงเวร {$daysWithoutAttendance} วัน ตัวเลขผลผลิตจึงอาจไม่ครบถ้วน" => $daysWithoutAttendance > 0,
        ]));
    }
}
