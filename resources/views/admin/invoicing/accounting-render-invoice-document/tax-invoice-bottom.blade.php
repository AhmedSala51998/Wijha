{{-- @preserve-markup --}}
</tbody>
</table>
</div>
<div class="tax-invoice-bottom">
    <div class="tax-invoice-notes">{!! $invoice['booking_id'] ? '
        <p>الحجز المرتبط: #' . (int) $invoice['booking_id'] . '
        </p>' : '' !!}{!! $invoice['notes'] ? '
        <p>' . nl2br($siteContextService->h($invoice['notes'])) . '
        </p>' : '' !!}
        <small>فاتورة منشأة داخل نظام وجهة؛ لم تُرسل إلى منصة الهيئة.
        </small>
    </div>
    <div class="tax-invoice-totals">
        <div>
            <span>الإجمالي قبل الضريبة
            </span>
            <strong>{!! $travelBookingService->money($invoice['net_total']) !!}
            </strong>
        </div>
        <div>
            <span>ضريبة القيمة المضافة
            </span>
            <strong>{!! $travelBookingService->money($invoice['vat_total']) !!}
            </strong>
        </div>
        <div class="tax-invoice-grand">
            <span>الإجمالي شامل الضريبة
            </span>
            <strong>{!! $travelBookingService->money($invoice['grand_total']) !!}
            </strong>
        </div>
    </div>
</div>
</article>
