<?php
declare(strict_types=1);

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatRupiah(float|int|null $amount): string
{
    $num = (float)($amount ?? 0);
    return 'Rp ' . number_format($num, 0, ',', '.');
}

function formatTanggalIndo(?string $dateStr): string
{
    if (!$dateStr || trim($dateStr) === '') {
        $dateStr = date('Y-m-d');
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $y = date('Y', $ts);
    return $d . ' ' . ($bulan[$m] ?? '') . ' ' . $y;
}

function romanMonth(int $month): string
{
    $map = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
    ];
    return $map[$month] ?? 'I';
}

function terbilang(float|int $angka): string
{
    $angka = abs((int)round($angka));
    $huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    if ($angka < 12) {
        return $huruf[$angka];
    }
    if ($angka < 20) {
        return terbilang($angka - 10) . ' Belas';
    }
    if ($angka < 100) {
        return trim(terbilang((int)($angka / 10)) . ' Puluh ' . terbilang($angka % 10));
    }
    if ($angka < 200) {
        return trim('Seratus ' . terbilang($angka - 100));
    }
    if ($angka < 1000) {
        return trim(terbilang((int)($angka / 100)) . ' Ratus ' . terbilang($angka % 100));
    }
    if ($angka < 2000) {
        return trim('Seribu ' . terbilang($angka - 1000));
    }
    if ($angka < 1000000) {
        return trim(terbilang((int)($angka / 1000)) . ' Ribu ' . terbilang($angka % 1000));
    }
    if ($angka < 1000000000) {
        return trim(terbilang((int)($angka / 1000000)) . ' Juta ' . terbilang($angka % 1000000));
    }
    if ($angka < 1000000000000) {
        return trim(terbilang((int)($angka / 1000000000)) . ' Miliar ' . terbilang($angka % 1000000000));
    }
    return (string)$angka;
}

function generateLeadCode(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "LEAD-$year-";
    $stmt = $pdo->prepare("SELECT lead_code FROM customers WHERE lead_code LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $nextNum = 1;
    if ($last && preg_match('/(\d+)$/', $last, $m)) {
        $nextNum = (int)$m[1] + 1;
    }
    return $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
}

function generateCustomerCid(PDO $pdo, string $brandCode, string $segment): string
{
    $segCode = match ($segment) {
        'Sekolah' => 'EDU',
        'Hotel' => 'HTL',
        'Mitra Reseller' => 'RSL',
        'POP' => 'POP',
        default => 'CRP',
    };
    $ym = date('ym');
    $count = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE customer_cid != ''")->fetchColumn() + 1;
    return strtoupper($brandCode) . '-' . $segCode . '-' . $ym . str_pad((string)$count, 3, '0', STR_PAD_LEFT);
}

function getLetterTypeMeta(string $letterType): array
{
    $map = [
        'intro' => ['code' => 'SPK-PNW', 'label' => 'Surat Pengantar & Perkenalan'],
        'pricelist' => ['code' => 'LST-HRG', 'label' => 'Penawaran List Harga Resmi'],
        'quotation' => ['code' => 'SPH', 'label' => 'Surat Penawaran Harga Resmi'],
        'survey_request' => ['code' => 'ST-SRV', 'label' => 'Surat Permohonan / Tugas Survei'],
        'survey_result' => ['code' => 'BHS', 'label' => 'Berita Hasil Survei Teknis'],
        'pks' => ['code' => 'PKS', 'label' => 'Perjanjian Kerja Sama (Kontrak)'],
        'spk_activation' => ['code' => 'SPK-AKT', 'label' => 'Surat Perintah Kerja Aktivasi'],
        'bast' => ['code' => 'BAST', 'label' => 'Berita Acara Serah Terima & Aktivasi'],
        'invoice' => ['code' => 'INV', 'label' => 'Proforma Invoice / Tagihan Awal'],
        'service_change' => ['code' => 'ADD-UBH', 'label' => 'Surat Perubahan Paket (Upgrade / Downgrade)'],
    ];
    return $map[$letterType] ?? ['code' => 'SRT', 'label' => 'Surat Resmi'];
}

function generateLetterNumber(PDO $pdo, string $letterType, string $brandCode, string $dateStr): string
{
    $meta = getLetterTypeMeta($letterType);
    $ts = strtotime($dateStr) ?: time();
    $roman = romanMonth((int)date('n', $ts));
    $year = date('Y', $ts);
    $count = (int)$pdo->query("SELECT COUNT(*) FROM letters")->fetchColumn() + 1;
    $seq = str_pad((string)$count, 3, '0', STR_PAD_LEFT);
    $brand = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $brandCode) ?: 'ISP');
    $candidate = "$seq/{$meta['code']}-$brand/$roman/$year";

    // Ensure uniqueness if some letters were deleted
    $check = $pdo->prepare("SELECT COUNT(*) FROM letters WHERE letter_number = ?");
    while (true) {
        $check->execute([$candidate]);
        if ((int)$check->fetchColumn() === 0) {
            return $candidate;
        }
        $count++;
        $seq = str_pad((string)$count, 3, '0', STR_PAD_LEFT);
        $candidate = "$seq/{$meta['code']}-$brand/$roman/$year";
    }
}

