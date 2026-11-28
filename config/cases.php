<?php

/*
|--------------------------------------------------------------------------
| Modul Diagnosis Kasus (Fase 2)
|--------------------------------------------------------------------------
|
| Symptom adalah master statis (label ada di lang/cases.php); item checklist
| per gejala di-seed ke database dan dikelola superadmin di Fase 4.
|
*/

return [

    // Kunci gejala yang dipilih pada kasus (array, bisa lebih dari satu).
    'symptoms' => [
        'peeling',
        'cracking',
        'fading',
        'chalking',
        'bubbling',
        'wrinkling',
        'mold',
        'stain',
    ],

    // Jawaban checklist: ya / tidak / tidak tahu.
    'answers' => ['yes', 'no', 'na'],

    'photo_collection' => 'photos',

    // Batas upload foto (dipakai di validasi + ditampilkan di form).
    'max_photos' => 6,
    'max_photo_kb' => 2048,

];
