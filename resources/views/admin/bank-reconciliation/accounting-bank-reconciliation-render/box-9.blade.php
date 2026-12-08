{{-- @preserve-markup --}}
@if(!$unmatched)
    <tr>
        <td colspan="5">لا توجد حركات دفتر معلقة حتى تاريخ نهاية الكشف.
        </td>
    </tr>
@endif()
</tbody>
</table>
</div>
</div>
@if($rec['reconciliation_status'] === 'completed')
    <div class="box bankrec-completion">
        <strong>اكتملت بواسطة {{ $rec['completed_by'] ?? '—' }} بتاريخ {{ $rec['completed_at'] ?? '—' }}
        </strong>
        <span>تم حفظ أرصدة الأستاذ والبنك والفرق عند الإكمال.
        </span>
    </div>
@endif()
