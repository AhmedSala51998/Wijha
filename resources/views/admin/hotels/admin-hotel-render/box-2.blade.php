{{-- @preserve-markup --}}
<div class="box">
    <h2>{{ $english ? 'Hotel details and photos' : 'معلومات الفندق وصوره' }}
    </h2>
    <form method="post" action="{{ route('admin.action.hotel', request()->query()) }}">{!! $adminToolsService->adminTokenForm("hotel") !!}
        <input type="hidden" name="hotel_action" value="property">
        <input type="hidden" name="offer_id" value="{!! $id !!}">
        <div class="form-grid">
