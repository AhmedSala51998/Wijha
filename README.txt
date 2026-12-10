Home page city picker update

Extract the files in this archive into the Laravel project root and allow the existing files to be overwritten.

This update:
- Defers loading the airport catalogue until the home page departure-city list is opened.
- Renders 40 cities at a time and appends another batch as the list is scrolled.
- Uses the existing Arabic city names and provides Arabic-script fallback names where the catalogue has no Arabic label. English names remain searchable.
- Removes thousands of eager-rendered city options from the home page HTML.

No database migration is required.
