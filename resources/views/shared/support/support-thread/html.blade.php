{{-- @preserve-markup --}}
@isset($sections['support-thread'])
    @include('shared.support.support-thread.support-thread')
@endisset()
@foreach($sections['message-rows1'] ?? [] as $messageSection1)
    @include('shared.support.support-thread.support-message', $messageSection1)
@endforeach()
