{{-- @preserve-markup --}}
@foreach($sections['row-rows1'] ?? [] as $rowSection1)
    @isset($rowSection1['accounting-level-row'])
        @include('admin.accounting.accounting-chart-rows.accounting-level-row', $rowSection1['accounting-level-row'])
    @endisset()
    @isset($rowSection1['accounting-chart-rows'])
        {!! $rowSection1['accounting-chart-rows']['value'] !!}
    @endisset()
@endforeach()
