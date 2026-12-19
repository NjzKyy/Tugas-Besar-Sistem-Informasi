<?php
declare(strict_types=1);

function uses_supabase_storage(): bool
{
    return getenv('SIAKADU_PDF_STORAGE') === 'supabase';
}

function supabase_pdf_request(string $method, string $name, ?string $pdf = null): string
{
    $url = rtrim((string) getenv('SUPABASE_URL'), '/');
    $key = (string) getenv('SUPABASE_SECRET_KEY');
    $bucket = (string) getenv('SUPABASE_STORAGE_BUCKET');

    if (!preg_match('~^https://[a-z0-9-]+\.supabase\.co$~', $url)
        || !str_starts_with($key, 'sb_secret_')
        || $bucket !== 'siakadu-pdf') {
        throw new RuntimeException('Konfigurasi penyimpanan PDF belum lengkap.');
    }
    if (!preg_match('/\A[A-Za-z0-9_-]+\.pdf\z/', $name)) {
        throw new RuntimeException('Nama objek PDF tidak valid.');
    }

    $objectPath = rawurlencode($bucket) . '/' . rawurlencode($name);
    $path = '/object/' . $objectPath;
    $headers = ['apikey: ' . $key];
    $body = null;

    if ($method === 'POST') {
        $headers[] = 'Content-Type: application/pdf';
        $headers[] = 'x-upsert: false';
        $body = $pdf;
    } elseif ($method === 'GET') {
        $path = '/object/authenticated/' . $objectPath;
    } elseif ($method === 'DELETE') {
        $path = '/object/' . rawurlencode($bucket);
        $headers[] = 'Content-Type: application/json';
        $body = json_encode(['prefixes' => [$name]], JSON_THROW_ON_ERROR);
    }

    $curl = curl_init($url . '/storage/v1' . $path);
    if ($curl === false) {
        throw new RuntimeException('Gagal menyiapkan koneksi penyimpanan PDF.');
    }

    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = $body;
    }

    try {
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    } finally {
        curl_close($curl);
    }

    if ($response === false || $status < 200 || $status >= 300) {
        throw new RuntimeException("Operasi penyimpanan PDF gagal ($method, HTTP $status).");
    }

    return $response;
}

function cleanup_request_pdf(string $name): void
{
    try {
        if (uses_supabase_storage()) {
            supabase_pdf_request('DELETE', $name);
            return;
        }

        $path = private_dir() . DIRECTORY_SEPARATOR . $name;
        if (is_file($path) && !unlink($path)) {
            throw new RuntimeException('Gagal menghapus PDF lokal.');
        }
    } catch (Throwable $error) {
        error_log('Pembersihan PDF gagal untuk ' . $name . ': ' . $error->getMessage());
    }
}