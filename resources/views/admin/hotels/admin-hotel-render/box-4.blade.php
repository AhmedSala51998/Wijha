{{-- @preserve-markup --}}
</div>
<div class="box">
    <h2>{{ $english ? 'Rates and inventory by date' : 'سعر ومخزون يوم محدد' }}
    </h2>
    <form method="post" action="{{ route('admin.action.hotel', request()->query()) }}">{!! $adminToolsService->adminTokenForm("hotel") !!}
        <input type="hidden" name="hotel_action" value="date">
        <input type="hidden" name="offer_id" value="{!! $id !!}">
        <div class="form-grid">
            <label>{{ $english ? 'Room type' : 'نوع الغرفة' }}
                <select name="room_id">
