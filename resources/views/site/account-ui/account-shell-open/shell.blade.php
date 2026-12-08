{{-- @preserve-markup --}}
<section class="shell section account-workspace">
    <aside class="account-sidebar">
        <div class="account-identity">
            <span class="avatar">{{ mb_substr($u['name'], 0, 1) }}
            </span>
            <strong>{{ $u['name'] }}
            </strong>
            <span dir="ltr">{{ $u['email'] }}
            </span>
            <small>{!! $bookingLifecycleService->text('travel.account_id') !!} · WJ{!! str_pad((string) 
                $u['id'], 7, '0', STR_PAD_LEFT) !!}
            </small>
        </div>
        <nav aria-label="{!! $bookingLifecycleService->text('travel.my_account') !!}">
