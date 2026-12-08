{{-- @preserve-markup --}}
<div class="checkout-grid">
    <div class="box">
        <h2>{!! $edit ? 'تعديل العرض' : 'إضافة عرض' !!}
        </h2>
        <form method="post" class="demo-connections-form" action="{{ route('admin.action.offer', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="offer">
            <button class="btn secondary" name="demo_connections" value="1">إضافة الأمثلة التجريبية للرحلات
            </button>
        </form>
        <form method="post" action="{{ route('admin.action.offer', request()->query()) }}">
            <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
            <input type="hidden" name="action" value="offer">
            <input type="hidden" name="id" value="{{ $edit['id'] ?? 0 }}">
            <div class="form-grid">
                <label>النوع
                    <select name="kind" id="offer-kind">
                        <option 
                            value="flight" {!! ($edit['kind'] ?? '') === 'flight' ? 'selected' : '' 
                            !!}>طيران
                        </option>
                        <option 
                            value="hotel" {!! ($edit['kind'] ?? '') === 'hotel' ? 'selected' : '' !!}>فندق
                        </option>
                    </select>
                </label>
                <label>العنوان
                    <input name="title" required maxlength="160" value="{{ $edit['title'] ?? '' }}">
                </label>
                <label data-flight>مدينة المغادرة
                    <input name="city_from" maxlength="100" value="{{ $edit['city_from'] ?? '' }}">
                </label>
                <label>
                    <span id="offer-destination-label">الوجهة / المدينة
                    </span>
                    <input name="city_to" required maxlength="100" value="{{ $edit['city_to'] ?? '' }}">
                </label>
                <label>الوصف
                    <input name="description" required value="{{ $edit['description'] ?? '' }}">
                </label>
                @foreach([
                    'title_en' => 'العنوان بالإنجليزي',
                    'city_from_en' => 'مدينة المغادرة بالإنجليزي',
                    'city_to_en' => 'الوجهة بالإنجليزي',
                    'description_en' => 'الوصف بالإنجليزي',
                    'aircraft_label_en' => 'وصف الطائرة بالإنجليزي',
                ] as $field => $label)
                    <label>{{ $label }}
                        <input name="{{ $field }}" dir="ltr" lang="en" maxlength="5000"
                            value="{{ $edit[$field] ?? '' }}">
                    </label>
                @endforeach
                <label>رابط صورة HTTPS
                    <input type="url" name="image_url" required value="{{ $edit['image_url'] ?? '' }}">
                </label>
                <label>السعر بالريال
                    <input type="number" min="1" step="0.01" name="price" required 
                        value="{{ $edit['price'] ?? '' }}">
                </label>
                <label data-flight>حجم الطائرة
                    <select id="aircraft-size">
                        <option value="">اختر نموذجًا تجريبيًا
                        </option>
                        <option value="90">صغيرة · ٩٠ مقعدًا
                        </option>
                        <option value="180">متوسطة · ١٨٠ مقعدًا
                        </option>
                        <option value="300">كبيرة · ٣٠٠ مقعد
                        </option>
                    </select>
                </label>
                <label data-flight>وصف الطائرة
                    <input name="aircraft_label" maxlength="100" 
                        value="{{ $edit['aircraft_label'] ?? 'طائرة متوسطة (تجريبية)' }}">
                </label>
                <label data-flight>سعة المقاعد
                    <input name="seat_capacity" type="number" min="1" max="900" 
                        value="{{ $edit['seat_capacity'] ?? 180 }}">
                </label>
