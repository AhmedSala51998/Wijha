{{-- @preserve-markup --}}
@inject('catalog', 'App\Services\CatalogTranslations')
<option value="{{ $o["id"] }}" {!! $id === (int) $o["id"] ? "selected" : "" !!}>{{ $catalog->offer($o, 'title') }}
</option>
