{{-- @preserve-markup --}}
</nav>
<div class="accounting-statement-heading">
    @php($isEnglish = $siteContextService->currentLanguage() === 'en')
    <div>
        <span class="eyebrow dark">{{ $isEnglish ? 'Financial report' : 'التقرير المالي' }}
        </span>
        <h2>{!! $statementLabel !!}
        </h2>
        <p>{{ $statement === 'position'
            ? ($isEnglish ? 'As of ' : 'كما في ').$siteContextService->h($to)
            : ($isEnglish ? 'For the period from ' : 'عن الفترة من ').$siteContextService->h($from)
                .($isEnglish ? ' to ' : ' إلى ').$siteContextService->h($to) }}
        </p>
    </div>
    <button class="btn secondary" type="button" onclick="window.print()">{{ $isEnglish ? 'Print / Save PDF' : 'طباعة / حفظ PDF' }}
    </button>
</div>
