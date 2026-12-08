{{-- @preserve-markup --}}
<section class="box accounting-migration-notice" role="alert">
    <h2>يلزم استكمال تحديث قاعدة البيانات
    </h2>
    <p>ملفات صفحات المحاسبة موجودة، لكن جداول هذا الجزء لم تُنشأ بعد. استورد ملف 
        <code>database/migrate_accounting_completion.sql
        </code> بعد ملفات التحديث المحاسبي السابقة، ثم أعد فتح الصفحة.
    </p>
    <p>الجداول غير الموجودة: 
        <code>{{ implode('، ', $missing) }}
        </code>
    </p>
    <p>الاستيراد لا يحذف البيانات. خذ نسخة احتياطية قبل تشغيل الترحيل.
    </p>
</section>
