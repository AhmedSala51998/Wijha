{{-- @preserve-markup --}}
<div class="box admin-slide-editor">
    <div class="admin-slide-editor-heading">
        <div>
            <span class="eyebrow dark">محتوى الصفحة الرئيسية
            </span>
            <h2>إدارة شرائح الواجهة
            </h2>
            <p>أضف الشرائح ورتبها وعدّل محتواها للغتين.
            </p>
        </div>
        <span class="admin-slide-editor-mark">{!! $adminToolsService->adminIcon('slides') !!}
        </span>
    </div>
    <nav class="admin-slide-language" aria-label="لغة الشريحة">
        <a class="{!! $lang === 'ar' ? 'active' : '' !!}" 
            href="/admin/slides?slide_lang=ar">العربية
        </a>
        <a class="{!! $lang === 'en' ? 'active' : '' !!}" 
            href="/admin/slides?slide_lang=en">English
        </a>
    </nav>
    <form method="post" class="admin-slide-form" action="{{ route('admin.action.slide', request()->query()) }}">{!! $adminToolsService->adminTokenForm("slide") !!}
        <input type="hidden" name="slide_lang" value="{!! $lang !!}">
        <input type="hidden" name="slide_index" value="{!! $index !!}">
        <div class="form-grid">
