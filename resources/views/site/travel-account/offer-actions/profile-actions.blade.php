{{-- @preserve-markup --}}
<div class="profile-actions">
    <form method="post" 
        action="/favorites">{!! $bookingLifecycleService->formToken($id) !!}
        <button class="btn secondary">{!! $bookingLifecycleService->text('travel.toggle_favorite') !!}
        </button>
    </form>
    <a class="text-link" 
        href="{{ $alertUrl }}">{!! $bookingLifecycleService->text('travel.price_alert') 
        !!}
    </a>
</div>
