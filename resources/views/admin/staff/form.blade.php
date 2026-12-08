<section class="box admin-staff-editor">
    <div class="admin-staff-editor-heading">
        <span class="admin-staff-editor-icon">{!! $adminToolsService->adminIcon('staff') !!}
        </span>
        <div>
            <h2>{!! $edit ? 'تعديل حساب الموظف' : 'إضافة موظف للإدارة' !!}
            </h2>
            <p>أنشئ حسابًا بصلاحيات محددة لحماية مهام الإدارة.
            </p>
        </div>
    </div>
    <form method="post" action="{{ route('admin.action.staff', request()->query()) }}">{!! $adminToolsService->adminTokenForm("staff") !!}
        <input type="hidden" name="id" value="{{ $edit["id"] ?? 0 }}">
        <div class="form-grid">
            <label>الاسم
                <input name="name" required value="{{ $edit["name"] ?? "" }}">
            </label>
            <label>البريد
                <input type="email" name="email" required value="{{ $edit["email"] ?? "" }}">
            </label>
            <label>كلمة المرور {!! $edit ? "(فارغة = بدون تغيير)" : "" !!}
                <input type="password" name="password" minlength="12" maxlength="72" 
                    autocomplete="new-password" {!! $edit ? "" : "required" !!}>
            </label>
            <label>{{ $english ? 'Role' : 'الدور' }}
                <select name="role_id" required @disabled(! $canAssign)>
                    <option value="">{{ $english ? 'Select a role' : 'اختر الدور' }}</option>
                    @foreach($choices as $id => $label)
                        <option value="{{ $id }}" @selected($selected == $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="checkline">
                <input type="checkbox" name="active" @checked($edit->active ?? true)> نشط
            </label>
        </div>
        <button class="btn">حفظ الموظف</button>
    </form>
</section>
