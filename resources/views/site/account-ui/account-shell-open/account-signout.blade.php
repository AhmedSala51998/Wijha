{{-- @preserve-markup --}}
</nav>
<form method="post" action="/logout">
    <input type="hidden" name="csrf" value="{{ $siteContextService->csrf() }}">
    <button class="account-signout">{!! $bookingLifecycleService->text('travel.sign_out') !!}
    </button>
</form>
</aside>
<div class="account-main">
    <div class="account-page-heading">
        <span 
            class="eyebrow dark">{!! $bookingLifecycleService->text('travel.your_journeys_in_one_place') !!}
        </span>
        <h1>{{ $title }}
        </h1>
    </div>
