<div class="flex flex-col gap-6">
    <x-auth-header title="ตั้งรหัสผ่านใหม่" description="รหัสผ่านปัจจุบันเป็นรหัสชั่วคราว กรุณาตั้งรหัสของคุณเองก่อนใช้งาน" />

    <form wire:submit="save" class="flex flex-col gap-6">
        <flux:input wire:model="password" label="รหัสผ่านใหม่" type="password" required autofocus autocomplete="new-password" viewable />
        <flux:input wire:model="password_confirmation" label="ยืนยันรหัสผ่านใหม่" type="password" required autocomplete="new-password" viewable />
        <flux:button variant="primary" type="submit" class="w-full">บันทึกและเริ่มใช้งาน</flux:button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="text-center">
        @csrf
        <flux:button type="submit" variant="ghost">ออกจากระบบ</flux:button>
    </form>
</div>
