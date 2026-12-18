@use('App\Enums\MachineType')
@use('App\Support\Figure')

<div class="space-y-8">
    <x-page-heading title="Dashboard">
        <x-date-range />
        @if ($canExport)
            <flux:button :href="route('dashboard.export', ['from' => $from, 'to' => $to])" icon="arrow-down-tray">ส่งออก CSV</flux:button>
        @endif
    </x-page-heading>

    @if ($report->daysWithoutAttendance)
        <flux:callout variant="warning" icon="exclamation-triangle" heading="ผลผลิตไม่ครบถ้วน" :text="'มีผ้าแต่ไม่มีการลงเวร '.count($report->daysWithoutAttendance).' วัน: '.collect($report->daysWithoutAttendance)->take(10)->map(fn ($date) => \App\Support\ThaiDate::date($date))->join(', ')" />
    @endif

    @if ($total->isDryingTooLong())
        <flux:callout variant="warning" icon="clock" heading="เวลาอบเฉลี่ยเกินค่าที่ตั้งไว้" :text="'เฉลี่ย '.Figure::number($total->averageDryMinutes()).' นาที ค่าที่ตั้งไว้ '.Figure::number($total->averageDryLimit(), 0).' นาที'" />
    @endif

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="ผ้าเปื้อน" :value="Figure::number($total->soiledKg)" unit="กก." :note="'เฉลี่ยวันที่มีข้อมูล '.Figure::number($total->averageSoiledPerDay()).' กก./วัน'" />
        <x-stat label="ผ้าแห้ง" :value="Figure::number($total->dryKg)" unit="กก." :note="'เฉลี่ยวันที่มีข้อมูล '.Figure::number($total->averageDryPerDay()).' กก./วัน'" />
        <x-stat label="อัตราแห้งต่อเปื้อน" :value="Figure::percent($total->dryRatio())" />
        <x-stat label="ผลผลิต" :value="Figure::number($total->productivity())" unit="กก./ชม.คน" :note="'เป้าหมาย '.Figure::number($target).' จาก '.Figure::number($total->hours).' ชั่วโมงงาน'" :warning="$total->productivity() !== null && $total->productivity() < $target" />
        <x-stat label="อัตราผ่าน" :value="Figure::percent($total->passRate())" :note="'ผ่าน '.$total->passedWashes.' จาก '.$total->finishedWashes.' รอบ'" />
        <x-stat label="อัตราซักซ้ำ" :value="Figure::percent($total->rewashRate())" note="คิดจากน้ำหนักซักทั้งหมด" />
        <x-stat label="เวลาซักเฉลี่ย" :value="Figure::number($total->averageWashMinutes())" unit="นาที" />
        <x-stat label="เวลาอบเฉลี่ย" :value="Figure::number($total->averageDryMinutes())" unit="นาที" :warning="$total->isDryingTooLong()" />
        <x-stat label="รอบที่ใช้น้ำหนักค่าเริ่มต้น" :value="Figure::percent($total->defaultWeightRate())" note="ยิ่งต่ำ ตัวเลขน้ำหนักซักยิ่งเชื่อถือได้" />
        <x-machine-stat :type="MachineType::Washer" :availability="$report->washers" />
        <x-machine-stat :type="MachineType::Dryer" :availability="$report->dryers" />
        <x-stat label="รายการรอตรวจ" :value="$report->openReviews" unit="รายการ" note="ทั้งหมด ณ ตอนนี้" :warning="$report->openReviews > 0" />
    </section>

    <x-linen-trend :trend="$report->trend" :total="$total" wire:key="trend-{{ $from }}-{{ $to }}" />

    <x-linen-by-org-unit :org-units="$report->orgUnits" />

    <section class="space-y-4">
        <flux:heading size="lg">รายเครื่อง</flux:heading>
        <flux:table>
            <flux:table.columns>
                <flux:table.column>เครื่อง</flux:table.column>
                <flux:table.column align="end">จำนวนรอบ</flux:table.column>
                <flux:table.column align="end">น้ำหนักเฉลี่ย (กก.)</flux:table.column>
                <flux:table.column align="end">% พิกัด</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($report->machines as $machine)
                    <flux:table.row wire:key="machine-{{ $machine['code'] }}">
                        <flux:table.cell>{{ $machine['name'] }}</flux:table.cell>
                        <flux:table.cell align="end">{{ $machine['loads'] }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::number($machine['average_kg']) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::percent($machine['capacity_pct']) }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </section>

    <section class="space-y-4">
        <flux:heading size="lg">รายวัน</flux:heading>
        <flux:table :paginate="$days">
            <flux:table.columns>
                @foreach (['ผ้าเปื้อน', 'ผ้าแห้ง', 'แห้ง/เปื้อน', 'ชม.งาน', 'ผลผลิต', 'รอบซัก', 'ผ่าน'] as $column)
                    @if ($loop->first)
                        <flux:table.column>วันที่</flux:table.column>
                    @endif
                    <flux:table.column align="end">{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($days as $date => $day)
                    <flux:table.row wire:key="day-{{ $date }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::date($date) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::number($day->soiledKg) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::number($day->dryKg) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::percent($day->dryRatio()) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::number($day->hours) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::number($day->productivity()) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ $day->finishedWashes }}</flux:table.cell>
                        <flux:table.cell align="end">{{ Figure::percent($day->passRate()) }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        <x-per-page />
    </section>
</div>
