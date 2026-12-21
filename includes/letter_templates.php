<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Render official letterhead (Kop Surat) + signature + full document HTML for 8 B2B ISP letter types.
 */
function formatCustomBulletsHtml(array|string $bullets): string
{
    $lines = is_array($bullets) ? $bullets : preg_split('/\r\n|\r|\n/', (string)$bullets);
    $out = '';
    foreach ($lines as $raw) {
        $line = trim((string)$raw);
        if ($line === '') continue;
        $line = preg_replace('/^[\-\*\•]+\s*/u', '', $line);
        $colonPos = strpos($line, ':');
        if ($colonPos !== false && $colonPos > 0 && $colonPos <= 70) {
            $head = e(trim(substr($line, 0, $colonPos + 1)));
            $rest = e(trim(substr($line, $colonPos + 1)));
            $out .= "<li><strong>{$head}</strong> {$rest}</li>\n";
        } else {
            $out .= '<li>' . e($line) . "</li>\n";
        }
    }
    return $out;
}

function getSegmentPitchLines(string $segment): array
{
    $pitch = getSegmentPitch($segment);
    $lines = [];
    if (preg_match_all('/<li>([\s\S]*?)<\/li>/i', $pitch['bullets_html'], $matches)) {
        foreach ($matches[1] as $itemHtml) {
            $text = html_entity_decode(trim(preg_replace('/\s+/', ' ', strip_tags($itemHtml))), ENT_QUOTES, 'UTF-8');
            if ($text !== '') $lines[] = $text;
        }
    }
    return [
        'intro_paragraph' => $pitch['intro_paragraph'],
        'bullets' => $lines,
    ];
}

