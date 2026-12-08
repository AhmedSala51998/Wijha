{{-- @preserve-markup --}}
@inject('siteContextService', 'App\\Services\\SiteContextService')
<nav class="accounting-statement-tabs" aria-label="{{ $siteContextService->currentLanguage() === 'en' ? 'Financial statements' : 'القوائم المالية' }}">
