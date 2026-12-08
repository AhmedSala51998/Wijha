{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<section class="shell section">
    <h1>{{ $catalog->offer($b, 'title', false) }}
    </h1>
<form class="box" method="post">{!! $bookingLifecycleService->formToken($id) !!}
        <label>{!! $bookingLifecycleService->text('travel.rating_from_1_to_5') !!}
            <input type="number" name="rating" min="1" max="5" required>
        </label>
        <label>{!! $bookingLifecycleService->text('travel.your_experience') !!}
            <textarea name="review" minlength="10" maxlength="2000" required>
            </textarea>
        </label>
        <button class="btn">{!! $bookingLifecycleService->text('travel.submit') !!}
        </button>
    </form>
</section>