function buildProfessionalLetter(
    string $letterType,
    array $company,
    array $customer,
    ?array $package,
    ?array $coverage,
    string $letterNumber,
    string $letterDate,
    string $validUntil = '',
    string $customNotes = '',
    array $overrides = []
): array {
    $pricing = computePricingSummary($customer, $package);
    $tglIndo = formatTanggalIndo($letterDate);
    $validIndo = $validUntil ? formatTanggalIndo($validUntil) : formatTanggalIndo(date('Y-m-d', strtotime($letterDate . ' +14 days')));
    $city = $company['city'] ?: 'Jakarta';
    $primary = $company['primary_color'] ?: '#1e3a8a';
    $brandInitials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $company['brand_code'] ?: $company['company_name']), 0, 3));

    $pkgName = $package['name'] ?? ("Layanan Internet Korporat " . ($customer['bandwidth_need_mbps'] ?? 100) . " Mbps");
    $pkgType = $package['service_type'] ?? 'Dedicated Fiber Optic 1:1';
    $pkgRatio = $package['ratio'] ?? '1:1';
    $pkgSla = $package['sla_percent'] ?? 99.8;
    $pkgIpCount = $package['ip_public_count'] ?? 1;
    $bw = (int)($customer['bandwidth_need_mbps'] ?: ($package['bandwidth_mbps'] ?? 100));
    $contractMonths = (int)($customer['contract_months'] ?: ($package['contract_months'] ?? 12));
    $features = $package['features'] ?? 'Koneksi Fiber Optic Full-Duplex, IP Public Static, Monitoring NOC 24/7, Router Dipinjamkan';

    $segment = $customer['segment'] ?: 'Perusahaan Swasta';
    $segmentPitch = getSegmentPitch($segment);

    $allPresets = [];
    if (!empty($company['custom_letter_presets'])) {
        $decoded = is_array($company['custom_letter_presets'])
            ? $company['custom_letter_presets']
            : json_decode((string)$company['custom_letter_presets'], true);
        if (is_array($decoded)) $allPresets = $decoded;
    }
    $segPreset = is_array($allPresets[$segment] ?? null) ? $allPresets[$segment] : [];

    $ovSubject = trim((string)($overrides['subject'] ?? ''));
    $ovHighlightTitle = trim((string)($overrides['highlight_title'] ?? ''));
    $ovIntroParagraph = trim((string)($overrides['intro_paragraph'] ?? ''));
    $ovBullets = $overrides['bullets'] ?? null;

    $resolvedIntroParagraph = $ovIntroParagraph !== ''
        ? nl2br(e($ovIntroParagraph))
        : (!empty($segPreset['intro_paragraph']) ? nl2br(e((string)$segPreset['intro_paragraph'])) : $segmentPitch['intro_paragraph']);

    $resolvedBulletsHtml = '';
    if (is_array($ovBullets) && count($ovBullets) > 0) {
        $resolvedBulletsHtml = formatCustomBulletsHtml($ovBullets);
    } elseif (is_string($ovBullets) && trim($ovBullets) !== '') {
        $resolvedBulletsHtml = formatCustomBulletsHtml($ovBullets);
    } elseif (!empty($segPreset['bullets'])) {
        $resolvedBulletsHtml = formatCustomBulletsHtml($segPreset['bullets']);
    } else {
        $resolvedBulletsHtml = $segmentPitch['bullets_html'];
    }

    $picName = e($customer['pic_name']);
    $picTitle = e($customer['pic_title'] ?: 'Pimpinan / Penanggung Jawab');
    $custCompany = e($customer['company_name']);
    $addrParts = array_values(array_filter(
        [trim((string)($customer['address'] ?? '')), trim((string)($customer['city'] ?? ''))],
        fn($x) => $x !== '' && $x !== '-'
    ));
    $custAddr = e($addrParts ? implode(', ', $addrParts) : ($customer['city'] ?: '-'));
    $odpInfo = $coverage ? e($coverage['area_code'] . ' (' . $coverage['pop_name'] . ')') : 'POP Terdekat';
    $custCoord = formatCoordPair($customer['latitude'] ?? null, $customer['longitude'] ?? null);
    $odpCoord = $coverage ? formatCoordPair($coverage['latitude'] ?? null, $coverage['longitude'] ?? null) : '-';
    $calcDist = $coverage ? calculateDistanceMeters($customer['latitude'] ?? null, $customer['longitude'] ?? null, $coverage['latitude'] ?? null, $coverage['longitude'] ?? null) : null;
    $coordLine = $custCoord !== '-' ? "<code>" . e($custCoord) . "</code>" : "Belum dipetakan";
    $odpCoordLine = $odpCoord !== '-' ? " (Koordinat: <code>" . e($odpCoord) . "</code>)" : "";

    $rawHighlightTemplate = $ovHighlightTitle !== ''
        ? $ovHighlightTitle
        : (!empty($segPreset['highlight_title']) ? (string)$segPreset['highlight_title'] : 'Keunggulan Layanan {brand} untuk {pelanggan}:');
    $resolvedHighlightTitle = str_replace(
        ['{pelanggan}', '{brand}'],
        [$custCompany, e($company['company_name'])],
        e($rawHighlightTemplate)
    );

    $kopSurat = renderKopSurat($company, $primary, $brandInitials);
    $stampSvg = renderDigitalStamp($company['company_name'], $letterNumber, $primary);

    $subject = '';
    $bodyHtml = '';

    switch ($letterType) {
        case 'intro':
            $defaultIntroSubject = !empty($segPreset['subject_template'])
                ? str_replace(['{pelanggan}', '{brand}'], [$customer['company_name'], $company['company_name']], (string)$segPreset['subject_template'])
                : ("Surat Perkenalan & Profil Layanan Internet Fiber Optik untuk " . $customer['company_name']);
            $subject = $ovSubject !== '' ? $ovSubject : $defaultIntroSubject;
            $nibTxt = trim((string)($company['nib'] ?? '')) ?: '-';
            $salesPic = trim((string)($customer['assigned_sales'] ?? '')) ?: (string)($company['sales_manager_name'] ?? 'Tim Corporate Sales');
            $waContact = trim((string)($company['whatsapp'] ?: ($company['phone'] ?? '-')));
            $emailContact = trim((string)($company['email'] ?? '-'));
            $custCity = trim((string)($customer['city'] ?? '')) ?: 'Area Layanan';
            $serviceScope = "Dedicated Fiber Optic 1:1 & Broadband Korporat";
            $bodyHtml = "
                <div class=\"doc-intro-wrap\">
                " . renderLetterHeaderBlock($letterNumber, '1 (Satu) Berkas Profil Perusahaan & Layanan', $subject, $city, $tglIndo, $picName, $picTitle, $custCompany, $custAddr) . "
                <div class=\"doc-body doc-intro-body\">
                    <p>Dengan hormat,</p>
                    <p>Bersama surat ini, kami dari <strong>" . e($company['legal_name']) . " (" . e($company['company_name']) . ")</strong>, Penyelenggara Jasa Akses Internet (ISP) dan infrastruktur jaringan telekomunikasi korporat berizin resmi (NIB: <code>" . e($nibTxt) . "</code>), bermaksud memperkenalkan perusahaan serta solusi konektivitas internet Fiber Optik berkecepatan tinggi untuk mendukung operasional sektor <strong>" . e($segment) . "</strong>.</p>
                    <p>{$resolvedIntroParagraph}</p>

                    <div class=\"doc-intro-grid\">
                        <div class=\"doc-intro-card\">
                            <div class=\"doc-intro-k\">Portofolio Layanan</div>
                            <div class=\"doc-intro-v\">" . e($serviceScope) . "</div>
                        </div>
                        <div class=\"doc-intro-card\">
                            <div class=\"doc-intro-k\">Komitmen Jaringan</div>
                            <div class=\"doc-intro-v\">SLA up to " . e((string)$pkgSla) . "% &bull; NOC 24/7</div>
                        </div>
                        <div class=\"doc-intro-card\">
                            <div class=\"doc-intro-k\">Kesiapan Wilayah</div>
                            <div class=\"doc-intro-v\">Tercakup Area " . e($custCity) . "</div>
                        </div>
                    </div>

                    <div class=\"doc-highlight-box\">
                        <div class=\"doc-box-title\">{$resolvedHighlightTitle}</div>
                        <ul class=\"doc-list\">
                            {$resolvedBulletsHtml}
                        </ul>
                    </div>

                    <div class=\"doc-intro-cta\">
                        <div>
                            <strong>Tindak Lanjut &amp; Survei Teknis Gratis</strong>
                            <div>Kami siap menjadwalkan audiensi singkat atau <em>survei kelayakan jalur Fiber Optik gratis tanpa komitmen</em> di lokasi {$custCompany}.</div>
                        </div>
                        <div class=\"doc-intro-contact\">
                            <div><span>PIC Sales:</span> <strong>" . e($salesPic) . "</strong></div>
                            <div><span>Telp / WA:</span> <strong>" . e($waContact) . "</strong></div>
                            <div><span>Email:</span> <strong>" . e($emailContact) . "</strong></div>
                        </div>
                    </div>

                    " . ($customNotes ? "<p><strong>Catatan Tambahan:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                    <p>Demikian surat pengantar ini kami sampaikan. Atas perhatian dan kesempatan kerja sama yang diberikan, kami ucapkan terima kasih.</p>
                </div>
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false) . "
                </div>
            ";
            break;

        case 'pricelist':
            $subject = $ovSubject !== '' ? $ovSubject : ("Penawaran Daftar Harga Layanan Internet Fiber Optik - " . $customer['company_name']);
            $plPackages = is_array($overrides['pricelist_packages'] ?? null) ? $overrides['pricelist_packages'] : [];
            $includePpn = !array_key_exists('include_ppn', $overrides) || !empty($overrides['include_ppn']);
            $plDiscount = max(0.0, min(50.0, (float)($overrides['discount_pct'] ?? 0)));
            $otcMode = (string)($overrides['otc_mode'] ?? 'package');
            $otcFlat = max(0.0, (float)($overrides['otc_flat'] ?? 0));
            $otcRatePerM = max(0.0, (float)($overrides['otc_rate_per_m'] ?? 15000));
            $otcFreeM = max(0, (int)($overrides['otc_free_m'] ?? 0));
            $otcEstM = max(0, (int)($overrides['otc_est_m'] ?? 150));
            $showOtcPpn = !array_key_exists('show_otc_ppn', $overrides) || !empty($overrides['show_otc_ppn']);
            $customOtcMap = is_array($overrides['custom_otc_map'] ?? null) ? $overrides['custom_otc_map'] : [];

            $rowsHtml = '';
            foreach ($plPackages as $idx => $pItem) {
                $pIdKey = (string)($pItem['id'] ?? '');
                $pName = e((string)($pItem['name'] ?? 'Paket Internet'));
                $up = (int)($pItem['upload_mbps'] ?? ($pItem['bandwidth_mbps'] ?? 100));
                $down = (int)($pItem['download_mbps'] ?? ($pItem['bandwidth_mbps'] ?? 100));
                $mrcBaseItem = (float)($pItem['mrc_price'] ?? 0);
                $mrcNetItem = $mrcBaseItem * (1 - $plDiscount / 100.0);
                $mrcWithPpnItem = $mrcNetItem * 1.11;

                if ($otcMode === 'flat') {
                    $otcItem = $otcFlat;
                } elseif ($otcMode === 'per_meter') {
                    $otcItem = $otcFlat + max(0, $otcEstM - $otcFreeM) * $otcRatePerM;
                } elseif ($pIdKey !== '' && array_key_exists($pIdKey, $customOtcMap)) {
                    $otcItem = max(0.0, (float)$customOtcMap[$pIdKey]);
                } else {
                    if (($pItem['otc_mode'] ?? 'flat') === 'per_meter') {
                        $pBase = (float)($pItem['otc_price'] ?? 0);
                        $pDefM = (int)($pItem['otc_default_meters'] ?? 150);
                        $pFreeM = (int)($pItem['otc_free_meters'] ?? 0);
                        $pRate = (float)($pItem['otc_per_meter'] ?? 0);
                        $otcItem = $pBase + max(0, $pDefM - $pFreeM) * $pRate;
                    } else {
                        $otcItem = (float)($pItem['otc_price'] ?? 0);
                    }
                }

                $upLbl = $up >= 1000 ? (rtrim(rtrim(number_format($up / 1000, 1, '.', ''), '0'), '.') . ' Gbps') : ($up . ' Mbps');
                $downLbl = $down >= 1000 ? (rtrim(rtrim(number_format($down / 1000, 1, '.', ''), '0'), '.') . ' Gbps') : ($down . ' Mbps');

                $ppnCol = $includePpn
                    ? "<td class=\"text-right doc-nowrap\"><strong>" . formatRupiah($mrcWithPpnItem) . "</strong></td>"
                    : "";

                $mrcSubNote = $plDiscount > 0
                    ? "<br><small style=\"color:#059669;\">Diskon " . number_format($plDiscount, 0) . "% dari " . formatRupiah($mrcBaseItem) . "</small>"
                    : "";

                if ($otcItem <= 0) {
                    $otcCellHtml = "<strong style=\"color:#059669;\">Gratis / Rp 0</strong>";
                } else {
                    $otcCellHtml = "<strong>" . formatRupiah($otcItem) . "</strong>"
                        . ($showOtcPpn ? "<br><small style=\"color:#475569;\">+PPN: " . formatRupiah($otcItem * 1.11) . "</small>" : "");
                }

                $rowsHtml .= "
                    <tr>
                        <td class=\"text-center\">" . ($idx + 1) . "</td>
                        <td><strong>{$pName}</strong></td>
                        <td class=\"text-center doc-nowrap\">&uarr; {$upLbl} / &darr; {$downLbl}</td>
                        <td class=\"text-right doc-nowrap\"><strong>" . formatRupiah($mrcNetItem) . "</strong>{$mrcSubNote}</td>
                        {$ppnCol}
                        <td class=\"text-right doc-nowrap\">{$otcCellHtml}</td>
                    </tr>
                ";
            }
            if ($rowsHtml === '') {
                $rowsHtml = "<tr><td colspan=\"" . ($includePpn ? 6 : 5) . "\" class=\"text-center\">Belum ada paket yang dipilih.</td></tr>";
            }

            $ppnHeader = $includePpn ? "<th style=\"width:18%\" class=\"text-right\">+ PPN 11% / Bln</th>" : "";
            $ppnClause = $includePpn
                ? "Kolom <strong>+ PPN 11% / Bln</strong> sudah termasuk pajak PPN sesuai ketentuan yang berlaku."
                : "Harga bulanan (MRC) dan instalasi (OTC) di atas belum termasuk PPN 11%.";

            if ($otcMode === 'flat') {
                $flatCalc = $otcFlat <= 0
                    ? "<strong style=\"color:#059669;\">Gratis (Promo Khusus)</strong>"
                    : "<strong>" . formatRupiah($otcFlat) . "</strong>" . ($showOtcPpn ? " (+PPN 11%: <strong>" . formatRupiah($otcFlat * 1.11) . "</strong>)" : " (belum termasuk PPN 11%)");
                $otcSummaryText = "Skema Biaya Instalasi / OTC Sekali Bayar (Flat): {$flatCalc}.";
            } elseif ($otcMode === 'per_meter') {
                $pmTotal = $otcFlat + max(0, $otcEstM - $otcFreeM) * $otcRatePerM;
                $freeTxt = $otcFreeM > 0 ? " (gratis {$otcFreeM}m awal)" : "";
                $otcSummaryText = "Skema OTC Per Meter: Biaya Dasar <strong>" . formatRupiah($otcFlat) . "</strong> + <strong>" . formatRupiah($otcRatePerM) . "/meter</strong>{$freeTxt} &mdash; Estimasi tarikan {$otcEstM}m: <strong>" . formatRupiah($pmTotal) . "</strong>" . ($showOtcPpn ? " (+PPN 11%: <strong>" . formatRupiah($pmTotal * 1.11) . "</strong>)" : "") . ".";
            } else {
                $otcSummaryText = "Biaya Instalasi / OTC Sekali Bayar tercantum pada kolom <strong>Biaya OTC</strong> masing-masing paket di tabel atas" . ($showOtcPpn ? " beserta estimasi +PPN 11%." : " (belum termasuk PPN 11%).");
            }

            $bodyHtml = "
                <div class=\"doc-pricelist-wrap\">
                " . renderLetterHeaderBlock($letterNumber, '1 (Satu) Lembar Daftar Tarif Paket & Biaya OTC', $subject, $city, $tglIndo, $picName, $picTitle, $custCompany, $custAddr) . "
                <div class=\"doc-body doc-pricelist-body\">
                    <p>Dengan hormat,</p>
                    <p>Menindaklanjuti penjajakan kebutuhan konektivitas di <strong>{$custCompany}</strong>, bersama ini kami sampaikan <strong>Penawaran Daftar Harga Resmi (Rate Card)</strong> layanan internet Fiber Optik " . e($company['company_name']) . " beserta rincian biaya instalasi (OTC):</p>

                    <table class=\"doc-table\">
                        <thead>
                            <tr>
                                <th style=\"width:5%\" class=\"text-center\">No</th>
                                <th style=\"width:29%\">Nama Paket Layanan</th>
                                <th style=\"width:17%\" class=\"text-center\">Upload / Download</th>
                                <th style=\"width:17%\" class=\"text-right\">Harga / Bulan</th>
                                {$ppnHeader}
                                <th style=\"width:18%\" class=\"text-right\">Biaya OTC</th>
                            </tr>
                        </thead>
                        <tbody>
                            {$rowsHtml}
                        </tbody>
                    </table>

                    <div class=\"doc-otc-box\">
                        <div class=\"doc-box-title\">Lampiran Rincian Biaya Instalasi (One-Time Charge / OTC):</div>
                        <div class=\"doc-otc-text\">{$otcSummaryText}</div>
                        <div class=\"doc-otc-sub\"><strong>Cakupan Pekerjaan OTC:</strong> Penarikan kabel Fiber Optic ke titik router, terminasi OTB/ONT, penyambungan (<em>splicing</em>), konfigurasi perangkat awal, serta uji kelayakan NOC hingga layanan aktif.</div>
                    </div>

                    <div class=\"doc-highlight-box\">
                        <div class=\"doc-box-title\">Ketentuan Umum Penawaran List Harga:</div>
                        <ul class=\"doc-list\">
                            <li><strong>Kualitas Jaringan:</strong> Koneksi Fiber Optik penuh dengan pemantauan NOC 24/7 serta dukungan teknis cepat.</li>
                            <li><strong>Ketentuan Pajak &amp; Penyesuaian Lapangan:</strong> {$ppnClause} Nominal OTC final dikonfirmasi kembali sesuai hasil survei panjang tarikan kabel FO di lokasi.</li>
                            <li><strong>Masa Berlaku Tarif:</strong> Daftar harga ini berlaku hingga <strong>{$validIndo}</strong> dan dapat disesuaikan untuk kontrak kemitraan jangka panjang.</li>
                        </ul>
                    </div>

                    " . ($customNotes ? "<p><strong>Catatan Tambahan:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                    <p>Untuk menentukan kapasitas paling efisien dan penjadwalan survei teknis gratis di lokasi <strong>{$custCompany}</strong>, tim kami siap berdiskusi lebih lanjut.</p>
                </div>
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false) . "
                </div>
            ";
            break;

        case 'quotation':
            $subject = $ovSubject !== '' ? $ovSubject : ("Penawaran Harga Resmi Layanan Internet ({$pkgName}) - " . $customer['company_name']);
            $discountRow = $pricing['discount_pct'] > 0
                ? "<tr>
                    <td colspan=\"3\" class=\"text-right\">Diskon Khusus Kemitraan (" . number_format($pricing['discount_pct'], 0) . "%)</td>
                    <td class=\"text-right text-danger\">- " . formatRupiah($pricing['discount_amount']) . "</td>
                   </tr>"
                : "";
            $bodyHtml = "
                " . renderLetterHeaderBlock($letterNumber, '1 (Satu) Lampiran Rincian Teknis & SLA', $subject, $city, $tglIndo, $picName, $picTitle, $custCompany, $custAddr) . "
                <div class=\"doc-body\">
                    <p>Dengan hormat,</p>
                    <p>Menindaklanjuti kebutuhan konektivitas internet di <strong>{$custCompany}</strong> serta hasil evaluasi teknis awal kami, bersama ini kami sampaikan <strong>Surat Penawaran Harga Resmi</strong> layanan internet korporat dengan rincian sebagai berikut:</p>

                    <table class=\"doc-table\">
                        <thead>
                            <tr>
                                <th style=\"width:6%\">No</th>
                                <th style=\"width:48%\">Deskripsi Layanan & Spesifikasi</th>
                                <th style=\"width:22%\">Periode / Satuan</th>
                                <th style=\"width:24%\" class=\"text-right\">Biaya (IDR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class=\"text-center\">1</td>
                                <td>
                                    <strong>" . e($pkgName) . "</strong><br>
                                    <small>Tipe: " . e($pkgType) . " | Bandwidth: <strong>{$bw} Mbps</strong> (Rasio {$pkgRatio})<br>
                                    SLA: <strong>{$pkgSla}%</strong> | IP Public Static: {$pkgIpCount} IP | Kontrak: {$contractMonths} Bulan</small>
                                </td>
                                <td>Biaya Bulanan (MRC)</td>
                                <td class=\"text-right\"><strong>" . formatRupiah($pricing['mrc_base']) . "</strong></td>
                            </tr>
                            {$discountRow}
                            <tr>
                                <td class=\"text-center\">2</td>
                                <td>
                                    <strong>Biaya Instalasi, Penarikan FO & Konfigurasi Perangkat</strong><br>
                                    <small>" . (($customer['install_otc_mode'] ?? 'flat') === 'per_meter' ? ('Skema per meter: tarikan ' . (int)($customer['install_cable_m'] ?? 0) . 'm @ ' . formatRupiah((float)($customer['install_rate_per_m'] ?? 0)) . '/m' . ((int)($customer['install_free_m'] ?? 0) > 0 ? ' (gratis ' . (int)$customer['install_free_m'] . 'm awal)' : '')) : 'Termasuk penarikan kabel Fiber Optic, terminasi OTB/ONT, & integrasi router utama') . "</small>
                                </td>
                                <td>" . (($customer['install_otc_mode'] ?? 'flat') === 'per_meter' ? ((int)($customer['install_cable_m'] ?? 0) . ' m') : 'Sekali Bayar (OTC)') . "</td>
                                <td class=\"text-right\"><strong>" . formatRupiah($pricing['otc_base']) . "</strong></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan=\"3\" class=\"text-right\">Subtotal Biaya Bulanan (MRC Nett)</td>
                                <td class=\"text-right\">" . formatRupiah($pricing['mrc_net']) . "</td>
                            </tr>
                            <tr>
                                <td colspan=\"3\" class=\"text-right\">PPN 11% atas Biaya Bulanan</td>
                                <td class=\"text-right\">" . formatRupiah($pricing['ppn_mrc']) . "</td>
                            </tr>
                            <tr class=\"doc-total-row\">
                                <td colspan=\"3\" class=\"text-right\"><strong>TOTAL TAGIHAN BULANAN (Termasuk PPN 11%)</strong></td>
                                <td class=\"text-right\"><strong>" . formatRupiah($pricing['mrc_total']) . " / bln</strong></td>
                            </tr>
                            <tr>
                                <td colspan=\"3\" class=\"text-right\">Total Biaya Instalasi Awal / OTC (Termasuk PPN 11%)</td>
                                <td class=\"text-right\"><strong>" . formatRupiah($pricing['otc_total']) . "</strong></td>
                            </tr>
                        </tfoot>
                    </table>

                    <div class=\"doc-highlight-box\">
                        <div class=\"doc-box-title\">Fasilitas & Ketentuan Layanan:</div>
                        <ul class=\"doc-list\">
                            <li><strong>Spesifikasi Termasuk:</strong> " . e($features) . ".</li>
                            <li><strong>Komitmen SLA:</strong> Jaminan ketersediaan jaringan <strong>{$pkgSla}%</strong> per bulan dengan dukungan NOC 24/7 & restitusi prorata sesuai ketentuan kontrak.</li>
                            <li><strong>Estimasi Aktivasi:</strong> 3 – 7 hari kerja setelah penerbitan PO/SPK dan penyelesaian izin jalur gedung.</li>
                            <li><strong>Masa Berlaku Penawaran:</strong> Berlaku hingga <strong>{$validIndo}</strong>.</li>
                        </ul>
                    </div>
                    " . ($customNotes ? "<p><strong>Catatan Khusus:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                    <p>Apabila penawaran ini disetujui, Bapak/Ibu dapat menerbitkan Purchase Order (PO) atau menandatangani lembar persetujuan di bawah ini agar tim kami segera menjadwalkan instalasi dan aktivasi.</p>
                </div>
                " . renderQuotationApprovalSignature($company, $custCompany, $picName, $city, $tglIndo, $stampSvg) . "
            ";
            break;

        case 'survey_request':
            $surveyDateIndo = $customer['survey_date'] ? formatTanggalIndo($customer['survey_date']) : $tglIndo;
            $subject = $ovSubject !== '' ? $ovSubject : ("Permohonan Izin & Surat Tugas Survei Teknis Lokasi - " . $customer['company_name']);
            $bodyHtml = "
                " . renderLetterHeaderBlock($letterNumber, 'Daftar Nama Tim Teknis', $subject, $city, $tglIndo, $picName, $picTitle, $custCompany, $custAddr) . "
                <div class=\"doc-body\">
                    <p>Dengan hormat,</p>
                    <p>Sehubungan dengan rencana penyediaan layanan internet korporat <strong>" . e($pkgName) . " ({$bw} Mbps)</strong> untuk <strong>{$custCompany}</strong>, bersama surat ini kami menugaskan tim teknis lapangan kami untuk melaksanakan <strong>Survei Kelayakan Lokasi (Site Survey)</strong> dan pemetaan jalur kabel Fiber Optic.</p>
                    <table class=\"doc-info-table\">
                        <tr><td style=\"width:32%\">Lokasi Survei</td><td>: <strong>{$custCompany}</strong>, {$custAddr}</td></tr>
                        <tr><td>Titik Koordinat GPS</td><td>: {$coordLine}</td></tr>
                        <tr><td>Jadwal Pelaksanaan</td><td>: <strong>{$surveyDateIndo}</strong> (Pukul 09.30 – 16.00 WIB)</td></tr>
                        <tr><td>Media &amp; Layanan</td><td>: " . e($pkgName) . " ({$bw} Mbps • {$pkgType})</td></tr>
                        <tr><td>Koordinator Tim Lapangan</td><td>: Tim Deployment & Fiber Optic " . e($company['company_name']) . "</td></tr>
                        <tr><td>PIC Lokasi Tujuan</td><td>: {$picName} ({$picTitle}) — Telp. " . e($customer['pic_phone']) . "</td></tr>
                    </table>
                    <div class=\"doc-highlight-box\">
                        <div class=\"doc-box-title\">Ruang Lingkup Kegiatan Survei:</div>
                        <ol class=\"doc-list\">
                            <li>Peninjauan titik masuk kabel Fiber Optic (indoor/outdoor) serta ketersediaan jalur shaft/tiang.</li>
                            <li>Pengukuran estimasi panjang kabel penarikan Fiber Optic menuju ruang server/MDF pelanggan.</li>
                            <li>Pengecekan ketersediaan ruang rack, catu daya listrik (UPS/PLN), dan titik penempatan perangkat ONT/Router.</li>
                            <li>Koordinasi standar K3 dan tata tertib gedung bersama tim engineering/sarpras {$custCompany}.</li>
                        </ol>
                    </div>
                    " . ($customNotes ? "<p><strong>Catatan Koordinasi:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                    <p>Mohon kiranya Bapak/Ibu berkenan memberikan izin akses kepada tim kami pada jadwal tersebut. Atas bantuan dan kerja samanya kami ucapkan terima kasih.</p>
                </div>
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false) . "
            ";
            break;

        case 'survey_result':
            $surveyStatusLabel = match ($customer['survey_status'] ?? 'layak') {
                'layak' => 'LAYAK INSTALASI (READY FOR DEPLOYMENT)',
                'perlu_tarikan' => 'LAYAK DENGAN PENARIKAN KABEL TAMBAHAN',
                'tidak_layak' => 'BELUM TERJANGKAU / MEMERLUKAN SOLUSI ALTERNATIF',
                default => 'DALAM EVALUASI TEKNIS',
            };
            $dist = (int)($customer['survey_odp_distance_m'] ?: ($calcDist ?: 75));
            $surveyNote = $customer['survey_notes'] ?: 'Jalur penarikan kabel fiber optic aman, ruang server memiliki rak & catu daya memadai.';
            $subject = $ovSubject !== '' ? $ovSubject : ("Laporan Hasil Survei & Kelayakan Teknis Jaringan - " . $customer['company_name']);
            $bodyHtml = "
                " . renderLetterHeaderBlock($letterNumber, '1 (Satu) Lembar Ringkasan Topologi', $subject, $city, $tglIndo, $picName, $picTitle, $custCompany, $custAddr) . "
                <div class=\"doc-body\">
                    <p>Dengan hormat,</p>
                    <p>Berdasarkan hasil survei lokasi yang telah dilaksanakan oleh Tim Teknis <strong>" . e($company['company_name']) . "</strong> di lokasi <strong>{$custCompany}</strong>, bersama ini kami sampaikan Laporan Hasil Survei & Kelayakan Teknis sebagai berikut:</p>
                    <table class=\"doc-info-table\">
                        <tr><td style=\"width:34%\">Status Kelayakan Teknis</td><td>: <strong class=\"doc-badge-inline\">{$surveyStatusLabel}</strong></td></tr>
                        <tr><td>Koordinat Lokasi Pelanggan</td><td>: {$coordLine}</td></tr>
                        <tr><td>Estimasi Jarak Tarikan FO</td><td>: <strong>{$dist} Meter</strong> (Last-Mile Fiber Optic)</td></tr>
                        <tr><td>Media Akses Rekomendasi</td><td>: " . e($pkgType) . " — Kapasitas {$bw} Mbps</td></tr>
                        <tr><td>Kebutuhan Perangkat Lokasi</td><td>: 1 Unit Media Converter / ONT Enterprise + 1 Unit Core Router MikroTik</td></tr>
                        <tr><td>Estimasi Waktu Pengerjaan</td><td>: 3 – 5 Hari Kerja setelah PO/PKS diterima</td></tr>
                        <tr><td>Temuan & Catatan Lapangan</td><td>: " . nl2br(e($surveyNote)) . "</td></tr>
                    </table>
                    " . ($customNotes ? "<p><strong>Rekomendasi Tambahan:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                    <p>Dengan dinyatakannya lokasi <strong>{$custCompany}</strong> memenuhi syarat kelayakan teknis, proses dapat dilanjutkan ke tahap penerbitan Penawaran Harga Final dan Perjanjian Kerja Sama (PKS).</p>
                </div>
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false) . "
            ";
            break;

        case 'pks':
            $subject = $ovSubject !== '' ? $ovSubject : "Perjanjian Kerja Sama Penyediaan Layanan Internet Korporat";
            $poRef = $customer['po_number'] ? e($customer['po_number']) : 'Sesuai Penawaran Resmi';
            $bodyHtml = "
                <div class=\"doc-pks-header\">
                    <div class=\"doc-pks-title\">PERJANJIAN KERJA SAMA<br>PENYEDIAAN LAYANAN INTERNET KORPORAT</div>
                    <div class=\"doc-pks-number\">Nomor: <strong>" . e($letterNumber) . "</strong></div>
                </div>
                <div class=\"doc-body doc-pks-body\">
                    <p>Pada hari ini, <strong>{$tglIndo}</strong>, bertempat di {$city}, telah dibuat dan disepakati Perjanjian Kerja Sama (selanjutnya disebut <strong>\"Perjanjian\"</strong>) oleh dan antara:</p>
                    <table class=\"doc-info-table\">
                        <tr>
                            <td style=\"width:24%\"><strong>PIHAK PERTAMA</strong></td>
                            <td><strong>" . e($company['legal_name']) . " ({$company['company_name']})</strong>, berkedudukan di " . e($company['address'] . ', ' . $company['city']) . ", NPWP " . e($company['npwp']) . ", dalam hal ini diwakili secara sah oleh <strong>" . e($company['director_name']) . "</strong> selaku <strong>" . e($company['director_title']) . "</strong>.</td>
                        </tr>
                        <tr>
                            <td><strong>PIHAK KEDUA</strong></td>
                            <td><strong>{$custCompany}</strong>, berkedudukan di {$custAddr}, dalam hal ini diwakili secara sah oleh <strong>{$picName}</strong> selaku <strong>{$picTitle}</strong> (Referensi PO/SPK: {$poRef}).</td>
                        </tr>
                    </table>
                    <p>Kedua belah pihak sepakat untuk mengikatkan diri dalam Perjanjian Kerja Sama layanan internet dengan ketentuan sebagai berikut:</p>

                    <div class=\"doc-pasal\">
                        <strong>PASAL 1 — RUANG LINGKUP & SPESIFIKASI LAYANAN</strong>
                        <p>PIHAK PERTAMA menyediakan layanan internet <strong>" . e($pkgName) . "</strong> ({$pkgType}, Bandwidth <strong>{$bw} Mbps</strong>, rasio {$pkgRatio}, IP Public {$pkgIpCount} buah) kepada PIHAK KEDUA di lokasi {$custAddr}.</p>
                    </div>
                    <div class=\"doc-pasal\">
                        <strong>PASAL 2 — JANGKA WAKTU KONTRAK</strong>
                        <p>Perjanjian ini berlaku selama <strong>{$contractMonths} (". trim(terbilang($contractMonths)) .") bulan</strong> terhitung sejak tanggal ditandatanganinya Berita Acara Aktivasi / Serah Terima Layanan (BAST) dan dapat diperpanjang berdasarkan kesepakatan tertulis para pihak.</p>
                    </div>
                    <div class=\"doc-pasal\">
                        <strong>PASAL 3 — BIAYA & TATA CARA PEMBAYARAN</strong>
                        <p>PIHAK KEDUA wajib membayar Biaya Instalasi Awal (OTC) sebesar <strong>" . formatRupiah($pricing['otc_total']) . "</strong> (sudah termasuk PPN 11%) dan Biaya Layanan Bulanan (MRC) sebesar <strong>" . formatRupiah($pricing['mrc_total']) . " / bulan</strong> (sudah termasuk PPN 11%). Pembayaran ditransfer ke rekening <strong>" . e($company['bank_name']) . "</strong> No. Rek: <strong>" . e($company['bank_account_no']) . "</strong> a.n. <strong>" . e($company['bank_account_name']) . "</strong> selambat-lambatnya 14 (empat belas) hari kalender sejak invoice diterima.</p>
                    </div>
                    <div class=\"doc-pasal\">
                        <strong>PASAL 4 — JAMINAN TINGKAT LAYANAN (SLA) & DUKUNGAN TEKNIS</strong>
                        <p>PIHAK PERTAMA menjamin tingkat ketersediaan layanan (<em>Service Level Agreement</em>) sebesar <strong>{$pkgSla}%</strong> per bulan serta menyediakan layanan pemantauan NOC 24 jam sehari, 7 hari seminggu. Apabila terjadi gangguan di luar <em>Force Majeure</em> yang menyebabkan SLA tidak tercapai, PIHAK KEDUA berhak memperoleh kompensasi restitusi prorata pada tagihan bulan berikutnya.</p>
                    </div>
                    <div class=\"doc-pasal\">
                        <strong>PASAL 5 — PERANGKAT, HAK MILIK & PENYELESAIAN PERSELISIHAN</strong>
                        <p>Perangkat aktif milik PIHAK PERTAMA yang dipinjamkan selama masa kontrak tetap menjadi aset PIHAK PERTAMA. Segala perselisihan yang timbul akan diselesaikan terlebih dahulu secara musyawarah untuk mufakat.</p>
                    </div>
                    " . ($customNotes ? "<div class=\"doc-pasal\"><strong>PASAL TAMBAHAN</strong><p>" . nl2br(e($customNotes)) . "</p></div>" : "") . "
                    <p>Demikian Perjanjian ini dibuat dalam rangkap 2 (dua) bermeterai cukup dan mempunyai kekuatan hukum yang sama bagi kedua belah pihak.</p>
                </div>
                " . renderDualSignature($company, $custCompany, $picName, $picTitle, $city, $tglIndo, $stampSvg, true) . "
            ";
            break;

        case 'spk_activation':
            $cid = e($customer['customer_cid'] ?: 'AKAN-DITERBITKAN');
            $ip = e($customer['ip_address'] ?: 'Alokasi DHCP / Static NOC');
            $vlan = e($customer['vlan_id'] ?: 'Sesuai Port POP');
            $subject = $ovSubject !== '' ? $ovSubject : ("Surat Perintah Kerja (SPK) Instalasi & Aktivasi Pelanggan - " . $customer['company_name']);
            $bodyHtml = "
                " . renderLetterHeaderBlock($letterNumber, 'Form Parameter Teknis NOC', $subject, $city, $tglIndo, 'Kepala Divisi Deployment & NOC', 'Internal Operasional Teknis', e($company['company_name']), e($company['address'])) . "
                <div class=\"doc-body\">
                    <p>Dengan ini diberikan perintah kerja kepada Tim Field Engineer dan Network Operations Center (NOC) untuk segera melakukan penarikan kabel Fiber Optic, instalasi perangkat, konfigurasi routing, dan pengujian aktivasi pelanggan baru dengan detail berikut:</p>
                    <table class=\"doc-info-table\">
                        <tr><td style=\"width:32%\">Nama Pelanggan / Segmen</td><td>: <strong>{$custCompany}</strong> ({$segment})</td></tr>
                        <tr><td>Customer ID (CID)</td><td>: <strong>{$cid}</strong></td></tr>
                        <tr><td>Nomor PO / Referensi</td><td>: " . e($customer['po_number'] ?: '-') . "</td></tr>
                        <tr><td>Alamat Instalasi</td><td>: {$custAddr}</td></tr>
                        <tr><td>Koordinat Titik Terminasi</td><td>: {$coordLine}</td></tr>
                        <tr><td>PIC Pelanggan di Lokasi</td><td>: {$picName} ({$picTitle}) — " . e($customer['pic_phone']) . "</td></tr>
                        <tr><td>Paket & Bandwidth</td><td>: <strong>" . e($pkgName) . " — {$bw} Mbps ({$pkgRatio})</strong></td></tr>
                        <tr><td>Alokasi IP & VLAN</td><td>: IP: <code>{$ip}</code> | VLAN: <code>{$vlan}</code></td></tr>
                    </table>
                    <div class=\"doc-highlight-box\">
                        <div class=\"doc-box-title\">Checklist Wajib Sebelum Serah Terima (RFS):</div>
                        <ul class=\"doc-list\">
                            <li>Redaman Optik (RX Power) berada pada rentang optimal (-14 dBm s.d. -24 dBm).</li>
                            <li>Pengujian Speedtest mencapai minimal 95%–100% kapasitas paket ({$bw} Mbps) tanpa packet loss.</li>
                            <li>Pencatatan Serial Number (S/N) perangkat terpasang dan pengambilan dokumentasi foto rack/terminasi.</li>
                            <li>Penandatanganan Berita Acara Serah Terima (BAST) bersama PIC pelanggan.</li>
                        </ul>
                    </div>
                    " . ($customNotes ? "<p><strong>Instruksi Khusus:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                </div>
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false) . "
            ";
            break;

        case 'bast':
            $cid = e($customer['customer_cid'] ?: ($brandInitials . '-CORP-NEW'));
            $actDate = $customer['activation_date'] ? formatTanggalIndo($customer['activation_date']) : $tglIndo;
            $down = $customer['speedtest_down_mbps'] > 0 ? number_format((float)$customer['speedtest_down_mbps'], 1) : (string)$bw;
            $up = $customer['speedtest_up_mbps'] > 0 ? number_format((float)$customer['speedtest_up_mbps'], 1) : (string)$bw;
            $lat = $customer['latency_ms'] > 0 ? number_format((float)$customer['latency_ms'], 1) : '4.5';
            $ip = e($customer['ip_address'] ?: '103.188.xx.xx/30');
            $vlan = e($customer['vlan_id'] ?: 'VLAN-100');
            $sn = e($customer['router_sn'] ?: ('MK-CORP-' . date('Y')));
            $subject = $ovSubject !== '' ? $ovSubject : ("Berita Acara Aktivasi & Serah Terima Layanan (BAST) - " . $customer['company_name']);
            $bodyHtml = "
                <div class=\"doc-pks-header\">
                    <div class=\"doc-pks-title\">BERITA ACARA AKTIVASI & SERAH TERIMA LAYANAN (BAST)</div>
                    <div class=\"doc-pks-number\">Nomor: <strong>" . e($letterNumber) . "</strong></div>
                </div>
                <div class=\"doc-body\">
                    <p>Pada hari ini, <strong>{$actDate}</strong>, kami yang bertanda tangan di bawah ini menyatakan bahwa pekerjaan instalasi, konfigurasi, dan uji coba layanan internet korporat oleh <strong>" . e($company['legal_name']) . "</strong> untuk <strong>{$custCompany}</strong> telah selesai dilaksanakan dengan baik dan layanan dinyatakan <strong>AKTIF (Ready For Service)</strong>.</p>
                    <table class=\"doc-info-table\">
                        <tr><td style=\"width:34%\">Customer ID (CID)</td><td>: <strong>{$cid}</strong></td></tr>
                        <tr><td>Nama Pelanggan</td><td>: <strong>{$custCompany}</strong> ({$segment})</td></tr>
                        <tr><td>Alamat Aktivasi</td><td>: {$custAddr}</td></tr>
                        <tr><td>Koordinat Lokasi Aktivasi</td><td>: {$coordLine}</td></tr>
                        <tr><td>Paket Layanan</td><td>: <strong>" . e($pkgName) . " ({$bw} Mbps / SLA {$pkgSla}%)</strong></td></tr>
                        <tr><td>Tanggal Resmi Aktivasi (RFS)</td><td>: <strong>{$actDate}</strong> (Mulai Periode Kontrak {$contractMonths} Bulan)</td></tr>
                        <tr><td>Parameter Teknis Jaringan</td><td>: IP: <code>{$ip}</code> | VLAN: <code>{$vlan}</code> | S/N Perangkat: <code>{$sn}</code></td></tr>
                    </table>
                    <table class=\"doc-table\">
                        <thead>
                            <tr>
                                <th>Parameter Pengujian (Uji Terima)</th>
                                <th>Standar Target</th>
                                <th>Hasil Pengujian Aktual</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Throughput Download</td>
                                <td>{$bw} Mbps</td>
                                <td><strong>{$down} Mbps</strong></td>
                                <td><span class=\"doc-pass\">PASS / MEMENUHI</span></td>
                            </tr>
                            <tr>
                                <td>Throughput Upload</td>
                                <td>" . ($pkgRatio === '1:1' ? "{$bw} Mbps" : "Sesuai Rasio {$pkgRatio}") . "</td>
                                <td><strong>{$up} Mbps</strong></td>
                                <td><span class=\"doc-pass\">PASS / MEMENUHI</span></td>
                            </tr>
                            <tr>
                                <td>Latency ke Gateway IX/IIX</td>
                                <td>&lt; 15 ms</td>
                                <td><strong>{$lat} ms</strong></td>
                                <td><span class=\"doc-pass\">PASS / OPTIMAL</span></td>
                            </tr>
                            <tr>
                                <td>Monitoring NOC 24/7 & MRTG</td>
                                <td>Aktif & Terpantau</td>
                                <td><strong>Aktif Terintegrasi</strong></td>
                                <td><span class=\"doc-pass\">PASS</span></td>
                            </tr>
                        </tbody>
                    </table>
                    " . ($customNotes ? "<p><strong>Catatan Serah Terima:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                    <p>Dengan ditandatanganinya Berita Acara ini, kedua belah pihak menyatakan layanan telah diterima dalam kondisi baik dan berfungsi normal, serta periode penagihan bulanan (<em>billing start date</em>) resmi dimulai sejak tanggal aktivasi di atas.</p>
                </div>
                " . renderDualSignature($company, $custCompany, $picName, $picTitle, $city, $actDate, $stampSvg, false) . "
            ";
            break;

        case 'invoice':
            $dueIndo = $validUntil ? formatTanggalIndo($validUntil) : formatTanggalIndo(date('Y-m-d', strtotime($letterDate . ' +14 days')));
            $subject = $ovSubject !== '' ? $ovSubject : ("Proforma Invoice Pembayaran Awal & Biaya Layanan - " . $customer['company_name']);
            $bodyHtml = "
                " . renderLetterHeaderBlock($letterNumber, 'Faktur Pajak Menyusul', $subject, $city, $tglIndo, $picName, 'Bagian Keuangan / ' . $picTitle, $custCompany, $custAddr) . "
                <div class=\"doc-body\">
                    <p>Dengan hormat,</p>
                    <p>Bersama ini kami sampaikan tagihan resmi (Proforma Invoice) atas biaya instalasi awal dan layanan internet bulan pertama untuk <strong>{$custCompany}</strong> (CID: <strong>" . e($customer['customer_cid'] ?: 'Proses Aktivasi') . "</strong>) dengan rincian sebagai berikut:</p>
                    <table class=\"doc-table\">
                        <thead>
                            <tr>
                                <th style=\"width:6%\">No</th>
                                <th style=\"width:52%\">Keterangan Tagihan</th>
                                <th style=\"width:18%\">Jenis</th>
                                <th style=\"width:24%\" class=\"text-right\">Jumlah (IDR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class=\"text-center\">1</td>
                                <td>Biaya Instalasi, Penarikan Fiber Optic & Aktivasi Awal (OTC)<br><small>Paket: " . e($pkgName) . (($customer['install_otc_mode'] ?? 'flat') === 'per_meter' ? (' • Tarikan ' . (int)($customer['install_cable_m'] ?? 0) . 'm @ ' . formatRupiah((float)($customer['install_rate_per_m'] ?? 0)) . '/m') : '') . "</small></td>
                                <td>" . (($customer['install_otc_mode'] ?? 'flat') === 'per_meter' ? ((int)($customer['install_cable_m'] ?? 0) . ' m') : 'Sekali Bayar') . "</td>
                                <td class=\"text-right\">" . formatRupiah($pricing['otc_base']) . "</td>
                            </tr>
                            <tr>
                                <td class=\"text-center\">2</td>
                                <td>Biaya Langganan Layanan Internet Bulan Ke-1 (MRC Nett)<br><small>Bandwidth {$bw} Mbps — SLA {$pkgSla}%</small></td>
                                <td>Bulanan</td>
                                <td class=\"text-right\">" . formatRupiah($pricing['mrc_net']) . "</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan=\"3\" class=\"text-right\">Dasar Pengenaan Pajak (DPP)</td>
                                <td class=\"text-right\">" . formatRupiah($pricing['otc_base'] + $pricing['mrc_net']) . "</td>
                            </tr>
                            <tr>
                                <td colspan=\"3\" class=\"text-right\">PPN 11%</td>
                                <td class=\"text-right\">" . formatRupiah($pricing['ppn_otc'] + $pricing['ppn_mrc']) . "</td>
                            </tr>
                            <tr class=\"doc-total-row\">
                                <td colspan=\"3\" class=\"text-right\"><strong>TOTAL YANG HARUS DIBAYAR</strong></td>
                                <td class=\"text-right\"><strong>" . formatRupiah($pricing['first_payment_total']) . "</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                    <p><em>Terbilang: # " . terbilang($pricing['first_payment_total']) . " Rupiah #</em></p>
                    <div class=\"doc-highlight-box\">
                        <div class=\"doc-box-title\">Informasi Rekening Pembayaran Resmi:</div>
                        <p style=\"margin:4px 0;\">
                            Bank: <strong>" . e($company['bank_name']) . "</strong><br>
                            Nomor Rekening: <strong>" . e($company['bank_account_no']) . "</strong><br>
                            Atas Nama: <strong>" . e($company['bank_account_name']) . "</strong><br>
                            Jatuh Tempo Pembayaran: <strong>{$dueIndo}</strong>
                        </p>
                    </div>
                    " . ($customNotes ? "<p><strong>Catatan:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                    <p>Mohon mencantumkan nomor invoice <strong>" . e($letterNumber) . "</strong> pada berita transfer dan mengirimkan bukti pembayaran ke email <strong>" . e($company['email']) . "</strong>. Terima kasih atas kepercayaan Anda.</p>
                </div>
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false) . "
            ";
            break;

        default:
            $subject = $ovSubject !== '' ? $ovSubject : ("Surat Resmi - " . $customer['company_name']);
            $bodyHtml = renderLetterHeaderBlock($letterNumber, '-', $subject, $city, $tglIndo, $picName, $picTitle, $custCompany, $custAddr)
                . "<div class=\"doc-body\"><p>" . nl2br(e($customNotes ?: 'Surat korespondensi resmi.')) . "</p></div>"
                . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false);
    }

    $footerHtml = renderViruzsFooter($company, $primary);
    $watermarkHtml = renderViruzsWatermark($primary);
    $fullHtml = "<div class=\"doc-sheet doc-sheet-viruzs\" style=\"--doc-primary: {$primary}; --doc-accent: #f27c1e;\">{$watermarkHtml}<div class=\"doc-sheet-top\">{$kopSurat}<div class=\"doc-main-content\">{$bodyHtml}</div></div>{$footerHtml}</div>";

    return [
        'subject' => $subject,
        'html' => $fullHtml,
    ];
}

