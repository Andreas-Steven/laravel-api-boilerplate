<?php

declare(strict_types=1);

return [
    'auth.header_missing' => 'Header otorisasi tidak ditemukan',
    'auth.invalid_audience' => 'Target (audience) token tidak valid',
    'auth.invalid_issuer' => 'Penerbit (issuer) token tidak valid',
    'auth.invalid_token' => 'Token akses tidak valid atau telah kedaluwarsa',
    'auth.missing_claim' => 'Token tidak memiliki klaim yang diperlukan: {claim}',
    'factory.detail_info.uninitialized_state' => 'Kesalahan internal: Factory belum diinisialisasi. Anda harus memanggil {methods} sebelum melakukan operasi ini.',
    'http.forbidden' => 'Anda tidak memiliki izin untuk mengakses sumber daya ini',
    'http.missing_request_params' => 'Permintaan tidak valid. Parameter wajib tidak ditemukan.',
    'lock_version.invalid_negative' => 'Lock version tidak boleh negatif: {value}',
    'optimistic.lock.failed' => 'Data {resource} telah dimodifikasi oleh pengguna lain. Silakan refresh dan coba lagi.',
    'pagination.invalid_parameter' => 'Parameter "{parameter}" tidak valid',
    'rate_limit.exceeded' => 'Terlalu banyak permintaan. Silakan coba lagi setelah {seconds} detik',
    'resource.modification_denied_on_deleted' => 'Tindakan dilarang: Operasi yang diminta tidak dapat dilakukan karena {resource} ditandai sebagai "{status}".',
    'resource.not_found' => 'Data {resource} dengan {field}: {value} tidak ditemukan',
    'resource.status_already_set' => 'Tidak dapat memperbarui {resource}. Status sudah bernilai "{current_status}"',
    'resource.update_not_allowed_by_status' => 'Perubahan data tidak diizinkan untuk {resource} saat berstatus "{current_status}"',
];
