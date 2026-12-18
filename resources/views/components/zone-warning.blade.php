@props(['issue' => null])

@if ($issue)
    <flux:callout variant="warning" icon="exclamation-triangle" :heading="$issue->label()" text="บันทึกงานได้ตามปกติ แต่รายการจะถูกส่งให้หัวหน้างานตรวจ" />
@endif
