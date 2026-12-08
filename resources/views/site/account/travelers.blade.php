@inject('siteContextService', 'App\Services\SiteContextService')
{!! $opening !!}
@if($message)
    <p role="status">{{ $message }}</p>
@endif
<form class="box form-grid" 
    method="post">{!! $bookingLifecycleService->formToken((int) ($edit["id"] ?? 0)) !!}
    @foreach($fields as $key => $field)
        <label>{!! $bookingLifecycleService->serviceText($field[0], $field[1]) !!}
            <input name="{!! $key !!}" type="{!! $field[2] !!}" value="{{ $edit[$key] ?? "" }}" required>
        </label>
    @endforeach
<button class="btn">{!! $bookingLifecycleService->text('travel.add_traveler') !!}
</button>
</form>
@foreach($travelers as $traveler)
    <article class="box">
        <strong>{{ $traveler->full_name }}
        </strong>
        <p>{{ $traveler->nationality . " · " . $traveler->birth_date . " · " . $traveler->passport_expiry }}
        </p>
        <a class="text-link" 
            href="{{ $siteContextService->url('/travelers', ['edit' => $traveler->id]) }}">{!! $bookingLifecycleService->text('travel.edit') !!}
        </a>
        <form method="post" action="{{ route('site.traveler_delete', request()->query()) }}">{!! $bookingLifecycleService->formToken((int) $traveler->id) !!}
            <button class="btn secondary">{!! $bookingLifecycleService->text('travel.delete') !!}
            </button>
        </form>
    </article>
@endforeach
@include('site.account-ui.account-shell-close.script')
