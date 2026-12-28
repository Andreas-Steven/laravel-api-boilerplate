<?php

declare(strict_types=1);

return [
    'exists.already_exists' => '{resource} dengan nilai "{value}" sudah ada sebelumnya',
    'input_sanitizer.array_too_large' => 'Array melebihi ukuran maksimum yang diizinkan {max_size} elemen.',
    'input_sanitizer.float_overflow' => 'Nilai di luar rentang. It must be between {min_value} and {max_value}.',
    'input_sanitizer.input_structure_too_deep' => 'Struktur input terlalu dalam. Kedalaman saat ini {depth}, namun batas maksimum adalah {max_depth}.',
    'input_sanitizer.input_too_long' => 'Input terlalu panjang. Panjang saat ini {length}, namun batas maksimum adalah {max_length}.',
    'input_sanitizer.integer_overflow' => 'Nilai di luar rentang. It must be between {min_value} and {max_value}.',
    'input_sanitizer.invalid_array_key' => 'Kunci array {key} berisi karakter atau format yang tidak valid.',
    'input_sanitizer.invalid_array_key_length' => 'Kunci array terlalu panjang. Panjang maksimum yang diizinkan untuk kunci adalah {max_length} karakter,',
    'input_sanitizer.invalid_array_key_type' => 'Kunci array memiliki tipe yang tidak valid. Kunci harus berupa string atau integer.',
    'input_sanitizer.invalid_encoding' => 'Input berisi enkripsi yang tidak valid. Enkripsi saat ini {encoding}.',
    'request.unknown_parameters' => 'Parameter tidak dikenal: {unknown_keys}. Parameter yang diizinkan: {allowed_keys}',
    'resource.not_deleted' => '{resource} data tidak dalam status "Deleted"',
    'status.deletion_restricted' => '{resource} dengan ID {id} tidak dapat dihapus saat berada dalam status "{status}".',
    'status.invalid_on_creation' => '{resource} harus berstatus "active" atau "draft" untuk melanjutkan pembuatan',
    'status.invalid_transition' => 'Tidak dapat memperbarui {resource} dari status "{from}" ke "{to}"',
];
