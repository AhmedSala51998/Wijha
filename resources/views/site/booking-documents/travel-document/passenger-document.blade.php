{{-- @preserve-markup --}}
<div>
    <span>{!! $i + 1 !!}
    </span>
    <div class="passenger-document">
        <strong>{{ $person['full_name'] }}
        </strong>
        @if($flight)
            <small>رقم الجواز: 
                <b 
                    dir="ltr">{{ !empty($person['passport_encrypted']) ? 
                    $travelBookingService->decryptPassport($person['passport_encrypted']) ?? 'غير متاح' : 
                    'غير متاح' }}
                </b>
            </small>
        @endif()
    </div>
</div>
