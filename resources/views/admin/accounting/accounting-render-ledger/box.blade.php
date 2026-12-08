{{-- @preserve-markup --}}
<div class="box">
    <div class="accounting-box-heading">
        <div>
            <h2>دفتر الأستاذ العام
            </h2>
            <p>اختر حسابًا لمراجعة رصيده وحركته التفصيلية.
            </p>
        </div>
    </div>
    <form method="get" class="accounting-ledger-filter" action="/admin/accounting">
        <input type="hidden" name="view" value="ledger">
        <input type="hidden" name="from" value="{{ $from }}">
        <input type="hidden" name="to" value="{{ $to }}">
        <label>الحساب
            <select name="account_id">
                <option value="0">اختر الحساب
                </option>
