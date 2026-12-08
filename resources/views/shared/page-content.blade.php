{{-- @preserve-markup --}}
@includeWhen((bool) $pendingNotice, 'shared.portal-layout.page.div')
@include($contentView, $contentData)
{!! "\n" !!}
