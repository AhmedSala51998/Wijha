<?php

return [
    // The browser reads and validates ICAO MRZ first. A self-hosted PaddleOCR-VL
    // service is used only as the fallback for older/non-MRZ documents and PDFs.
    'provider' => 'open_source',
    'local' => [
        'url' => env('PASSPORT_OCR_LOCAL_URL', 'http://127.0.0.1:8098/ocr'),
        'token' => env('PASSPORT_OCR_LOCAL_TOKEN', ''),
        'timeout' => env('PASSPORT_OCR_LOCAL_TIMEOUT', 150),
    ],
];
