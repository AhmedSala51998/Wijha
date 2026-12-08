{{-- @preserve-markup --}}
@if($isAdmin)
    <link rel="stylesheet" 
        href="/assets/admin.css?v={!! (string) @filemtime(public_path('assets/admin.css')) !!}&amp;rev=structured-booking-options-1">
    <link rel="stylesheet" 
        href="/assets/admin-print.css?v={!! (string) @filemtime(public_path('assets/admin-print.css')) !!}">
    <script 
        src="/assets/bank-reconciliation.js?v={!! (string) 
        @filemtime(public_path('assets/bank-reconciliation.js')) !!}" defer>
    </script>
    @foreach($adminScripts as $asset)
        <script 
                src="/assets/{!! (string) $asset !!}?v={!! (string) @filemtime(public_path('assets/') . $asset) !!}&amp;rev=admin-select-booking-layout-1" 
            defer>
        </script>
    @endforeach
    @if($hotelAdmin)
        <link rel="stylesheet" 
            href="/assets/hotels.css?v={!! (string) @filemtime(public_path('assets/hotels.css')) !!}">
        <link rel="stylesheet" href="/assets/leaflet/leaflet.css">
        @foreach($hotelScripts as $asset)
            <script 
                src="/assets/{!! $asset !!}?v={!! (string) @filemtime(public_path('assets/') . $asset) !!}" 
                defer>
            </script>
        @endforeach
    @endif()
@else()
    <script src="/assets/admin-date-picker.js?v=9" defer>
    </script>
    <script src="/assets/admin-selects.js?v=8&amp;rev=hotel-dropdown-stays-below-1" defer>
    </script>
@endif()
