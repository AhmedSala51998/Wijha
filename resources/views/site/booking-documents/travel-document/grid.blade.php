{{-- @preserve-markup --}}
</section>{!! "\n" !!}
<div class="grid closing">
    <div class="document-contact">
        <h2>بيانات التواصل
        </h2>
        <div class="document-contact-row">
            <small>الاسم
            </small>
            <strong>{{ $b['contact_name'] }}
            </strong>
        </div>
        <div class="document-contact-row">
            <small>البريد الإلكتروني
            </small>
            <strong dir="ltr">{{ $b['contact_email'] }}
            </strong>
        </div>
        <div class="document-contact-row">
            <small>رقم الجوال
            </small>
            <strong dir="ltr">{{ $b['contact_phone'] }}
            </strong>
        </div>
    </div>
    <div class="document-total">
        <small>الإجمالي التجريبي
        </small>
        <strong>{!! $travelBookingService->money($b['total']) !!}
        </strong>
    </div>
</div>{!! "\n" !!}
<footer>
    <strong>مستند تجريبي غير صالح للسفر
    </strong>
    <p>هذا ملخص لطلب داخل نموذج وجهة فقط. لم تصدر شركة طيران تذكرة إلكترونية أو رقم تذكرة أو بطاقة صعود، 
        ولم تُحصّل دفعة حقيقية. للحصول على تذكرة سفر فعلية يلزم ربط نظام الحجز والدفع بمزوّد معتمد وإظهار 
        بيانات الرحلة المؤكدة.
    </p>
    <span>DEMO ONLY · NOT VALID FOR TRAVEL OR BOARDING
    </span>
</footer>
</main>
</body>
</html>{!! "\n" !!}
