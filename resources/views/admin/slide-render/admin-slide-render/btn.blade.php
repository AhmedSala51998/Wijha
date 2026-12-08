{{-- @preserve-markup --}}
</div>
<button class="btn">{!! $edit ? "حفظ التعديل" : "إضافة شريحة" !!}
</button>
</form>
</div>
<section class="box admin-slide-list">
    <div class="admin-slide-list-heading">
        <div>
            <h2>الشرائح الحالية
            </h2>
            <p>{!! count($slides) !!} شرائح · اللغة: {!! $lang === 'ar' ? 'العربية' : 'English' !!}
            </p>
        </div>
    </div>
    <div class="admin-slide-items">
