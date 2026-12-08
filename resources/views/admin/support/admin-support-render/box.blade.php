{{-- @preserve-markup --}}
<details class="box">
    <summary>#{!! $t['id'] !!} · {{ $t['subject'] }} · {!! $supportLabel($t['status']) !!}
    </summary>
    <p>{{ $t['email'] . ' · ' . ($t['reference_code'] ?? '') }}
    </p>{!! $supportThread((int) $t['id']) !!}
    <form method="post" action="{{ route('admin.action.service_support_reply', request()->query()) }}">{!! $bookingLifecycleService->adminActionForm((int) $t['id']) !!}
        <label>{!! $bookingLifecycleService->text('travel.status') !!}
            <select name="status">
