{{-- @preserve-markup --}}
<form method="get" class="admin-filter" action="/admin/{{ $tab }}">
    <label>بحث
        <input name="q" maxlength="150" value="{{ $input->query("q") ?? "" }}" 
            placeholder="الاسم أو البريد أو رقم الحجز">
    </label>
