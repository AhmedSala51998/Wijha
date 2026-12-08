<section class="box admin-staff-directory">
    <div class="admin-staff-heading">
        <div>
            <span class="eyebrow dark">إدارة النظام
            </span>
            <h2>فريق الإدارة
            </h2>
            <p>ابحث عن الموظفين وصفِّ الحسابات حسب الدور والحالة.
            </p>
        </div>
        <span class="admin-staff-count">{!! count($cards) !!} موظف
        </span>
    </div>
    <form method="get" class="admin-filter admin-staff-filter" action="/admin/staff">
        <label>بحث عن موظف
            <input name="staff_q" value="{{ $staffQuery }}" placeholder="الاسم أو البريد الإلكتروني">
        </label>
        <label>{{ $english ? 'Role' : 'الدور' }}
            <select name="staff_role">
                <option value="">{{ $english ? 'All roles' : 'كل الأدوار' }}
                </option>
                @foreach($staffRoles as $id => $label)
                    <option value="{{ $id }}" @selected($staffRole === (string) $id)>{{ $label }}</option>
                @endforeach
</select>
</label>
<label>حالة الحساب
    <select name="staff_active">
        <option value="">كل الحالات
        </option>
        <option value="1" {!! $staffState === "1" ? 'selected' : '' !!}>نشط
        </option>
        <option value="0" {!! $staffState === "0" ? 'selected' : '' !!}>معطل
        </option>
    </select>
</label>
<button class="btn">بحث
</button>
<a class="btn secondary" href="/admin/staff">إعادة ضبط
</a>
</form>
<div class="admin-staff-grid">
    @forelse($cards as $card)
        @include('admin.change-status.admin-render.admin-staff-card', $card)
    @empty
        <div class="empty admin-staff-empty">لا توجد حسابات موظفين مطابقة للفلاتر.</div>
    @endforelse
</div>
</section>
