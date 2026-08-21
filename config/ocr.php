<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ejecutable de Tesseract
    |--------------------------------------------------------------------------
    */

    'tesseract_path' => env(
        'OCR_TESSERACT_PATH',
        'C:/Program Files/Tesseract-OCR/tesseract.exe'
    ),

    /*
    |--------------------------------------------------------------------------
    | Idiomas
    |--------------------------------------------------------------------------
    |
    | spa = espanol, eng = ingles. Puedes combinar idiomas con spa+eng.
    |
    */

    'language' => env('OCR_TESSERACT_LANG', 'spa+eng'),

    /*
    |--------------------------------------------------------------------------
    | Modos de pagina
    |--------------------------------------------------------------------------
    |
    | Se prueban varios modos porque los tickets pueden venir torcidos, angostos
    | o con texto separado en columnas.
    |
    */

    'psm_modes' => [6, 4, 11],

    'timeout' => 60,

];
