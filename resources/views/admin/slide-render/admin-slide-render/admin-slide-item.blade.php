{{-- @preserve-markup --}}
<article class="admin-slide-item">
    <div class="admin-slide-copy">
        <span class="admin-slide-number">{!! str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) !!}
        </span>
        <div>
            <strong><span data-admin-content>{{ $slide[1] . " " . $slide[2] }}</span>
                <small><span data-admin-content>{{ $slide[0] }}</span>
                </small>
            </div>
        </div>
        <div class="admin-slide-actions">
            <a class="btn secondary" 
                href="/admin/slides?slide_lang={!! $lang !!}&amp;slide_index={!! $i !!}">تعديل
            </a>
            <form method="post" action="{{ route('admin.action.slide', request()->query()) }}">{!! $adminToolsService->adminTokenForm("slide") !!}
                <input type="hidden" name="slide_lang" value="{!! $lang !!}">
                <input type="hidden" name="slide_index" value="{!! $i !!}">
                <button class="btn secondary" name="operation" value="up">تحريك لأعلى
                </button>
                <button class="btn secondary" name="operation" value="remove">حذف
                </button>
            </form>
        </div>
    </article>