function getSegmentPitch(string $segment): array
{
    if ($segment === 'Sekolah') {
        return [
            'intro_paragraph' => 'Di era digitalisasi pendidikan, kestabilan koneksi internet menjadi tulang punggung pelaksanaan Asesmen Nasional Berbasis Komputer (ANBK/CBT), sistem e-learning, laboratorium komputer, serta administrasi Dapodik/sekolah.',
            'bullets_html' => '
                <li><strong>Prioritas Stabilitas Ujian CBT / ANBK:</strong> Jalur fiber optic dengan latensi rendah & anti putus saat trafik siswa memuncak.</li>
                <li><strong>Fitur Safe-School DNS Filtering:</strong> Pemblokiran otomatis konten negatif/berbahaya demi menciptakan lingkungan belajar digital yang aman.</li>
                <li><strong>Manajemen Bandwidth Terpisah:</strong> Pemisahan jalur lab komputer, ruang guru, dan akses Wi-Fi siswa agar tidak saling mengganggu.</li>
                <li><strong>Dukungan Teknis Responsif 24/7:</strong> Tim NOC siap siaga khususnya pada hari-hari ujian nasional & kegiatan akademik penting.</li>
            ',
        ];
    }
    if ($segment === 'Hotel') {
        return [
            'intro_paragraph' => 'Dalam industri perhotelan (Hospitality), kualitas konektivitas Wi-Fi dan internet menjadi salah satu indikator utama kepuasan tamu serta peringkat ulasan hotel, di samping kebutuhan sistem PMS, CCTV, dan ruang pertemuan (ballroom/meeting room).',
            'bullets_html' => '
                <li><strong>Koneksi Simetris Dedicated 1:1:</strong> Menjamin kecepatan tetap stabil meskipun okupansi kamar dan pemakaian meeting room sedang penuh.</li>
                <li><strong>Dukungan Integrasi Captive Portal & PMS:</strong> Siap diintegrasikan dengan sistem login kamar tamu serta pemisahan VLAN tamu & operasional back-office.</li>
                <li><strong>Garansi SLA Tinggi Hingga 99.9%:</strong> Menjaga kelancaran transaksi POS, reservasi online, dan acara korporat di ballroom.</li>
                <li><strong>Layanan NOC Hospitality 24/7:</strong> Penanganan cepat oleh tim engineer berpengalaman tanpa mengganggu kenyamanan tamu hotel.</li>
            ',
        ];
    }
    if ($segment === 'Mitra Reseller') {
        return [
            'intro_paragraph' => 'Dalam mengembangkan jaringan internet di wilayah lokal maupun kemitraan RT/RW Net & ISP daerah, mitra reseller membutuhkan pasokan bandwidth wholesale dedicated yang stabil, latensi rendah ke konten lokal/internasional, serta dukungan IP Public dan routing fleksibel.',
            'bullets_html' => '
                <li><strong>Bandwidth Wholesale Dedicated 1:1 Simetris:</strong> Kapasitas penuh non-contended siap menyuplai pelanggan PPPoE maupun Hotspot mitra secara stabil di jam sibuk.</li>
                <li><strong>Dukungan BGP / VLAN Transport &amp; Blok IP Public:</strong> Fleksibilitas peering, QinQ VLAN, serta penyediaan blok IP Public (/29 hingga /27) sesuai pertumbuhan mitra.</li>
                <li><strong>Proteksi Jalur Backbone &amp; SLA 99.9%:</strong> Topologi ring redundan untuk menjaga tingkat kepuasan pelanggan akhir mitra reseller.</li>
                <li><strong>Support NOC Mitra 24/7:</strong> Koordinasi teknis langsung engineer-to-engineer beserta grafik monitoring MRTG real-time.</li>
            ',
        ];
    }
    if ($segment === 'POP') {
        return [
            'intro_paragraph' => 'Untuk operasional Point of Presence (POP) dan titik distribusi serat optik/OLT regional, dibutuhkan interkoneksi kapasitas besar (Metro-E 1G–10G+) dengan ketersediaan tinggi, multi-upstream IX/IIX/International, dan jaminan redundansi backbone.',
            'bullets_html' => '
                <li><strong>Interkoneksi Backbone 1G / 10G SFP+ Redundan:</strong> Mendukung uplink OLT, Metro Ethernet antar node, serta ekspansi kapasitas cepat tanpa downtime.</li>
                <li><strong>Routing BGP Full Table &amp; Peering IX/IIX Teroptimasi:</strong> Jalur konten CDN (Google, Meta, Akamai, Cloudflare) langsung dengan latensi minimal.</li>
                <li><strong>SLA Enterprise Carrier-Grade Hingga 99.98%:</strong> Dual last-mile &amp; dual-ring backbone dengan monitoring proaktif 24/7.</li>
                <li><strong>Dukungan Colocation &amp; Cross-Connect POP:</strong> Kemudahan integrasi perangkat core router, manajemen IP ASN/subnet, dan eskalasi prioritas NOC.</li>
            ',
        ];
    }
    return [
        'intro_paragraph' => 'Dalam mendukung operasional bisnis modern, perusahaan membutuhkan infrastruktur internet berstandar enterprise yang mampu menopang sistem ERP/Cloud, VPN antar cabang, video conference, serta server internal tanpa hambatan.',
        'bullets_html' => '
            <li><strong>Bandwidth Dedicated 1:1 Simetris:</strong> Kecepatan upload dan download identik dengan jalur fiber optic khusus tanpa terbagi (non-contended).</li>
            <li><strong>Service Level Agreement (SLA) Hingga 99.95%:</strong> Dilengkapi jaminan restitusi serta jalur backbone redundan (dual-ring protection).</li>
            <li><strong>Alokasi IP Public Static & Routing Fleksibel:</strong> Mendukung kebutuhan server, VPN site-to-site, firewall kantor, maupun peering BGP.</li>
            <li><strong>Akses Grafik MRTG Real-Time & Dedicated Account Manager:</strong> Transparansi utilisasi trafik dan penanganan prioritas oleh tim NOC &lt; 15 menit.</li>
        ',
    ];
}

