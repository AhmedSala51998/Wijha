{{-- @preserve-markup --}}
<a class="{!! $level === $i ? 'active' : '' !!}" href="{!! $makeUrl($i) !!}" 
    aria-current="{!! $level === $i ? 'page' : 'false' !!}">
    <span>المستوى {!! $i !!}
    </span>
    <small>{!! $levelCounts[$i] !!} حساب
    </small>
</a>
