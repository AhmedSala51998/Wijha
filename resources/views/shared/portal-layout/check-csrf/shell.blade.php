{{-- @preserve-markup --}}
<section class="shell section narrow">
    <div class="box">
        <h1>{{ $bookingLifecycleService->text('travel.session_expired') }}
        </h1>
        <p class="error" role="alert">{{ $message }}
        </p>
        <a class="btn secondary" 
            href="{{ str_contains($input->getRequestUri() ?? '', '/admin/') ? '/admin/dashboard' : '/' }}">{!! 
            $bookingLifecycleService->text('travel.reload_page') !!}
        </a>
    </div>
</section>