function renderKopSurat(array $company, string $primary, string $initials): string
{
    $nameRaw = trim((string)($company['company_name'] ?: 'VIRUZS'));
    $name = e(strtoupper($nameRaw));
    $legal = e(strtoupper($company['legal_name'] ?: 'PT VIRUZS GLOBAL CONNECTION'));
    $addr = e($company['address']);
    $phone = e($company['phone'] ?: $company['whatsapp']);
    $website = e(preg_replace('#^https?://#i', '', (string)$company['website']));
    $accent = '#f27c1e';
    $isViruzs = stripos($nameRaw, 'VIRUZS') !== false;
    $headingColor = (strtolower($primary) === '#491d74' || $isViruzs) ? '#5f497a' : $primary;

    // Format email string matching original PDF (first email underlined blue link)
    $rawEmail = trim((string)($company['email'] ?? ''));
    if (strpos($rawEmail, ',') !== false) {
        $parts = array_map('trim', explode(',', $rawEmail));
        $first = e(array_shift($parts));
        $rest = e(implode(' , ', $parts));
        $emailHtml = "<span class=\"doc-viruzs-email-link\">{$first}</span> , {$rest}";
    } else {
        $emailHtml = "<span class=\"doc-viruzs-email-link\">" . e($rawEmail) . "</span>";
    }

    if ($isViruzs) {
        $brandHtml = "
        <div class=\"doc-viruzs-brand doc-viruzs-brand-official\">
            <img src=\"assets/img/viruzs-logo.png\" alt=\"{$legal}\" class=\"doc-viruzs-logo-img\" />
        </div>";
    } else {
        $brandHtml = "
        <div class=\"doc-viruzs-brand\">
            <svg class=\"doc-viruzs-logo-svg\" viewBox=\"0 0 88 76\" width=\"72\" height=\"62\" aria-hidden=\"true\">
                <ellipse cx=\"44\" cy=\"38\" rx=\"37\" ry=\"17\" transform=\"rotate(-24 44 38)\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"2.4\"/>
                <circle cx=\"15\" cy=\"54\" r=\"3.2\" fill=\"{$primary}\"/>
                <circle cx=\"74\" cy=\"22\" r=\"2.8\" fill=\"{$accent}\"/>
                <path d=\"M20 15 L37 15 L49 47 L61 15 L71 15 L53 62 L41 62 Z\" fill=\"{$primary}\"/>
                <path d=\"M28 15 L34 15 L45 45 L42 52 Z\" fill=\"#ffffff\" opacity=\"0.88\"/>
                <circle cx=\"56\" cy=\"24\" r=\"2.4\" fill=\"#ffffff\"/>
                <circle cx=\"51\" cy=\"34\" r=\"2.1\" fill=\"#ffffff\"/>
                <path d=\"M56 24 L51 34\" stroke=\"#ffffff\" stroke-width=\"1.6\"/>
            </svg>
            <div class=\"doc-viruzs-wordmark\">
                <div class=\"doc-viruzs-title\" style=\"color: {$primary};\">{$name}</div>
                <div class=\"doc-viruzs-sub\" style=\"color: {$primary};\">{$legal}</div>
            </div>
        </div>";
    }

    $dividerHtml = $isViruzs
        ? "<div class=\"doc-viruzs-divider\"><img src=\"assets/img/viruzs-divider.png\" alt=\"\" class=\"doc-viruzs-divider-img\" /></div>"
        : "<div class=\"doc-viruzs-divider\">
            <svg viewBox=\"0 0 800 18\" width=\"100%\" height=\"18\" preserveAspectRatio=\"none\" aria-hidden=\"true\">
                <polygon points=\"0,2 225,2 215,15 0,15\" fill=\"{$primary}\"/>
                <polygon points=\"235,2 252,2 242,15 225,15\" fill=\"{$primary}\"/>
                <polygon points=\"262,2 308,2 298,15 252,15\" fill=\"{$accent}\"/>
                <polyline points=\"308,15 318,7 790,7\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"2\"/>
                <circle cx=\"793\" cy=\"7\" r=\"4\" fill=\"#ffffff\" stroke=\"{$primary}\" stroke-width=\"2\"/>
            </svg>
           </div>";

    return "
    <div class=\"doc-viruzs-kop\">
        {$brandHtml}
        <div class=\"doc-viruzs-contact\">
            <div class=\"doc-viruzs-legal\" style=\"color: {$headingColor};\">{$legal}</div>
            <div class=\"doc-viruzs-row\">
                <span class=\"doc-viruzs-ico\">&#9679;</span>
                <span>{$addr}</span>
            </div>
            <div class=\"doc-viruzs-row\">
                <span class=\"doc-viruzs-ico\">&#9742;</span>
                <span>{$phone}</span>
            </div>
            <div class=\"doc-viruzs-row\">
                <span class=\"doc-viruzs-ico\">&#9993;</span>
                <span>{$emailHtml}</span>
            </div>
            <div class=\"doc-viruzs-row\">
                <span class=\"doc-viruzs-ico\">&#9673;</span>
                <span>{$website}</span>
            </div>
        </div>
    </div>
    {$dividerHtml}
    ";
}

