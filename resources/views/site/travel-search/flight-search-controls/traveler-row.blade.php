{{-- @preserve-markup --}}
<div class="traveler-row">
    <div>
        <strong>{!! $v[0] !!}
        </strong>
        <small>{!! $v[1] !!}
        </small>
    </div>
    <div class="traveler-counter">
        <button type="button" data-count="{!! $key !!}" data-delta="-1" aria-label="تقليل {!! $v[0] !!}">−
        </button>
        <output data-value="{!! $key !!}">{!! $travelers[$key] !!}
        </output>
        <button type="button" data-count="{!! $key !!}" data-delta="1" aria-label="زيادة {!! $v[0] !!}">+
        </button>
    </div>
    <input type="hidden" name="{!! $key !!}" value="{!! $travelers[$key] !!}">
</div>
