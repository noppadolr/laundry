<?php

namespace App\Http\Controllers;

use App\Data\DashboardMetrics;
use App\Livewire\Dashboard;
use App\Services\DashboardService;
use App\Support\Figure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportDashboardController extends Controller
{
    /**
     * Download the dashboard of a range as CSV. The byte order mark lets Excel read the Thai text.
     */
    public function __invoke(Request $request, DashboardService $dashboard): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        abort_if(Carbon::parse($validated['from'])->diffInDays($validated['to']) >= Dashboard::MAX_DAYS, 422, 'เลือกช่วงได้ไม่เกิน 1 ปี');

        $report = $dashboard->report($validated['from'], $validated['to']);

        return response()->streamDownload(function () use ($report) {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            fwrite($file, "\xEF\xBB\xBF");
            $write = fn (array $row) => fputcsv($file, $row, escape: '');

            $write([
                'วันที่', 'ผ้าเปื้อน (กก.)', 'ผ้าทั่วไป (กก.)', 'ผ้าติดเชื้อ (กก.)', 'ผ้าแห้ง (กก.)', 'แห้งต่อเปื้อน', 'ชั่วโมงงาน', 'ผลผลิต (กก./ชม.คน)', 'เป้าหมาย (กก./ชม.คน)',
                'รอบซักที่จบ', 'อัตราผ่าน', 'อัตราซักซ้ำ', 'เวลาซักเฉลี่ย (นาที)', 'เวลาอบเฉลี่ย (นาที)', 'ใช้น้ำหนักค่าเริ่มต้น', 'หมายเหตุ',
            ]);

            foreach ($report->days as $date => $metrics) {
                $note = in_array($date, $report->daysWithoutAttendance, true) ? 'ไม่มีการลงเวร ผลผลิตไม่ครบถ้วน' : '';
                $write([$date, ...$this->columns($metrics), $note]);
            }

            $write(['รวม', ...$this->columns($report->total), '']);
            $write([]);
            $write(['รหัสหอผู้ป่วย', 'หอผู้ป่วย', 'ผ้าทั่วไป (กก.)', 'ผ้าติดเชื้อ (กก.)', 'รวม (กก.)', 'สัดส่วน']);

            foreach ($report->orgUnits as $unit) {
                $write([
                    $unit['code'], $unit['name'], $this->plain($unit['general']), $this->plain($unit['infectious']),
                    $this->plain($unit['total']), Figure::percent($unit['share']),
                ]);
            }

            $write([]);
            $write(['เครื่อง', 'ประเภท', 'จำนวนรอบ', 'น้ำหนักเฉลี่ย (กก.)', '% พิกัด']);

            foreach ($report->machines as $machine) {
                $write([
                    $machine['code'], $machine['type'], $machine['loads'],
                    $this->plain($machine['average_kg']), Figure::percent($machine['capacity_pct']),
                ]);
            }

            fclose($file);
        }, "laundry-{$validated['from']}-{$validated['to']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<int, string|int>
     */
    private function columns(DashboardMetrics $metrics): array
    {
        return [
            $this->plain($metrics->soiledKg),
            $this->plain($metrics->generalKg),
            $this->plain($metrics->infectiousKg),
            $this->plain($metrics->dryKg),
            Figure::percent($metrics->dryRatio()),
            $this->plain($metrics->hours),
            $this->plain($metrics->productivity()),
            $this->plain($metrics->productivityTarget()),
            $metrics->finishedWashes,
            Figure::percent($metrics->passRate()),
            Figure::percent($metrics->rewashRate()),
            $this->plain($metrics->averageWashMinutes()),
            $this->plain($metrics->averageDryMinutes()),
            Figure::percent($metrics->defaultWeightRate()),
        ];
    }

    /**
     * Format without thousands separators, so that a spreadsheet reads a number.
     */
    private function plain(?float $value): string
    {
        return $value === null ? '-' : number_format($value, 2, '.', '');
    }
}
