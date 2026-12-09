{{-- @preserve-markup --}}
</section>{!! "\n" !!}
<div class="grid closing">
    <div class="document-contact">
            <h2>{{ !empty($pdfAttachment) && ($pdfLanguage ?? 'ar') === 'en' ? 'Contact details' : 'بيانات التواصل' }}
        </h2>
        <div class="document-contact-row">
            <small>{{ !empty($pdfAttachment) && ($pdfLanguage ?? 'ar') === 'en' ? 'Name' : 'الاسم' }}
            </small>
            <strong>{{ $b['contact_name'] }}
            </strong>
        </div>
        <div class="document-contact-row">
            <small>{{ !empty($pdfAttachment) && ($pdfLanguage ?? 'ar') === 'en' ? 'Email' : 'البريد الإلكتروني' }}
            </small>
            <strong dir="ltr">{{ $b['contact_email'] }}
            </strong>
        </div>
        <div class="document-contact-row">
            <small>{{ !empty($pdfAttachment) && ($pdfLanguage ?? 'ar') === 'en' ? 'Phone' : 'رقم الجوال' }}
            </small>
            <strong dir="ltr">{{ $b['contact_phone'] }}
            </strong>
        </div>
    </div>
    <div class="document-total">
        <small>{{ !empty($pdfAttachment) ? ((($pdfLanguage ?? 'ar') === 'en') ? 'BOOKING TOTAL' : 'إجمالي الحجز') : 'الإجمالي التجريبي' }}
        </small>
        <strong>{!! $travelBookingService->money($b['total']) !!}
        </strong>
    </div>
</div>{!! "\n" !!}
<footer>
    <strong>{{ !empty($pdfAttachment) ? ((($pdfLanguage ?? 'ar') === 'en') ? 'Booking document' : 'مستند الحجز') : 'مستند تجريبي غير صالح للسفر' }}
    </strong>
    <p>{{ !empty($pdfAttachment) && ($pdfLanguage ?? 'ar') === 'en'
        ? 'This document summarizes the reservation made through Wijha. It is not an airline-issued e-ticket or boarding pass. Please check your booking details and follow the provider’s travel requirements.'
        : (!empty($pdfAttachment)
            ? 'هذا المستند ملخص للحجز عبر وجهة، ولا يُعد تذكرة إلكترونية صادرة من شركة الطيران أو بطاقة صعود للطائرة. يرجى مراجعة بيانات الحجز والالتزام بمتطلبات مزود الخدمة.'
            : 'هذا ملخص لطلب داخل نموذج وجهة فقط. لم تصدر شركة طيران تذكرة إلكترونية أو رقم تذكرة أو بطاقة صعود، ولم تُحصّل دفعة حقيقية. للحصول على تذكرة سفر فعلية يلزم ربط نظام الحجز والدفع بمزوّد معتمد وإظهار بيانات الرحلة المؤكدة.') }}
    </p>
    <span>DEMO ONLY · NOT VALID FOR TRAVEL OR BOARDING
    </span>
</footer>
</main>
</body>
</html>{!! "\n" !!}
