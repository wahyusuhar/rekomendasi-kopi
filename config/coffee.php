<?php

return [

    /*
    | Urutan atribut ini adalah urutan vektor preferensi, profil kopi, dan bobot di seluruh sistem.
    */
    'attributes' => [
        'acidity' => 'Asam',
        'bitterness' => 'Pahit',
        'sweetness' => 'Manis',
        'body' => 'Body',
        'aroma' => 'Aroma',
        'aftertaste' => 'Aftertaste',
    ],

    'scale' => [
        'min' => 1,
        'max' => 5,
    ],

    /*
    | Label ujung skala preferensi rasa (Kuesioner 1 Bagian B): tingkat intensitas per atribut, bukan suka/tidak suka.
    */
    'scale_labels' => [
        'acidity' => ['low' => 'Tidak asam', 'high' => 'Sangat asam'],
        'bitterness' => ['low' => 'Tidak pahit', 'high' => 'Sangat pahit'],
        'sweetness' => ['low' => 'Tidak manis', 'high' => 'Sangat manis'],
        'body' => ['low' => 'Sangat ringan', 'high' => 'Sangat pekat'],
        'aroma' => ['low' => 'Sangat lemah', 'high' => 'Sangat kuat'],
        'aftertaste' => ['low' => 'Sangat singkat', 'high' => 'Sangat lama'],
    ],

    /*
    | Opsi Kuesioner 1 Bagian A (draf, menunggu persetujuan dosen).
    | Kunci serving_preference dirujuk oleh "penyajian terkait" pada segmen, dipakai sebagai pemecah seri saat menentukan segmen.
    */
    'questionnaire_a' => [
        'age' => ['17–20', '21–25', '26–30', '31–40', '> 40'],
        'gender' => ['Laki-laki', 'Perempuan'],
        'occupation' => ['Pelajar/Mahasiswa', 'Karyawan', 'Wiraswasta', 'Lainnya'],
        'frequency' => ['Jarang (< 1x seminggu)', '1–3x seminggu', '4–6x seminggu', 'Setiap hari'],
        'serving_preference' => [
            'kopi_hitam' => 'Kopi hitam (tubruk/americano)',
            'espresso' => 'Espresso',
            'manual_brew' => 'Manual brew',
            'kopi_susu' => 'Kopi susu / latte',
            'lainnya' => 'Lainnya',
        ],
        'bean_preference' => ['Arabika', 'Robusta', 'Tidak tahu', 'Tidak ada preferensi'],
    ],

    /*
    | Skala Likert Kuesioner 2 (draf, menunggu persetujuan dosen).
    */
    'satisfaction_scale' => [
        1 => ['short' => 'STS', 'label' => 'Sangat Tidak Setuju'],
        2 => ['short' => 'TS', 'label' => 'Tidak Setuju'],
        3 => ['short' => 'N', 'label' => 'Netral'],
        4 => ['short' => 'S', 'label' => 'Setuju'],
        5 => ['short' => 'SS', 'label' => 'Sangat Setuju'],
    ],

    /*
    | Kategori indeks kepuasan (persen): indeks >= min masuk kategori tersebut.
    */
    'satisfaction_categories' => [
        ['min' => 0, 'label' => 'Sangat Tidak Puas'],
        ['min' => 20, 'label' => 'Tidak Puas'],
        ['min' => 40, 'label' => 'Cukup Puas'],
        ['min' => 60, 'label' => 'Puas'],
        ['min' => 80, 'label' => 'Sangat Puas'],
    ],

];
