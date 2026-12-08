{{-- @preserve-markup --}}
<form method="post" class="status-form" action="{{ route('admin.action.booking', request()->query()) }}">{!! $adminTokenForm("booking") !!}
    <input type="hidden" name="id" value="{!! (int) $b["id"] !!}">
    <select name="status">
