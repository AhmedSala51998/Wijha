{{-- @preserve-markup --}}
<form class="accounting-chart-parent-filter" method="get" action="/admin/accounting">
    <input type="hidden" name="view" value="accounts">
    <input type="hidden" name="chart_level" value="{!! $level !!}">
    <label>الحساب الأب · المستوى {!! $level - 1 !!}
        <select name="chart_parent" onchange="this.form.submit()">
