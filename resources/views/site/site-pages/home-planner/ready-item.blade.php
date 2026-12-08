{{-- @preserve-markup --}}
<label class="ready-item">
    <input type="checkbox" data-ready-item="{!! $i !!}">
    <span class="ready-number" aria-hidden="true">{!! str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) !!}
    </span>
    <span>
        <strong>{{ $plannerEn ? $item[1] : $item[0] }}
        </strong>
        <small>{{ $plannerEn ? $item[3] : $item[2] }}
        </small>
    </span>
</label>
