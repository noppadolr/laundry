@props(['type', 'availability'])

<x-stat :label="$type->label().'ที่พร้อมใช้'" :value="$availability->active" unit="เครื่อง" :note="'เสียหรือหยุดใช้ '.$availability->down.' เครื่อง'" :warning="$availability->down > 0" />
