{{-- @preserve-markup --}}
<article class="admin-airline-card admin-directory-card">
    <div class="admin-airline-card-head">
        <span class="admin-airline-mark" 
            style="--airline-mark:{{ $row["color"] ?: "#176581" }}">{{ strtoupper(substr((string) 
            $row["code"], 0, 3)) }}
        </span>
        <span 
            class="admin-airline-state {!! $row["enabled"] ? 'is-enabled' : 'is-disabled' !!}">{!! 
            $row["enabled"] ? 'متاحة للرحلات' : 'غير متاحة للرحلات' !!}
        </span>
    </div>
    <div class="admin-airline-card-title">
        <strong>{{ $row["name"] }}
        </strong>
        <small>رمز الشركة · {{ $row["code"] }}
        </small>
    </div>
    <div class="admin-airline-card-meta">
        <span>
            <small>الدولة
            </small>
            <strong>{{ $row["country"] ?: 'غير محددة' }}
            </strong>
        </span>
        <span>
            <small>IATA
            </small>
            <strong>{{ $row["iata_code"] ?? '—' }}
            </strong>
        </span>
        <span>
            <small>ICAO
            </small>
            <strong>{{ $row["icao_code"] ?? '—' }}
            </strong>
        </span>
    </div>
    <a class="btn secondary" 
        href="{{ $siteContextService->url("/admin/airlines", ["airline_edit" => 
        $row["code"]]) }}">{!! $adminToolsService->adminIcon('content') !!}
        <span>تعديل البيانات
        </span>
    </a>
</article>
