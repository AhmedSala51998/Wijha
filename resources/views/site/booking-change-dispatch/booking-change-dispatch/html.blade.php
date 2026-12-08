{{-- @preserve-markup --}}
@isset($sections['muted'])
    @include('site.booking-change-dispatch.booking-change-dispatch.muted', $sections['muted'])
@endisset()
@isset($sections['booked-flight-summary'])
    {!! $sections['booked-flight-summary']['value'] !!}
@endisset()
@isset($sections['box'])
    @include('site.booking-change-dispatch.booking-change-dispatch.box', $sections['box'])
@endisset()
@isset($sections['box-2'])
    @include('site.booking-change-dispatch.booking-change-dispatch.box-2', $sections['box-2'])
@endisset()
@include('site.account-ui.account-shell-close.script')
