إصلاح عرض صفحة الخطأ 500 على Hostinger

سبب الخطأ الظاهر في سجل PHP:
View [errors.portal] not found

ارفع الملفات الثلاثة الموجودة داخل مجلد resources/views/ إلى نفس المسارات في مشروعك على Hostinger:

public_html/wijha/resources/views/errors/portal.blade.php
public_html/wijha/resources/views/site/errors/request.blade.php
public_html/wijha/resources/views/admin/errors/request.blade.php

طريقة التطبيق:
1) من File Manager افتح public_html/wijha.
2) ارفع محتويات الحزمة مع الحفاظ على مسارات المجلدات (Merge)، ولا تحذف أو تستبدل بقية ملفات المشروع.
3) افتح الموقع مجددًا.

ملاحظة: هذا يصلح الملف الناقص الذي تسبب في فشل عرض صفحة الخطأ. قد يظهر بعده الخطأ الأصلي بصفحة خطأ واضحة أو يسجل في storage/logs/laravel.log؛ أرسل تفاصيله إذا استمر HTTP 500.
