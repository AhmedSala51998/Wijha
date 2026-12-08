{{-- @preserve-markup --}}
@isset($sections['checkout-grid'])
    @include('admin.page.offers.checkout-grid', $sections['checkout-grid'])
@endisset()
@isset($sections['label'])
    @include('admin.page.admin-flight-fields.label')
@endisset()
@foreach($sections['airline-rows1'] ?? [] as $airlineSection1)
    @include('admin.page.admin-flight-fields.option', $airlineSection1)
@endforeach()
@isset($sections['label-2'])
    @include('admin.page.admin-flight-fields.label-2', $sections['label-2'])
@endisset()
@foreach($sections['fare-rows2'] ?? [] as $fareSection2)
    @isset($fareSection2['form-grid'])
        @include('admin.page.admin-flight-fields.form-grid', $fareSection2['form-grid'])
    @endisset()
    @foreach($fareSection2['label-rows3'] ?? [] as $labelSection3)
        @include('admin.page.admin-flight-fields.label-3', $labelSection3)
    @endforeach()
    @foreach($fareSection2['label-rows4'] ?? [] as $labelSection4)
        @include('admin.page.admin-flight-fields.label-4', $labelSection4)
    @endforeach()
    @isset($fareSection2['content'])
        @include('admin.page.admin-flight-fields.content')
    @endisset()
@endforeach()
@isset($sections['content-2'])
    {!! $sections['content-2']['value'] !!}
@endisset()
@foreach($sections['label-rows5'] ?? [] as $labelSection5)
    @isset($labelSection5['form-grid-2'])
        @include('admin.page.admin-flight-fields.form-grid-2', $labelSection5['form-grid-2'])
    @endisset()
    @isset($labelSection5['content-2-2'])
        @include('admin.page.admin-flight-fields.content-2')
    @endisset()
@endforeach()
@isset($sections['connection-editor'])
    @include('admin.page.admin-flight-fields.connection-editor')
@endisset()
@foreach($sections['item-rows7'] ?? [] as $itemSection7)
    @isset($itemSection7['form-grid-3'])
        @include('admin.page.admin-flight-fields.form-grid-3', $itemSection7['form-grid-3'])
    @endisset()
    @foreach($itemSection7['airline-rows8'] ?? [] as $airlineSection8)
        @include('admin.page.admin-flight-fields.option-3', $airlineSection8)
    @endforeach()
    @isset($itemSection7['label-5'])
        @include('admin.page.admin-flight-fields.label-5', $itemSection7['label-5'])
    @endisset()
    @isset($itemSection7['form-grid-4'])
        @include('admin.page.admin-flight-fields.form-grid-4', $itemSection7['form-grid-4'])
    @endisset()
    @isset($itemSection7['label-6'])
        @include('admin.page.admin-flight-fields.label-6', $itemSection7['label-6'])
    @endisset()
@endforeach()
@isset($sections['script'])
    @include('admin.page.admin-flight-fields.script')
@endisset()
@isset($sections['connection-editor-2'])
    @include('admin.page.admin-meal-fields.connection-editor')
@endisset()
@foreach($sections['key-rows10'] ?? [] as $keySection10)
    @include('admin.page.admin-meal-fields.label', $keySection10)
@endforeach()
@foreach($sections['item-rows11'] ?? [] as $itemSection11)
    @isset($itemSection11['form-grid-5'])
        @include('admin.page.admin-meal-fields.form-grid', $itemSection11['form-grid-5'])
    @endisset()
    @foreach($itemSection11['item-rows12'] ?? [] as $itemSection12)
        @include('admin.page.admin-meal-fields.option', $itemSection12)
    @endforeach()
    @isset($itemSection11['checkline'])
        @include('admin.page.admin-meal-fields.checkline', $itemSection11['checkline'])
    @endisset()
@endforeach()
@isset($sections['content-3'])
    @include('admin.page.admin-meal-fields.content')
@endisset()
@isset($sections['checkline-2'])
    @include('admin.page.offers.checkline', $sections['checkline-2'])
@endisset()
@foreach($sections['o-rows13'] ?? [] as $oSection13)
    @include('admin.page.offers.row', $oSection13)
@endforeach()
@isset($sections['content-4'])
    @include('admin.page.offers.content', $sections['content-4'])
@endisset()
<template id="admin-offer-timezone-options">
    @foreach($sections['time-zones'] ?? [] as $zone)
        <option value="{{ $zone }}">{{ $zone }}</option>
    @endforeach()
</template>
<script>
(() => {
  const template = document.getElementById('admin-offer-timezone-options');
  if (!template) return;
  document.querySelectorAll('select[data-timezone-lazy]').forEach(select => {
    const loadOptions = () => {
      if (select.dataset.timezonesLoaded) return;
      const current = select.value || select.dataset.timezoneCurrent;
      const options = template.content.cloneNode(true);
      options.querySelectorAll('option').forEach(option => {
        option.selected = option.value === current;
      });
      select.replaceChildren(options);
      select.value = current;
      select.dataset.timezonesLoaded = '1';
    };
    select.addEventListener('focus', loadOptions, { once: true });
    select.addEventListener('pointerdown', loadOptions, { once: true });
  });
})();
</script>
