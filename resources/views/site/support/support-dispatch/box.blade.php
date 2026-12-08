{{-- @preserve-markup --}}
<section class="box">
    <h2>{{ $t['subject'] }}
    </h2>
    <p>#{!! $id !!} · {!! $supportLabel($t['status']) !!} · {{ $t['reference_code'] ?? '' }}
    </p>{!! $supportThread($id) !!}
