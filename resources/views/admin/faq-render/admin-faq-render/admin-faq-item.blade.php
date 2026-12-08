{{-- @preserve-markup --}}
<article class="admin-faq-item">
    <div class="admin-faq-question">
        <span class="admin-faq-number">{!! str_pad((string) ($i + 1), 2, "0", STR_PAD_LEFT) !!}
        </span>
        <div>
            <strong>{{ $row[0] }}
            </strong>
            <small>{{ $row[1] ?? "" }}
            </small>
        </div>
    </div>
    <p class="admin-faq-answer-preview">{{ $row[2] ?? "" }}
    </p>
    <form method="post" class="admin-faq-actions" action="{{ route('admin.action.faq', request()->query()) }}">{!! $adminToolsService->adminTokenForm("faq") !!}
        <input type="hidden" name="faq_index" value="{!! $i !!}">
        <a class="btn secondary" 
            href="/admin/faq?faq_index={!! $i !!}">{!! $adminToolsService->adminIcon("content") 
            !!}
            <span>تعديل
            </span>
        </a>
        <button class="btn secondary" name="operation" 
            value="up">{!! $adminToolsService->adminIcon("chevron") !!}
            <span>تحريك لأعلى
            </span>
        </button>
        <button class="btn secondary admin-faq-delete" name="operation" 
            value="remove">{!! $adminToolsService->adminIcon("trash") !!}
            <span>حذف
            </span>
        </button>
    </form>
</article>
