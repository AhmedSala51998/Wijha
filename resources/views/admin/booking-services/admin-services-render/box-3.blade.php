{{-- @preserve-markup --}}
@php
    $isEnglish = request()->query('lang', app()->getLocale()) === 'en';
    $serviceType = $isEnglish ? match ($r['service_type']) {
        'cancel' => 'Cancellation', 'change' => 'Change', 'refund' => 'Refund', default => $r['service_type']
    } : $r['service_type'];
    $serviceStatus = $isEnglish ? match ($r['status']) {
        'accepted' => 'Accepted', 'pending' => 'Pending', 'rejected' => 'Rejected', 'completed' => 'Completed', default => $r['status']
    } : $r['status'];
@endphp
<article class="box">
    <h3>{{ $r["reference_code"] . " · " . $serviceType . " · " . $serviceStatus }}
    </h3>
    <p>{{ $payload["reason"] ?? "" }}
    </p>
    <p>{{ $isEnglish ? 'Dates:' : 'الموعد:' }} {{ $payload["date"] . " → " . ($payload["end"] ?? "") }} · {{ $isEnglish ? 'New total:' : 'الجديد:' }} {!! 
        $travelBookingService->money($r["quoted_total"]) !!} · {{ $isEnglish ? 'Fee:' : 'رسوم:' }} {!! 
        $travelBookingService->money($r["fee"]) !!} · {{ $isEnglish ? 'Estimated refund:' : 'استرداد تجريبي:' }} {!! 
        $travelBookingService->money($r["refund_amount"]) !!}
    </p>
    @if(!empty($payload['replacement_plan']))
        <details>
            <summary>{!! $bookingLifecycleService->text('travel.replacement_itinerary_quoted_to_customer') 
                !!}
            </summary>{!! $flightPlansService->bookedFlightSummary(['flight_details' => 
                json_encode($payload['snapshot'])]) !!}
        </details>
    @endif()
    @if($r["status"] === "accepted")
        <form method="post" action="{{ route('admin.action.booking_service_decision', request()->query()) }}">{!! $bookingLifecycleService->adminActionForm((int) $r["id"]) !!}
            <label>{{ $isEnglish ? 'Notes' : 'ملاحظات' }}
                <textarea name="note" maxlength="1000">
                </textarea>
            </label>
            <button class="btn" name="decision" value="approve">{{ $isEnglish ? 'Apply after customer approval (demo)' : 'تنفيذ تجريبي بعد موافقة العميل' }}
            </button>
            <button class="btn secondary" name="decision" value="reject">{{ $isEnglish ? 'Reject' : 'رفض' }}
            </button>
        </form>
    @endif()
</article>