function computePricingSummary(array $customer, ?array $package = null): array
{
    $mrcBase = (float)($customer['estimated_mrc'] ?? 0);
    if ($mrcBase <= 0 && $package) {
        $mrcBase = (float)$package['mrc_price'];
    }
    $otcBase = (float)($customer['estimated_otc'] ?? 0);
    if ($otcBase <= 0 && $package) {
        $otcBase = (float)$package['otc_price'];
    }

    $discountPct = max(0.0, min(50.0, (float)($customer['discount_percent'] ?? 0)));
    $discountAmount = $mrcBase * ($discountPct / 100.0);
    $mrcNet = max(0.0, $mrcBase - $discountAmount);
    $ppnMrc = $mrcNet * 0.11;
    $ppnOtc = $otcBase * 0.11;
    $mrcTotal = $mrcNet + $ppnMrc;
    $otcTotal = $otcBase + $ppnOtc;
    $firstPaymentTotal = $mrcTotal + $otcTotal;

    return [
        'mrc_base' => $mrcBase,
        'discount_pct' => $discountPct,
        'discount_amount' => $discountAmount,
        'mrc_net' => $mrcNet,
        'ppn_mrc' => $ppnMrc,
        'mrc_total' => $mrcTotal,
        'otc_base' => $otcBase,
        'ppn_otc' => $ppnOtc,
        'otc_total' => $otcTotal,
        'first_payment_total' => $firstPaymentTotal,
    ];
}

function parseNullableCoord(mixed $val): ?float
{
    if ($val === null) return null;
    $str = trim((string)$val);
    if ($str === '' || !is_numeric($str)) return null;
    $num = (float)$str;
    if ($num < -180.0 || $num > 180.0) return null;
    return round($num, 6);
}

function formatCoordPair(mixed $lat, mixed $lng): string
{
    if ($lat === null || $lat === '' || $lng === null || $lng === '') {
        return '-';
    }
    return number_format((float)$lat, 6, '.', '') . ', ' . number_format((float)$lng, 6, '.', '');
}

function calculateDistanceMeters(mixed $lat1, mixed $lng1, mixed $lat2, mixed $lng2): ?int
{
    if ($lat1 === null || $lat1 === '' || $lng1 === null || $lng1 === '' || $lat2 === null || $lat2 === '' || $lng2 === null || $lng2 === '') {
        return null;
    }
    $r = 6371000.0;
    $dLat = deg2rad((float)$lat2 - (float)$lat1);
    $dLng = deg2rad((float)$lng2 - (float)$lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad((float)$lat1)) * cos(deg2rad((float)$lat2)) * (sin($dLng / 2) ** 2);
    $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    return (int)round($r * $c);
}
