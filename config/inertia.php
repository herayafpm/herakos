<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Halaman Inertia
    |--------------------------------------------------------------------------
    |
    | Proyek ini menyimpan komponen halaman di `resources/js/Pages` (huruf
    | kapital). Path ini dipakai Inertia saat memeriksa keberadaan komponen
    | halaman pada test (`assertInertia`); default package memakai `js/pages`
    | sehingga test bisa gagal di filesystem yang case-sensitive (Linux/CI).
    |
    */

    'pages' => [

        'ensure_pages_exist' => false,

        'paths' => [
            resource_path('js/Pages'),
        ],

        'extensions' => [
            'js',
            'jsx',
            'svelte',
            'ts',
            'tsx',
            'vue',
        ],

    ],

];
