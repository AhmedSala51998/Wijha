{{-- @preserve-markup --}}
<section class="box admin-faq-editor">
    <div class="admin-faq-heading">
        <span class="admin-faq-icon">{!! $adminToolsService->adminIcon("faq") !!}
        </span>
        <div>
            <span class="eyebrow dark">محتوى الموقع
            </span>
            <h2>{!! $edit ? "تعديل سؤال شائع" : "إضافة سؤال شائع" !!}
            </h2>
            <p>أضف السؤال والإجابة بالعربية والإنجليزية لعرضها للزوار.
            </p>
        </div>
        <span class="admin-faq-count">{!! count($rows) !!} سؤال
        </span>
    </div>
    <form method="post" class="admin-faq-form" action="{{ route('admin.action.faq', request()->query()) }}">{!! $adminToolsService->adminTokenForm("faq") !!}
        <input type="hidden" name="faq_index" value="{!! $index !!}">
        <div class="form-grid">