function renderViruzsWatermark(string $primary): string
{
    return "
    <div class=\"doc-viruzs-watermark\" aria-hidden=\"true\">
        <img src=\"assets/img/viruzs-watermark.jpg\" alt=\"\" class=\"doc-viruzs-watermark-img\" />
    </div>
    ";
}

function renderViruzsFooter(array $company, string $primary): string
{
    $tagline = trim((string)($company['tagline'] ?: 'Growing Connections, Shaping The Future'));
    $isViruzs = stripos((string)($company['company_name'] ?? 'VIRUZS'), 'VIRUZS') !== false;
    $isDefaultTagline = strcasecmp($tagline, 'Growing Connections, Shaping The Future') === 0;

    if ($isViruzs && $isDefaultTagline) {
        return "
        <div class=\"doc-viruzs-footer doc-viruzs-footer-official\">
            <img src=\"assets/img/viruzs-footer.png\" alt=\"PT VIRUZS GLOBAL CONNECTION - {$tagline}\" class=\"doc-viruzs-footer-img\" />
        </div>
        ";
    }

    $taglineHtml = str_contains($tagline, ',')
        ? str_replace(',', ',<br>', e($tagline))
        : e($tagline);
    $accent = '#f27c1e';

    return "
    <div class=\"doc-viruzs-footer\">
        <div class=\"doc-viruzs-footer-top\">
            <div class=\"doc-viruzs-tagline-box\" style=\"background: {$primary};\">
                <svg viewBox=\"0 0 40 40\" width=\"30\" height=\"30\" aria-hidden=\"true\" style=\"flex-shrink:0;\">
                    <polygon points=\"20,2 36,11 36,29 20,38 4,29 4,11\" fill=\"#ffffff\"/>
                    <circle cx=\"20\" cy=\"20\" r=\"9\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"1.6\"/>
                    <ellipse cx=\"20\" cy=\"20\" rx=\"4.5\" ry=\"9\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"1.3\"/>
                    <line x1=\"11\" y1=\"20\" x2=\"29\" y2=\"20\" stroke=\"{$primary}\" stroke-width=\"1.3\"/>
                </svg>
                <div class=\"doc-viruzs-tagline-text\">{$taglineHtml}</div>
            </div>
            <div class=\"doc-viruzs-pillars\">
                <div class=\"doc-viruzs-pillar-bar\" style=\"background: {$accent};\"></div>
                <div class=\"doc-viruzs-pillar-grid\">
                    <div class=\"doc-viruzs-pillar\">
                        <svg viewBox=\"0 0 24 24\" width=\"20\" height=\"20\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"1.8\"><rect x=\"4\" y=\"3\" width=\"16\" height=\"6\" rx=\"1\"/><rect x=\"4\" y=\"10\" width=\"16\" height=\"6\" rx=\"1\"/><line x1=\"12\" y1=\"16\" x2=\"12\" y2=\"21\"/><line x1=\"7\" y1=\"21\" x2=\"17\" y2=\"21\"/></svg>
                        <span>Internet <br>Dedicated</span>
                    </div>
                    <div class=\"doc-viruzs-pillar\">
                        <svg viewBox=\"0 0 24 24\" width=\"20\" height=\"20\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"1.8\"><path d=\"M5 12.55a11 11 0 0 1 14.08 0\"/><path d=\"M8.53 16.11a6 6 0 0 1 6.95 0\"/><circle cx=\"12\" cy=\"19.5\" r=\"1.2\" fill=\"{$primary}\"/></svg>
                        <span>Internet <br>Broadband</span>
                    </div>
                    <div class=\"doc-viruzs-pillar\">
                        <svg viewBox=\"0 0 24 24\" width=\"20\" height=\"20\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"1.8\"><path d=\"M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z\"/><path d=\"m9 12 2 2 4-4\"/></svg>
                        <span>Reliable <br>Connection</span>
                    </div>
                    <div class=\"doc-viruzs-pillar\">
                        <svg viewBox=\"0 0 24 24\" width=\"20\" height=\"20\" fill=\"none\" stroke=\"{$primary}\" stroke-width=\"1.8\"><path d=\"M3 18v-6a9 9 0 0 1 18 0v6\"/><path d=\"M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z\"/></svg>
                        <span>24/7 <br>Support</span>
                    </div>
                </div>
            </div>
        </div>
        <div class=\"doc-viruzs-footer-bottom\" style=\"background: {$primary};\"></div>
    </div>
    ";
}

