{{-- @preserve-markup --}}
<tr>
    <th colspan="3">ضريبة المخرجات
    </th>
    <td>{!! $travelBookingService->money($salesVat) !!}
    </td>
    <td>
    </td>
</tr>
<tr>
    <th colspan="3">ضريبة المدخلات
    </th>
    <td>{!! $travelBookingService->money($purchaseVat) !!}
    </td>
    <td>
    </td>
</tr>
<tr>
    <th colspan="3">صافي الضريبة التقديري
    </th>
    <td>{!! $travelBookingService->money($salesVat - $purchaseVat) !!}
    </td>
    <td>
    </td>
</tr>
</tbody>
</table>
</div>
<p 
    class="muted">هذا تقرير تشغيلي داخلي ولا ينشئ XML أو QR معتمدًا ولا يرسل الإقرار أو الفواتير إلى هيئة 
    الزكاة والضريبة والجمارك.
</p>
</div>
