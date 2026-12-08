{{-- @preserve-markup --}}
@inject('siteContextService', 'App\Services\SiteContextService')
<article class="box">
    <strong>{{ $r["full_name"] }}
    </strong>
    <p>{{ $r["nationality"] . " · " . $r["birth_date"] . " · " . $r["passport_expiry"] }}
    </p>
    <a class="text-link" 
        href="{{ $siteContextService->url('/travelers', ['edit' => $r['id']]) }}">{!! $bookingLifecycleService->text('travel.edit') !!}
    </a>
    <form method="post" action="{{ route('site.traveler_delete', request()->query()) }}">{!! $bookingLifecycleService->formToken((int) $r["id"]) !!}
        <button class="btn secondary">{!! $bookingLifecycleService->text('travel.delete') !!}
        </button>
    </form>
</article>
