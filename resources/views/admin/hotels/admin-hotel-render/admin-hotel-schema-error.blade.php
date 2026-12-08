{{-- @preserve-markup --}}
<section class="admin-hotel-schema-error" role="alert">
    <span class="admin-hotel-schema-icon" aria-hidden="true">!
    </span>
    <div>
        <span class="eyebrow dark">{{ $english ? 'Database setup' : 'إعداد قاعدة البيانات' }}
        </span>
        <h2>{{ $english ? 'Hotels and rooms are not ready yet' : 'قسم الفنادق والغرف غير جاهز بعد' }}
        </h2>
        <p>{{ $english ? 'The hotel tables or some columns are missing. Import ' : 'جداول الفنادق أو بعض أعمدتها غير مكتملة. استورد ملف ' }}
            <code>database/migrate_hotels.sql
            </code> {{ $english ? 'into the current Wijha database, then reload the page.' : 'على قاعدة وجهة الحالية، ثم أعد تحميل الصفحة.' }}
        </p>
        <a class="btn secondary" href="/admin/hotels">{{ $english ? 'Try again' : 'إعادة المحاولة' }}
        </a>
    </div>
</section>
