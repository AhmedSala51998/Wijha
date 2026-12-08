{{-- @preserve-markup --}}
<a class="box support-ticket-link" 
    href="{{ $siteContextService->url('/support', [ 'ticket' => $t['id']]) }}">
    <strong>{{ $t['subject'] }}
    </strong>
    <span>#{!! $t['id'] !!} · {!! $supportLabel($t['status']) !!}
    </span>
    <time>{{ $t['updated_at'] }}
    </time>
</a>
