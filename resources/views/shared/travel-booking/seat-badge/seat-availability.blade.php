{{-- @preserve-markup --}}
<div class="seat-availability {!! $tone !!}" role="status">
    <div class="seat-availability-top">
        <span class="seat-heading">@include('shared.travel-booking.seat-badge.seat-icon')
            <strong>{!! $heading !!}
            </strong>
        </span>
        <span class="seat-aircraft">{{ $aircraft }}
        </span>
    </div>
    <div class="seat-caption">{!! $detail !!}
    </div>
    @if($left !== null)
        @include('shared.travel-booking.seat-badge.seat-meter')
    @endif()
</div>
