{{-- @preserve-markup --}}
@if(!$popular)
    <p class="admin-popular-empty">لا توجد حجوزات لعرض ترتيب العروض بعد.
    </p>
@endif()
</div>
</section>
@if($tab === "reports")
    <p>
        <a class="btn" 
            href="{{ $siteContextService->url("/admin/dashboard", array_merge($input->query(), ["tab" => "reports", 
            "export" => 1])) }}">تنزيل ملف Excel (XLSX)
        </a>
    </p>
@endif()
