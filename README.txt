Home page departure city list update

Extract the files in this archive into the Laravel project root and allow the existing file to be overwritten.

Changed file:
app/Services/SitePagesService.php

The departure city list now includes airport entries whose Arabic label is empty, using the available city name as a fallback. Arabic labels remain preferred when present; English pages use the English city name where available.
