{{-- @preserve-markup --}}
<div class="box">
    <h2>محتوى أول شريحة في الرئيسية
    </h2>
    <p>اترك الحقل فارغًا للعودة للنص الأصلي.
    </p>
    <form method="post" action="{{ route('admin.action.content', request()->query()) }}">{!! $adminToolsService->adminTokenForm("content") !!}
        <div class="form-grid">
