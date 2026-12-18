<x-layouts::auth title="ไม่มีสิทธิ์">
    <div class="space-y-6 text-center">
        <flux:icon.lock-closed class="mx-auto size-16 text-zinc-400" />
        <div class="space-y-2">
            <flux:heading size="xl">ไม่มีสิทธิ์ใช้งานหน้านี้</flux:heading>
            <flux:text>บทบาทของคุณเปิดหรือบันทึกรายการนี้ไม่ได้ หากคิดว่าไม่ถูกต้อง กรุณาติดต่อผู้ดูแลระบบ</flux:text>
        </div>
        <flux:button variant="primary" :href="route('home')" class="h-12! w-full">กลับหน้าแรก</flux:button>
    </div>
</x-layouts::auth>
