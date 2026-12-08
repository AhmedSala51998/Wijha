{{-- @preserve-markup --}}
</div>
</article>{!! "\n  " !!}
<article class="box booking-card">
    <h2>بيانات التواصل
    </h2>
    <div class="booking-data">
        <div>
            <small>الاسم
            </small>
            <strong>{{ $b['contact_name'] }}
            </strong>
        </div>
        <div>
            <small>البريد الإلكتروني
            </small>
            <strong dir="ltr">{{ $b['contact_email'] }}
            </strong>
        </div>
        <div>
            <small>رقم الجوال
            </small>
            <strong dir="ltr">{{ $b['contact_phone'] }}
            </strong>
        </div>
    </div>
</article>{!! "\n " !!}
</div>
<aside class="booking-side box">
    <h2>ملخص الطلب
    </h2>
    <div class="booking-line">
        <span>رقم المرجع
        </span>
        <strong dir="ltr">{{ $b['reference_code'] }}
        </strong>
    </div>
    <div class="booking-line">
        <span>حالة الطلب
        </span>
        <strong>{{ $status }}
        </strong>
    </div>
    <div class="booking-line">
        <span>طريقة الدفع
        </span>
        <strong>{{ $method }}{!! $b['card_last4'] ? ' · •••• ' . $siteContextService->h($b['card_last4']) : 
            '' !!}
        </strong>
    </div>
    <div class="booking-total">
        <span>الإجمالي التجريبي
        </span>
        <strong>{!! $travelBookingService->money($b['total']) !!}
        </strong>
    </div>
    @if($paid)
        <a class="btn full" href="{{ $siteContextService->url('/travel-document', ['ref' => $b['reference_code']]) }}"
            target="_blank" rel="noopener">↧ عرض مستند الحجز وحفظه PDF
        </a>@elseif($b['status'] === 'pending_payment')
        <a class="btn full" 
            href="{{ $siteContextService->url('/payment', ['ref' => $b['reference_code']]) }}">متابعة 
            الدفع التجريبي
        </a>
    @endif()
    @if($paid && $invoiceUrl !== '')
        <a class="btn secondary full" href="{{ $invoiceUrl }}">عرض الفاتورة الضريبية والتحقق منها</a>
    @endif()
    @if($b['status'] === 'pending_payment')
        <form class="cancel-booking-form" method="post" action="/cancel-booking" 
            onsubmit="return confirm('إلغاء الطلب غير المدفوع وإتاحة مقاعده مجددًا؟')">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="id" value="{!! $b['id'] !!}">
            <button type="submit" class="btn secondary full">إلغاء الطلب غير المدفوع
            </button>
        </form>
    @endif()
    <a class="booking-action-button booking-guide-link" href="/guide">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M5 7.5A2.5 2.5 0 0 1 7.5 5H20v14H7.5A2.5 2.5 0 0 0 5 21.5v-14Z"/>
            <path d="M5 8v13.5M9 9h7M9 12h6M9 15h5"/>
            <path d="M3.5 7.5A2.5 2.5 0 0 1 6 5"/>
        </svg>
        <span>{!! $bookingLifecycleService->text('travel.baggage_and_booking_guide') !!}
        </span>
        <span class="booking-action-arrow" aria-hidden="true">↗
        </span>
    </a>
    <div class="note">هذا طلب تجريبي. المستند القابل للطباعة ليس تذكرة طيران صادرة أو إثبات دفع حقيقيًا.
    </div>
</aside>
</div>{!! "\n" !!}
</section>{!! "\n" !!}
