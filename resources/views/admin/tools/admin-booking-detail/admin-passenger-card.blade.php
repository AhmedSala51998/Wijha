{{-- @preserve-markup --}}
<article class="admin-passenger-card">
    <span class="admin-passenger-number">{!! str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) !!}
    </span>
    <div class="admin-passenger-name">
        <strong>{{ $r['full_name'] }}
        </strong>
        <small>{{ $r['nationality'] ?? 'الجنسية غير محددة' }}
        </small>
    </div>
    <div class="admin-passenger-fact">
        <small>تاريخ الميلاد
        </small>
        <strong>{{ $r['birth_date'] ?? '—' }}
        </strong>
    </div>
    <div class="admin-passenger-fact">
        <small>انتهاء الجواز
        </small>
        <strong>{{ $r['passport_expiry'] ?? '—' }}
        </strong>
    </div>
</article>
