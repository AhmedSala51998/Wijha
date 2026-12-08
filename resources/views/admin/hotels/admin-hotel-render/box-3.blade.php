{{-- @preserve-markup --}}
<div class="box">
    <h2>{{ $english ? ($edit ? 'Edit room' : 'Add room type') : ($edit ? 'تعديل الغرفة' : 'إضافة نوع غرفة') }}
    </h2>
    <form method="post" action="{{ route('admin.action.hotel', request()->query()) }}">{!! $adminToolsService->adminTokenForm("hotel") !!}
        <input type="hidden" name="hotel_action" value="room">
        <input type="hidden" name="offer_id" value="{!! $id !!}">
        <input type="hidden" name="room_id" value="{{ $edit["id"] ?? 0 }}">
        <div class="form-grid">