function renderLetterHeaderBlock(
    string $letterNumber,
    string $attachment,
    string $subject,
    string $city,
    string $tglIndo,
    string $picName,
    string $picTitle,
    string $custCompany,
    string $custAddr
): string {
    $picLine = $picTitle !== '' && strcasecmp(trim(strip_tags($picName)), trim(strip_tags($picTitle))) !== 0
        ? "<strong>{$picName}</strong> ({$picTitle})"
        : "<strong>{$picName}</strong>";
    return "
    <div class=\"doc-meta-row\">
        <table class=\"doc-meta-table\">
            <tr><td style=\"width:90px\">Nomor</td><td style=\"width:12px\">:</td><td><strong>" . e($letterNumber) . "</strong></td></tr>
            <tr><td>Lampiran</td><td>:</td><td>" . e($attachment) . "</td></tr>
            <tr><td>Perihal</td><td>:</td><td><strong>" . e($subject) . "</strong></td></tr>
        </table>
        <div class=\"doc-date-place\">" . e($city) . ", {$tglIndo}</div>
    </div>
    <div class=\"doc-recipient\">
        Kepada Yth,<br>
        {$picLine}<br>
        <strong>{$custCompany}</strong><br>
        {$custAddr}
    </div>
    ";
}

function renderDigitalStamp(string $companyName, string $letterNumber, string $primary): string
{
    $shortName = strtoupper(substr($companyName, 0, 22));
    $shortNo = e($letterNumber);
    return "
    <div class=\"doc-stamp\" style=\"color: {$primary}; border-color: {$primary};\">
        <div class=\"doc-stamp-inner\">
            <div class=\"doc-stamp-top\">VERIFIED OFFICIAL</div>
            <div class=\"doc-stamp-mid\">" . e($shortName) . "</div>
            <div class=\"doc-stamp-bot\">{$shortNo}</div>
        </div>
    </div>
    ";
}

