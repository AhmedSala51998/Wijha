{{-- @preserve-markup --}}
</div>
<button class="btn admin-faq-save">{!! $edit ? "حفظ التعديل" : "إضافة سؤال" !!}
</button>
</form>
</section>
<section class="box admin-faq-list">
    <div class="admin-faq-list-heading">
        <div>
            <h2>الأسئلة الحالية
            </h2>
            <p>رتّب الأسئلة وعدّل المحتوى أو احذف ما لم تعد بحاجة إليه.
            </p>
        </div>
        <span class="admin-faq-list-count">{!! count($rows) !!} عناصر
        </span>
    </div>
    <div class="admin-faq-items">
