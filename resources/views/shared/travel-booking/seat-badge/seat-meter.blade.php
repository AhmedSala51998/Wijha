{{-- @preserve-markup --}}
<div class="seat-meter" role="meter" aria-label="نسبة المقاعد المتاحة" aria-valuemin="0" 
    aria-valuemax="{!! $capacity !!}" aria-valuenow="{!! $left !!}">
    <span style="width:{!! round($left / $capacity * 100) !!}%">
    </span>
</div>
