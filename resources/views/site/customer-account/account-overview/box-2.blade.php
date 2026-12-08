{{-- @preserve-markup --}}
</div>
<div class="box account-details">
    <div class="section-head">
        <h2>{!! $bookingLifecycleService->text('travel.account_information') !!}
        </h2>
        <a class="text-link" 
            href="/profile-settings">{!! $bookingLifecycleService->text('travel.edit_details') !!}
        </a>
    </div>
    <dl>
        <div>
            <dt>{!! $bookingLifecycleService->text('travel.name') !!}
            </dt>
            <dd>{{ $u['name'] }}
            </dd>
        </div>
        <div>
            <dt>{!! $bookingLifecycleService->text('travel.email_address') !!}
            </dt>
            <dd dir="ltr">{{ $u['email'] }}
            </dd>
        </div>
        <div>
            <dt>{!! $bookingLifecycleService->text('travel.display_currency') !!}
            </dt>
            <dd>{{ $input->session()->get('portal.currency') ?? 'SAR' }}
            </dd>
        </div>
    </dl>
</div>
<div class="section-head">
    <h2>{!! $bookingLifecycleService->text('travel.recent_bookings') !!}
    </h2>
    <a class="text-link" href="/my">{!! $bookingLifecycleService->text('travel.view_all') !!}
    </a>
</div>
<div class="account-booking-list">
