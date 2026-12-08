{{-- @preserve-markup --}}
<article class="admin-audit-entry">
    <span class="admin-audit-entry-icon">{!! $adminToolsService->adminIcon("audit") !!}
    </span>
    <div class="admin-audit-entry-content">
        <div class="admin-audit-entry-top">
            <strong>{{ $r["actor"] }}
            </strong>
            <span>{{ $r["action"] }} · {{ $r["target"] }}
            </span>
        </div>
        <p>{{ $r["details"] }}
        </p>
    </div>
    <time datetime="{{ $r["created_at"] }}">{{ $r["created_at"] }}
    </time>
</article>
