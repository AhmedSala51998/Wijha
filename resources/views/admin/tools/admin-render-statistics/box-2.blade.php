{{-- @preserve-markup --}}
<div class="box admin-chart-card admin-type-chart">
    <div class="admin-chart-heading">
        <div>
            <span class="eyebrow dark">{{ $english ? 'By service' : 'حسب الخدمة' }}
            </span>
            <h2>{{ $english ? 'Bookings by service' : 'توزيع الحجوزات' }}
            </h2>
            <small>{{ $english ? 'Select a segment or its label to open matching bookings' : 'اضغط على الجزء أو اسمه لفتح حجوزات الخدمة' }}
            </small>
        </div>
        <span class="admin-chart-mark">{!! $adminIcon('pie') !!}
        </span>
    </div>
    <div class="admin-type-meter" aria-label="{{ $english ? 'Flight and hotel bookings' : 'توزيع حجوزات الطيران والفنادق' }}">
        <a class="flight" style="--chart-width:{!! round($flights / $typeTotal * 100) !!}%;" 
            href="{!! $flightUrl !!}" title="{{ $english ? 'Flights' : 'الطيران' }}: {!! $flights !!}" 
            aria-label="{{ $english ? 'Flight bookings' : 'حجوزات الطيران' }}: {!! $flights !!}">
        </a>
        <a class="hotel" style="--chart-width:{!! round($hotels / $typeTotal * 100) !!}%;" 
            href="{!! $hotelUrl !!}" title="{{ $english ? 'Hotels' : 'الفنادق' }}: {!! $hotels !!}" 
            aria-label="{{ $english ? 'Hotel bookings' : 'حجوزات الفنادق' }}: {!! $hotels !!}">
        </a>
    </div>
    <div class="admin-type-legend">
        <a href="{!! $flightUrl !!}">
            <i class="flight">
            </i>{{ $english ? 'Flights' : 'الطيران' }} 
            <strong>{!! $flights !!}
            </strong>
        </a>
        <a href="{!! $hotelUrl !!}">
            <i class="hotel">
            </i>{{ $english ? 'Hotels' : 'الفنادق' }} 
            <strong>{!! $hotels !!}
            </strong>
        </a>
    </div>
</div>
