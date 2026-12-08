{{-- @preserve-markup --}}
@if(!$visible)
    <tr>
        <td colspan="8" 
            class="accounting-chart-empty">{!! $level > 1 && !$parentOptions ? 'لا توجد حسابات في المستوى 
            السابق بعد. أضف الحساب الأب أولًا من تبويب المستوى السابق.' : 'لا توجد حسابات تحت هذا الاختيار 
            بعد. يمكنك إضافة أول حساب من النموذج أدناه.' !!}
        </td>
    </tr>
@endif()
</tbody>
</table>
</div>
</div>
