{{-- @preserve-markup --}}
<section class="box admin-service-health">
    <div class="admin-service-health-heading">
        <div>
            <span class="eyebrow dark">مراقبة النظام
            </span>
            <h2>{!! $bookingLifecycleService->text('travel.operational_status') !!}
            </h2>
        </div>
        <span class="admin-service-health-mark" 
            aria-hidden="true">{!! $adminToolsService->adminIcon('services') !!}
        </span>
    </div>
    <div class="admin-service-health-grid">
        <article class="admin-service-health-item">
            <span class="admin-service-health-icon">{!! $adminToolsService->adminIcon('lock') !!}
            </span>
            <div>
                <small>{!! $bookingLifecycleService->text('travel.traveler_data_encryption') !!}
                </small>
                <strong 
                    class="{!! $travelBookingService->passportKeyReady() ? 'is-ready' : 'is-warning' 
                    !!}">{!! $travelBookingService->passportKeyReady() ? 
                    $bookingLifecycleService->text('travel.encryption_key_configured') : 
                    $bookingLifecycleService->text('travel.key_needs_configuration') !!}
                </strong>
            </div>
        </article>
        <article class="admin-service-health-item">
            <span class="admin-service-health-icon">{!! $adminToolsService->adminIcon('mail') !!}
            </span>
            <div>
                <small>SMTP
                </small>
                <strong 
                    class="{!! $smtp ? 'is-ready' : 'is-warning' !!}">{!! $smtp ? 
                    $bookingLifecycleService->text('travel.settings_present_check_delivery') : 
                    $bookingLifecycleService->text('travel.settings_incomplete') !!}
                </strong>
            </div>
        </article>
        <article class="admin-service-health-item">
            <span class="admin-service-health-icon">{!! $adminToolsService->adminIcon('clock') !!}
            </span>
            <div>
                <small>{!! $bookingLifecycleService->text('travel.last_worker_run') !!}
                </small>
                <strong>{{ $last ?: $bookingLifecycleService->text('travel.no_run_recorded_yet') }}
                </strong>
            </div>
        </article>
        <article class="admin-service-health-item admin-service-queue">
            <span class="admin-service-health-icon">{!! $adminToolsService->adminIcon('reports') !!}
            </span>
            <div>
                <small>{!! $bookingLifecycleService->text('travel.notification_status') !!}
                </small>
                <strong>
                    <span>{!! $bookingLifecycleService->text('travel.sent') !!} 
                        <b>{!! (int) $counts['sent'] !!}
                        </b>
                    </span>
                    <span>{!! $bookingLifecycleService->text('travel.waiting') !!} 
                        <b>{!! (int) $counts['waiting'] !!}
                        </b>
                    </span>
                    <span>{!! $bookingLifecycleService->text('travel.retry') !!} 
                        <b>{!! (int) $counts['exhausted'] !!}
                        </b>
                    </span>
                </strong>
            </div>
        </article>
    </div>
    <p 
        class="admin-service-health-note">{!! 
        $bookingLifecycleService->
        text('travel.schedule_bin_run_travel_worker_cmd_on_xampp_or_bin_travel_worker_php_' . 
        'as_a_php_cron_jo') !!}
    </p>
</section>