function renderSingleSignature(array $company, string $city, string $tglIndo, string $stampSvg, bool $useDirector): string
{
    $signerName = $useDirector ? e($company['director_name']) : e($company['sales_manager_name']);
    $signerTitle = $useDirector ? e($company['director_title']) : e($company['sales_manager_title']);
    return "
    <div class=\"doc-sig-single\">
        <div class=\"doc-sig-box\">
            <div>" . e($city) . ", {$tglIndo}</div>
            <div>Hormat kami,</div>
            <div><strong>" . e($company['legal_name']) . "</strong></div>
            <div class=\"doc-sig-space\">
                {$stampSvg}
            </div>
            <div class=\"doc-sig-name\">{$signerName}</div>
            <div class=\"doc-sig-title\">{$signerTitle}</div>
        </div>
    </div>
    ";
}

function renderQuotationApprovalSignature(array $company, string $custCompany, string $picName, string $city, string $tglIndo, string $stampSvg): string
{
    $approvalYear = date('Y');
    return "
    <div class=\"doc-sig-dual\">
        <div class=\"doc-sig-box\">
            <div>Hormat kami,</div>
            <div><strong>" . e($company['legal_name']) . "</strong></div>
            <div class=\"doc-sig-space\">{$stampSvg}</div>
            <div class=\"doc-sig-name\">" . e($company['sales_manager_name']) . "</div>
            <div class=\"doc-sig-title\">" . e($company['sales_manager_title']) . "</div>
        </div>
        <div class=\"doc-sig-box\">
            <div>Menyetujui Penawaran Ini,</div>
            <div><strong>{$custCompany}</strong></div>
            <div class=\"doc-sig-space\"><span class=\"doc-materai-hint\">(Tanda Tangan &amp; Stempel)</span></div>
            <div class=\"doc-sig-name\">{$picName}</div>
            <div class=\"doc-sig-title\">Tanggal Persetujuan: ____ / ____ / {$approvalYear}</div>
        </div>
    </div>
    ";
}

function renderDualSignature(array $company, string $custCompany, string $picName, string $picTitle, string $city, string $tglIndo, string $stampSvg, bool $withMaterai): string
{
    $materaiNote = $withMaterai ? 'Meterai Rp 10.000 &amp; Stempel' : 'Tanda Tangan &amp; Stempel';
    return "
    <div class=\"doc-sig-dual\">
        <div class=\"doc-sig-box\">
            <div><strong>PIHAK PERTAMA</strong></div>
            <div>" . e($company['legal_name']) . "</div>
            <div class=\"doc-sig-space\">{$stampSvg}</div>
            <div class=\"doc-sig-name\">" . e($company['director_name']) . "</div>
            <div class=\"doc-sig-title\">" . e($company['director_title']) . "</div>
        </div>
        <div class=\"doc-sig-box\">
            <div><strong>PIHAK KEDUA</strong></div>
            <div>{$custCompany}</div>
            <div class=\"doc-sig-space\"><span class=\"doc-materai-hint\">({$materaiNote})</span></div>
            <div class=\"doc-sig-name\">{$picName}</div>
            <div class=\"doc-sig-title\">{$picTitle}</div>
        </div>
    </div>
    ";
}
