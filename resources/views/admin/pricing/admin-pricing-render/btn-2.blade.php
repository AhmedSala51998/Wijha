{{-- @preserve-markup --}}
@php($isEnglish = request()->query('lang', session('portal.lang', 'ar')) === 'en')
</select>
</label>
<button class="btn secondary">{{ $isEnglish ? 'Show settings' : 'عرض الإعدادات' }}
</button>
</form>
<p>{{ $isEnglish ? 'Prices and limits apply per traveler and per trip. Additional baggage cannot be purchased for an infant. Set a limit to zero to disable that baggage type.' : 'السعر والحدود لكل مسافر ولكل رحلة. للرضيع لا يمكن شراء أمتعة إضافية. وضع الحد صفر يعطّل شراء النوع.' }} {!! 
    $id > 0 && (int) $r["offer_id"] === 0 ? ($isEnglish ? 'This trip currently uses the global settings.' : 'هذه الرحلة تستخدم الإعدادات العامة حاليًا.') : "" !!}
</p>
<form method="post" action="{{ route('admin.action.pricing', request()->query()) }}">{!! $adminToolsService->adminTokenForm("pricing") !!}
    <input type="hidden" name="pricing_kind" value="bags">
    <input type="hidden" name="offer_id" value="{!! $id !!}">
    <div class="form-grid">
