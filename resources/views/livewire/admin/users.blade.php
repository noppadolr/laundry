<div class="space-y-6">
    <x-page-heading title="ผู้ใช้" description="ปิดใช้งานแทนการลบ เพื่อรักษาประวัติ">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="ค้นหาชื่อ" aria-label="ค้นหาชื่อ" />
        <flux:button wire:click="add" variant="primary" icon="plus">เพิ่มผู้ใช้</flux:button>
    </x-page-heading>

    <flux:table :paginate="$users">
        <flux:table.columns>
            @foreach (['ชื่อ', 'ชื่อผู้ใช้', 'บทบาท', 'สถานะ', ''] as $column)
                <flux:table.column>{{ $column }}</flux:table.column>
            @endforeach
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($users as $user)
                <flux:table.row wire:key="user-{{ $user->id }}">
                    <flux:table.cell>{{ $user->name }}</flux:table.cell>
                    <flux:table.cell>{{ $user->username }}</flux:table.cell>
                    <flux:table.cell>{{ $user->role->label() }}{{ $user->orgUnit ? ': '.$user->orgUnit->name : '' }}</flux:table.cell>
                    <flux:table.cell><flux:badge :color="$user->is_active ? 'green' : 'zinc'">{{ $user->is_active ? 'ใช้งาน' : 'ปิดใช้งาน' }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button wire:click="edit({{ $user->id }})" size="sm">แก้ไข</flux:button>
                        <flux:button wire:click="confirmPasswordReset({{ $user->id }})" size="sm">ตั้งรหัสใหม่</flux:button>
                        <flux:button wire:click="confirmActivation({{ $user->id }})" size="sm">{{ $user->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}</flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ $userId ? 'แก้ไขผู้ใช้' : 'เพิ่มผู้ใช้' }}</flux:heading>
            <flux:input wire:model="name" label="ชื่อ-สกุล" />
            <flux:input wire:model="username" label="ชื่อผู้ใช้" autocapitalize="none" autocomplete="off" />
            <flux:select wire:model.live="role" label="บทบาท">
                <option value="">เลือกบทบาท</option>
                @foreach (\App\Enums\UserRole::cases() as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </flux:select>
            @if ($role === \App\Enums\UserRole::Ward->value)
                <flux:select wire:model="orgUnitId" label="หอผู้ป่วย">
                    <option value="">เลือกหอผู้ป่วย</option>
                    @foreach ($orgUnits as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->code }} {{ $unit->name }}</option>
                    @endforeach
                </flux:select>
            @endif
            @unless ($userId)
                <flux:input wire:model="password" label="รหัสผ่านชั่วคราว" type="password" viewable autocomplete="new-password" />
            @endunless
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <flux:modal wire:model="showPassword" class="w-full max-w-md">
        <form wire:submit="resetUserPassword" class="space-y-5">
            <flux:heading size="xl">ตั้งรหัสผ่านชั่วคราวให้ {{ $selected?->name }}</flux:heading>
            <flux:input wire:model="password" label="รหัสผ่านชั่วคราว" type="password" viewable autocomplete="new-password" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">ตั้งรหัสผ่าน</flux:button>
        </form>
    </flux:modal>

    <flux:modal wire:model="showActivation" class="w-full max-w-md">
        <div class="space-y-5">
            <flux:heading size="xl">{{ $selected?->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $selected?->name }}</flux:heading>
            <flux:text>{{ $selected?->is_active ? 'ผู้ใช้จะถูกออกจากระบบทันทีและเข้าใช้ไม่ได้ ประวัติเดิมยังอยู่ครบ' : 'ผู้ใช้จะกลับมาเข้าใช้ได้ด้วยรหัสผ่านเดิม' }}</flux:text>
            <flux:button wire:click="toggleActivation" :variant="$selected?->is_active ? 'danger' : 'primary'" class="h-12! w-full">ยืนยัน</flux:button>
        </div>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
