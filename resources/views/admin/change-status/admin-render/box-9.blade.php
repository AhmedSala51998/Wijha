{{-- @preserve-markup --}}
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
        <span class="admin-staff-count">{!! count($staffRows) !!} موظف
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
