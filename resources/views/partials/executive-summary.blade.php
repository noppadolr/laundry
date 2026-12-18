@use('App\Enums\MachineType')
@use('App\Support\Figure')
@use('App\Support\ThaiDate')

@php
    $total = $summary->total;
    $change = $summary->soiledChange;
    $changeNote = match (true) {
        $change === null => 'ยังไม่มีช่วงก่อนหน้าให้เทียบ',
        abs($change) < 0.0005 => 'เฉลี่ยต่อวันเท่ากับ 30 วันก่อนหน้า',
        default => 'เฉลี่ยต่อวัน'.($change > 0 ? 'เพิ่มขึ้น ' : 'ลดลง ').Figure::percent(abs($change)).' จาก 30 วันก่อนหน้า',
    };
@endphp

<div class="space-y-2">
    <h1 class="text-2xl font-bold sm:text-3xl">ภาพรวมงานซักฟอก 30 วันล่าสุด</h1>
    <flux:text>{{ ThaiDate::date($summary->from) }} – {{ ThaiDate::date($summary->to) }} · ข้อมูล ณ {{ now()->format('H:i') }} น.</flux:text>
</div>

@if ($summary->attention)
    <flux:callout variant="warning" icon="exclamation-triangle" heading="เรื่องที่ต้องติดตาม">
        <flux:callout.text>
            <ul class="list-disc space-y-1 ps-5">
                @foreach ($summary->attention as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </flux:callout.text>
    </flux:callout>
@elseif ($total->hasLinen())
    <flux:callout variant="success" icon="check-circle" heading="ไม่มีเรื่องที่ต้องติดตามในช่วงนี้" />
@else
    <flux:callout icon="information-circle" heading="ยังไม่มีการบันทึกข้อมูลในช่วงนี้" />
@endif

<section class="space-y-4">
    <flux:heading size="lg" level="2">ข้อมูลที่ต้องทราบ</flux:heading>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="ผ้าเปื้อนที่รับเข้า" :value="Figure::number($total->soiledKg, 0)" unit="กก." :note="$changeNote" />
        <x-stat label="สัดส่วนผ้าติดเชื้อ" :value="Figure::percent($summary->infectiousShare())" :note="Figure::number($total->infectiousKg, 0).' กก. ของผ้าเปื้อนทั้งหมด'" />
        <x-stat label="รอบซักที่ผ่านเกณฑ์" :value="Figure::percent($total->passRate())" :note="'ผ่าน '.number_format($total->passedWashes).' จาก '.number_format($total->finishedWashes).' รอบ'" :warning="$total->passedWashes < $total->finishedWashes" />
        <x-stat label="ผลผลิต" :value="Figure::number($total->productivity())" unit="กก./ชม.คน" :note="'เป้าหมาย '.Figure::number($summary->productivityTarget)" :warning="$summary->isBelowProductivityTarget()" />
    </div>
</section>

<section class="space-y-6">
    <flux:heading size="lg" level="2">ข้อมูลที่ควรทราบ</flux:heading>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-machine-stat :type="MachineType::Washer" :availability="$summary->washers" />
        <x-machine-stat :type="MachineType::Dryer" :availability="$summary->dryers" />
        <x-stat label="อัตราซักซ้ำ" :value="Figure::percent($total->rewashRate())" note="คิดจากน้ำหนักซักทั้งหมด" />
        <x-stat label="ผ้าแห้งที่ได้" :value="Figure::number($total->dryKg, 0)" unit="กก." :note="'คิดเป็น '.Figure::percent($total->dryRatio()).' ของผ้าเปื้อน'" />
        <x-stat label="เวลาซักเฉลี่ย" :value="Figure::number($total->averageWashMinutes())" unit="นาที" />
        <x-stat label="เวลาอบเฉลี่ย" :value="Figure::number($total->averageDryMinutes())" unit="นาที" :warning="$total->isDryingTooLong()" />
    </div>
    <x-linen-by-org-unit :org-units="$summary->orgUnits" class="rounded-xl border border-zinc-200 p-4 sm:p-6 dark:border-zinc-700" />
    <x-linen-trend :trend="$summary->trend" :total="$total" class="rounded-xl border border-zinc-200 p-4 sm:p-6 dark:border-zinc-700" />
</section>

<flux:text>เข้าสู่ระบบเพื่อดูข้อมูลรายเครื่อง รายวัน และเลือกช่วงวันที่เอง</flux:text>
