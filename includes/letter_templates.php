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

/**
 * Compute authoritative old vs new package comparison, upgrade/downgrade classification,
 * and prorated billing adjustments for service_change letters.
 */
function buildServiceChangeBreakdown(
    array $customer,
    ?array $oldPkg,
    ?array $newPkg,
    array $overrides,
    string $letterDate
): array {
    $oldBw = isset($overrides['old_bandwidth_mbps']) && (int)$overrides['old_bandwidth_mbps'] > 0
        ? (int)$overrides['old_bandwidth_mbps']
        : max(1, (int)($customer['bandwidth_need_mbps'] ?: ($oldPkg['bandwidth_mbps'] ?? 100)));
    $oldPkgName = trim((string)($overrides['old_package_name'] ?? ''))
        ?: ($oldPkg['name'] ?? ("Layanan Internet Korporat {$oldBw} Mbps"));
    $oldMrcBase = isset($overrides['old_mrc_base']) && (float)$overrides['old_mrc_base'] >= 0
        ? (float)$overrides['old_mrc_base']
        : ((float)($customer['estimated_mrc'] ?? 0) > 0 ? (float)$customer['estimated_mrc'] : (float)($oldPkg['mrc_price'] ?? 0));
    $oldDiscPct = isset($overrides['old_discount_percent'])
        ? max(0.0, min(50.0, (float)$overrides['old_discount_percent']))
        : max(0.0, min(50.0, (float)($customer['discount_percent'] ?? 0)));
    $oldMrcNet = max(0.0, $oldMrcBase * (1.0 - $oldDiscPct / 100.0));
    $oldPpn = round($oldMrcNet * 0.11);
    $oldTotal = $oldMrcNet + $oldPpn;
    $oldSla = trim((string)($overrides['old_sla'] ?? '')) ?: (string)($oldPkg['sla_percent'] ?? '99.8');
    $oldRatio = trim((string)($overrides['old_ratio'] ?? '')) ?: (string)($oldPkg['ratio'] ?? '1:1');
    $oldContract = max(1, (int)($overrides['old_contract_months'] ?? ($customer['contract_months'] ?: 12)));

    $newBw = isset($overrides['new_bandwidth_mbps']) && (int)$overrides['new_bandwidth_mbps'] > 0
        ? (int)$overrides['new_bandwidth_mbps']
        : ($newPkg && (int)$newPkg['bandwidth_mbps'] > 0 ? (int)$newPkg['bandwidth_mbps'] : $oldBw);
    $newPkgName = trim((string)($overrides['new_package_name'] ?? ''))
        ?: ($newPkg['name'] ?? ("Layanan Internet Korporat {$newBw} Mbps"));
    $newMrcBase = isset($overrides['new_mrc_base']) && $overrides['new_mrc_base'] !== ''
        ? max(0.0, (float)$overrides['new_mrc_base'])
        : ($newPkg ? (float)$newPkg['mrc_price'] : $oldMrcBase);
    $newDiscPct = isset($overrides['new_discount_percent']) && $overrides['new_discount_percent'] !== ''
        ? max(0.0, min(50.0, (float)$overrides['new_discount_percent']))
        : $oldDiscPct;
    $newMrcNet = max(0.0, $newMrcBase * (1.0 - $newDiscPct / 100.0));
    $newPpn = round($newMrcNet * 0.11);
    $newTotal = $newMrcNet + $newPpn;
    $newSla = trim((string)($overrides['new_sla'] ?? '')) ?: (string)($newPkg['sla_percent'] ?? $oldSla);
    $newRatio = trim((string)($overrides['new_ratio'] ?? '')) ?: (string)($newPkg['ratio'] ?? $oldRatio);
    $newContract = max(1, (int)($overrides['new_contract_months'] ?? ($newPkg['contract_months'] ?? $oldContract)));

    $reqMode = strtolower(trim((string)($overrides['change_mode'] ?? 'auto')));
    if (in_array($reqMode, ['upgrade', 'downgrade', 'modify'], true)) {
        $mode = $reqMode;
    } elseif ($newBw > $oldBw || ($newBw === $oldBw && $newMrcNet > $oldMrcNet + 1)) {
        $mode = 'upgrade';
    } elseif ($newBw < $oldBw || ($newBw === $oldBw && $newMrcNet < $oldMrcNet - 1)) {
        $mode = 'downgrade';
    } else {
        $mode = 'modify';
    }

    $bwDelta = $newBw - $oldBw;
    $mrcDeltaNet = $newMrcNet - $oldMrcNet;
    $totalDelta = $newTotal - $oldTotal;

    $effRaw = trim((string)($overrides['effective_date'] ?? ''));
    $effDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $effRaw) ? $effRaw : ($letterDate ?: date('Y-m-d'));
    $effDt = new DateTimeImmutable($effDate);
    $daysInMonth = max(28, (int)$effDt->format('t'));
    $dayOfMonth = max(1, (int)$effDt->format('j'));
    $autoProrateDays = max(1, $daysInMonth - $dayOfMonth + 1);
    $prorateDays = isset($overrides['prorate_days']) && (int)$overrides['prorate_days'] > 0
        ? min($daysInMonth, (int)$overrides['prorate_days'])
        : $autoProrateDays;

    $prorateEnabled = !array_key_exists('prorate_enabled', $overrides) || !empty($overrides['prorate_enabled']);
    $prorateDpp = $prorateEnabled ? round(($mrcDeltaNet * $prorateDays) / $daysInMonth) : 0.0;
    $proratePpn = $prorateEnabled ? round($prorateDpp * 0.11) : 0.0;
    $prorateTotal = $prorateDpp + $proratePpn;

    $migrationFee = max(0.0, (float)($overrides['migration_fee'] ?? 0));
    $migrationPpn = round($migrationFee * 0.11);
    $migrationTotal = $migrationFee + $migrationPpn;
    $firstAdjustmentTotal = $prorateTotal + $migrationTotal;

    $nextCycleRaw = trim((string)($overrides['next_cycle_date'] ?? ''));
    $nextCycleDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $nextCycleRaw)
        ? $nextCycleRaw
        : $effDt->modify('first day of next month')->format('Y-m-d');

    $penaltyWaived = !array_key_exists('penalty_waived', $overrides) || !empty($overrides['penalty_waived']);
    $changeReason = trim((string)($overrides['change_reason'] ?? ''));

    return [
        'mode' => $mode,
        'old_package_name' => $oldPkgName,
        'old_bandwidth_mbps' => $oldBw,
        'old_mrc_base' => $oldMrcBase,
        'old_discount_percent' => $oldDiscPct,
        'old_mrc_net' => $oldMrcNet,
        'old_ppn' => $oldPpn,
        'old_total' => $oldTotal,
        'old_sla' => $oldSla,
        'old_ratio' => $oldRatio,
        'old_contract_months' => $oldContract,
        'new_package_name' => $newPkgName,
        'new_bandwidth_mbps' => $newBw,
        'new_mrc_base' => $newMrcBase,
        'new_discount_percent' => $newDiscPct,
        'new_mrc_net' => $newMrcNet,
        'new_ppn' => $newPpn,
        'new_total' => $newTotal,
        'new_sla' => $newSla,
        'new_ratio' => $newRatio,
        'new_contract_months' => $newContract,
        'bw_delta' => $bwDelta,
        'mrc_delta_net' => $mrcDeltaNet,
        'total_delta' => $totalDelta,
        'effective_date' => $effDate,
        'next_cycle_date' => $nextCycleDate,
        'days_in_month' => $daysInMonth,
        'prorate_days' => $prorateDays,
        'prorate_enabled' => $prorateEnabled,
        'prorate_dpp' => $prorateDpp,
        'prorate_ppn' => $proratePpn,
        'prorate_total' => $prorateTotal,
        'migration_fee' => $migrationFee,
        'migration_ppn' => $migrationPpn,
        'migration_total' => $migrationTotal,
        'first_adjustment_total' => $firstAdjustmentTotal,
        'penalty_waived' => $penaltyWaived,
        'change_reason' => $changeReason,
    ];
}

function formatSignedRupiah(float $val): string
{
    if ($val > 0) return '+' . formatRupiah($val);
    if ($val < 0) return '-' . formatRupiah(abs($val));
    return formatRupiah(0);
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
    $creatorName = trim((string)($overrides['creator_name'] ?? '')) ?: trim((string)($customer['assigned_sales'] ?? ''));
    if (in_array($creatorName, ['Tim Sales Corporate', 'Sales Corporate'], true)) {
        $creatorName = '';
    }
    $creatorTitle = trim((string)($overrides['creator_title'] ?? '')) ?: ($creatorName !== '' ? 'Corporate Account Executive' : '');

    $subject = '';
    $bodyHtml = '';

    switch ($letterType) {
        case 'intro':
            $defaultIntroSubject = !empty($segPreset['subject_template'])
                ? str_replace(['{pelanggan}', '{brand}'], [$customer['company_name'], $company['company_name']], (string)$segPreset['subject_template'])
                : ("Surat Pengantar & Profil Perusahaan Layanan Internet Fiber Optik untuk " . $customer['company_name']);
            $subject = $ovSubject !== '' ? $ovSubject : $defaultIntroSubject;
            $nibTxt = trim((string)($company['nib'] ?? '')) ?: '-';
            $salesPic = $creatorName ?: (string)($company['sales_manager_name'] ?? 'Tim Corporate Sales');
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
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, $creatorName, $creatorTitle) . "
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
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, $creatorName, $creatorTitle) . "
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
                " . renderQuotationApprovalSignature($company, $custCompany, $picName, $city, $tglIndo, $stampSvg, $creatorName, $creatorTitle) . "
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
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, $creatorName, $creatorTitle) . "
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
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, $creatorName, $creatorTitle) . "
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
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, $creatorName, $creatorTitle) . "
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
                " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, $creatorName, $creatorTitle) . "
            ";
            break;

        case 'service_change':
            $newPkgRow = is_array($overrides['new_package'] ?? null) ? $overrides['new_package'] : null;
            $sc = buildServiceChangeBreakdown($customer, $package, $newPkgRow, $overrides, $letterDate);
            $scMode = $sc['mode'];
            $modeTitle = $scMode === 'upgrade'
                ? 'UPGRADE LAYANAN (PENINGKATAN KAPASITAS)'
                : ($scMode === 'downgrade' ? 'DOWNGRADE LAYANAN (PENYESUAIAN KAPASITAS)' : 'PENYESUAIAN PAKET LAYANAN');
            $modeBadgeBg = $scMode === 'upgrade' ? '#dcfce7' : ($scMode === 'downgrade' ? '#fef3c7' : '#dbeafe');
            $modeBadgeColor = $scMode === 'upgrade' ? '#166534' : ($scMode === 'downgrade' ? '#92400e' : '#1e40af');
            $modeActionWord = $scMode === 'upgrade' ? 'Peningkatan (Upgrade)' : ($scMode === 'downgrade' ? 'Penurunan (Downgrade)' : 'Perubahan');
            $subjectDefault = "Addendum & Berita Acara {$modeActionWord} Paket Layanan Internet - " . $customer['company_name'];
            $subject = $ovSubject !== '' ? $ovSubject : $subjectDefault;
            $cid = e($customer['customer_cid'] ?: ($brandInitials . '-CORP-AKTIF'));
            $poRef = e($customer['po_number'] ?: 'Sesuai PKS / Kontrak Berjalan');
            $effIndo = formatTanggalIndo($sc['effective_date']);
            $nextCycleIndo = formatTanggalIndo($sc['next_cycle_date']);
            $bwDeltaTxt = ($sc['bw_delta'] > 0 ? '+' : '') . $sc['bw_delta'] . ' Mbps';
            $reasonDefault = $scMode === 'upgrade'
                ? 'Penambahan kebutuhan kapasitas trafik data dan ekspansi operasional pelanggan.'
                : ($scMode === 'downgrade'
                    ? 'Efisiensi dan penyesuaian kebutuhan bandwidth operasional pelanggan.'
                    : 'Penyelarasan profil layanan dan struktur kontrak berlangganan.');
            $reasonText = $sc['change_reason'] !== '' ? $sc['change_reason'] : $reasonDefault;

            $prorateSection = '';
            if ($sc['prorate_enabled'] || $sc['migration_fee'] > 0) {
                $adjLabel = $sc['first_adjustment_total'] >= 0
                    ? 'Estimasi Tambahan Tagihan Penyesuaian'
                    : 'Estimasi Kredit / Pemotongan Tagihan Berikutnya';
                $prorateSection = "
                    <div class=\"doc-highlight-box\" style=\"border-left-color:{$modeBadgeColor};margin-top:8px;\">
                        <div class=\"doc-box-title\">Rincian Kalkulasi Prorata &amp; Penyesuaian Tagihan Bulan Berjalan:</div>
                        <table style=\"width:100%;font-size:10.5px;border-collapse:collapse;margin-top:4px;\">
                            " . ($sc['prorate_enabled'] ? "
                            <tr>
                                <td style=\"padding:2px 0;width:62%;\">Selisih Biaya Langganan Prorata ({$sc['prorate_days']} dari {$sc['days_in_month']} hari efektif sejak {$effIndo})</td>
                                <td style=\"padding:2px 0;text-align:right;font-weight:700;\">" . formatSignedRupiah($sc['prorate_dpp']) . "</td>
                            </tr>
                            <tr>
                                <td style=\"padding:2px 0;\">PPN 11% atas Penyesuaian Prorata</td>
                                <td style=\"padding:2px 0;text-align:right;\">" . formatSignedRupiah($sc['prorate_ppn']) . "</td>
                            </tr>
                            " : "") . "
                            " . ($sc['migration_fee'] > 0 ? "
                            <tr>
                                <td style=\"padding:2px 0;\">Biaya Administrasi / Migrasi Teknis Perangkat (incl. PPN 11%)</td>
                                <td style=\"padding:2px 0;text-align:right;font-weight:700;\">" . formatRupiah($sc['migration_total']) . "</td>
                            </tr>
                            " : "") . "
                            <tr style=\"border-top:1px solid #cbd5e1;\">
                                <td style=\"padding:4px 0 0;font-weight:700;\">{$adjLabel}</td>
                                <td style=\"padding:4px 0 0;text-align:right;font-weight:800;color:{$modeBadgeColor};\">" . formatSignedRupiah($sc['first_adjustment_total']) . "</td>
                            </tr>
                            <tr>
                                <td style=\"padding:3px 0 0;\" colspan=\"2\"><em>Tagihan bulanan tetap sebesar <strong>" . formatRupiah($sc['new_total']) . "</strong> (sudah termasuk PPN 11%) berlaku penuh mulai siklus <strong>{$nextCycleIndo}</strong>.</em></td>
                            </tr>
                        </table>
                    </div>
                ";
            } else {
                $prorateSection = "
                    <div class=\"doc-highlight-box\" style=\"border-left-color:{$modeBadgeColor};margin-top:8px;\">
                        <div class=\"doc-box-title\">Ketentuan Siklus Penagihan Baru:</div>
                        <p style=\"margin:3px 0;\">Tagihan bulanan baru sebesar <strong>" . formatRupiah($sc['new_total']) . "/bulan</strong> (sudah termasuk PPN 11%) efektif ditagihkan mulai siklus <strong>{$nextCycleIndo}</strong> tanpa pembebanan prorata tambahan pada periode berjalan.</p>
                    </div>
                ";
            }

            $clauses = $scMode === 'upgrade'
                ? "<li>Tim NOC <strong>" . e($company['company_name']) . "</strong> melakukan penambahan alokasi kapasitas bandwidth dengan metode <em>zero/minimal downtime</em> maksimal 1x24 jam setelah Addendum disetujui.</li>
                   <li>Tidak dikenakan biaya pinalti atas peningkatan kapasitas layanan; fasilitas IP Public dan monitoring MRTG 24/7 tetap aktif sesuai standar SLA <strong>{$sc['new_sla']}%</strong>.</li>"
                : ($scMode === 'downgrade'
                    ? "<li>Penyesuaian pembatasan bandwidth (<em>re-shaping</em>) dilakukan oleh Tim NOC secara terstruktur pada tanggal efektif tanpa memutus koneksi utama pelanggan.</li>
                       <li>" . ($sc['penalty_waived']
                            ? "Berdasarkan persetujuan manajemen, penyesuaian paket (<em>downgrade</em>) ini <strong>dibebaskan dari biaya administrasi penalti</strong> dan tetap mempertahankan SLA <strong>{$sc['new_sla']}%</strong>."
                            : "Ketentuan masa kontrak berjalan disesuaikan menjadi <strong>{$sc['new_contract_months']} bulan</strong> sesuai kesepakatan komersial para pihak.") . "</li>"
                    : "<li>Seluruh perubahan parameter teknis akan dikonfigurasikan oleh Tim NOC pada tanggal efektif yang disepakati bersama.</li>");

            $bodyHtml = "
                <div class=\"doc-pks-header\">
                    <div style=\"display:inline-block;padding:2px 10px;border-radius:999px;background:{$modeBadgeBg};color:{$modeBadgeColor};font-size:9.5px;font-weight:800;letter-spacing:.6px;margin-bottom:4px;\">{$modeTitle}</div>
                    <div class=\"doc-pks-title\">ADDENDUM &amp; BERITA ACARA PERUBAHAN PAKET LAYANAN</div>
                    <div class=\"doc-pks-number\">Nomor: <strong>" . e($letterNumber) . "</strong> &bull; Tanggal: {$tglIndo}</div>
                </div>
                <div class=\"doc-body\">
                    <p>Pada hari ini, <strong>{$tglIndo}</strong>, <strong>" . e($company['legal_name']) . "</strong> ({$company['company_name']}) dan <strong>{$custCompany}</strong> sepakat melakukan <strong>{$modeActionWord}</strong> kapasitas serta biaya langganan layanan internet korporat dengan rincian sebagai berikut:</p>
                    <table class=\"doc-info-table\">
                        <tr><td style=\"width:30%\">Customer ID (CID)</td><td>: <strong>{$cid}</strong> &nbsp;|&nbsp; Referensi PO/PKS: <strong>{$poRef}</strong></td></tr>
                        <tr><td>Pelanggan / Lokasi</td><td>: <strong>{$custCompany}</strong> &mdash; {$custAddr}</td></tr>
                        <tr><td>Tanggal Efektif Perubahan</td><td>: <strong>{$effIndo}</strong> &nbsp;|&nbsp; Siklus Penuh Baru: <strong>{$nextCycleIndo}</strong></td></tr>
                        <tr><td>Alasan / Keterangan</td><td>: " . e($reasonText) . "</td></tr>
                    </table>

                    <table class=\"doc-table\">
                        <thead>
                            <tr>
                                <th style=\"width:24%\">Parameter Layanan</th>
                                <th style=\"width:28%\">Paket Sebelumnya (Lama)</th>
                                <th style=\"width:28%\">Paket Baru (Hasil Perubahan)</th>
                                <th style=\"width:20%\" class=\"text-right\">Selisih / Delta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Nama Paket</strong></td>
                                <td>" . e($sc['old_package_name']) . "</td>
                                <td><strong>" . e($sc['new_package_name']) . "</strong></td>
                                <td class=\"text-right\"><span style=\"font-weight:700;color:{$modeBadgeColor};\">" . strtoupper($scMode) . "</span></td>
                            </tr>
                            <tr>
                                <td><strong>Kapasitas Bandwidth</strong></td>
                                <td>{$sc['old_bandwidth_mbps']} Mbps</td>
                                <td><strong>{$sc['new_bandwidth_mbps']} Mbps</strong></td>
                                <td class=\"text-right\"><strong>{$bwDeltaTxt}</strong></td>
                            </tr>
                            <tr>
                                <td><strong>Rasio &amp; SLA</strong></td>
                                <td>{$sc['old_ratio']} &bull; SLA {$sc['old_sla']}%</td>
                                <td>{$sc['new_ratio']} &bull; SLA {$sc['new_sla']}%</td>
                                <td class=\"text-right\">Terjamin NOC 24/7</td>
                            </tr>
                            <tr>
                                <td><strong>Biaya Bulanan (DPP)</strong></td>
                                <td>" . formatRupiah($sc['old_mrc_net']) . ($sc['old_discount_percent'] > 0 ? " <small>(Disc {$sc['old_discount_percent']}%)</small>" : "") . "</td>
                                <td><strong>" . formatRupiah($sc['new_mrc_net']) . "</strong>" . ($sc['new_discount_percent'] > 0 ? " <small>(Disc {$sc['new_discount_percent']}%)</small>" : "") . "</td>
                                <td class=\"text-right\">" . formatSignedRupiah($sc['mrc_delta_net']) . "</td>
                            </tr>
                            <tr>
                                <td><strong>PPN 11%</strong></td>
                                <td>" . formatRupiah($sc['old_ppn']) . "</td>
                                <td>" . formatRupiah($sc['new_ppn']) . "</td>
                                <td class=\"text-right\">" . formatSignedRupiah($sc['new_ppn'] - $sc['old_ppn']) . "</td>
                            </tr>
                            <tr class=\"doc-total-row\">
                                <td><strong>Total Tagihan / Bulan</strong></td>
                                <td><strong>" . formatRupiah($sc['old_total']) . "</strong></td>
                                <td><strong>" . formatRupiah($sc['new_total']) . "</strong></td>
                                <td class=\"text-right\"><strong>" . formatSignedRupiah($sc['total_delta']) . "/bln</strong></td>
                            </tr>
                        </tbody>
                    </table>
                    {$prorateSection}
                    <p style=\"margin:6px 0 3px;font-weight:700;font-size:10.5px;\">Ketentuan Addendum:</p>
                    <ol class=\"doc-list\" style=\"margin-top:2px;\">
                        {$clauses}
                        <li>Addendum ini menjadi bagian yang tidak terpisahkan dari PKS / PO awal pelanggan; ketentuan lain yang tidak diubah tetap berlaku sepenuhnya.</li>
                    </ol>
                    " . ($customNotes ? "<p><strong>Catatan Khusus:</strong> " . nl2br(e($customNotes)) . "</p>" : "") . "
                </div>
                " . renderDualSignature($company, $custCompany, $picName, $picTitle, $city, $tglIndo, $stampSvg, false) . "
            ";
            break;

        default:
            $subject = $ovSubject !== '' ? $ovSubject : ("Surat Resmi - " . $customer['company_name']);
            $bodyHtml = renderLetterHeaderBlock($letterNumber, '-', $subject, $city, $tglIndo, $picName, $picTitle, $custCompany, $custAddr)
                . "<div class=\"doc-body\"><p>" . nl2br(e($customNotes ?: 'Surat korespondensi resmi.')) . "</p></div>"
                . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, $creatorName, $creatorTitle);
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
        $logoVer = (int)(@filemtime(__DIR__ . '/../assets/img/viruzs-logo.png') ?: time());
        $brandHtml = "
        <div class=\"doc-viruzs-brand doc-viruzs-brand-official\">
            <img src=\"assets/img/viruzs-logo.png?v={$logoVer}\" alt=\"{$legal}\" class=\"doc-viruzs-logo-img\" />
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
    return '';
}

function renderSingleSignature(array $company, string $city, string $tglIndo, string $stampSvg, bool $useDirector, string $overrideName = '', string $overrideTitle = ''): string
{
    $signerName = $useDirector
        ? e($company['director_name'])
        : e($overrideName !== '' ? $overrideName : $company['sales_manager_name']);
    $signerTitle = $useDirector
        ? e($company['director_title'])
        : e($overrideTitle !== '' ? $overrideTitle : $company['sales_manager_title']);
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

function renderQuotationApprovalSignature(array $company, string $custCompany, string $picName, string $city, string $tglIndo, string $stampSvg, string $overrideName = '', string $overrideTitle = ''): string
{
    $approvalYear = date('Y');
    $signerName = e($overrideName !== '' ? $overrideName : $company['sales_manager_name']);
    $signerTitle = e($overrideTitle !== '' ? $overrideTitle : $company['sales_manager_title']);
    return "
    <div class=\"doc-sig-dual\">
        <div class=\"doc-sig-box\">
            <div>Hormat kami,</div>
            <div><strong>" . e($company['legal_name']) . "</strong></div>
            <div class=\"doc-sig-space\">{$stampSvg}</div>
            <div class=\"doc-sig-name\">{$signerName}</div>
            <div class=\"doc-sig-title\">{$signerTitle}</div>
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

function buildBillingInvoiceHtml(array $company, array $customer, array $invoice, array $payments = []): array
{
    $primary = $company['primary_color'] ?: '#1e3a8a';
    $city = $company['city'] ?: 'Jakarta';
    $brandInitials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $company['brand_code'] ?: $company['company_name']), 0, 3));
    $invNo = (string)($invoice['invoice_number'] ?? '-');
    $issueDate = (string)($invoice['issue_date'] ?? date('Y-m-d'));
    $dueDate = (string)($invoice['due_date'] ?? date('Y-m-d', strtotime($issueDate . ' +14 days')));
    $tglIndo = formatTanggalIndo($issueDate);
    $dueIndo = formatTanggalIndo($dueDate);
    $periodRaw = trim((string)($invoice['billing_period'] ?? ''));
    $periodLabel = $periodRaw !== '' ? $periodRaw : date('Y-m', strtotime($issueDate));
    $invType = (string)($invoice['invoice_type'] ?? 'monthly');
    $typeLabels = [
        'monthly' => 'Tagihan Langganan Bulanan (MRC)',
        'activation' => 'Proforma / Tagihan Aktivasi & OTC',
        'custom' => 'Tagihan Layanan / Ad-Hoc',
    ];
    $typeLabel = $typeLabels[$invType] ?? 'Tagihan Resmi Layanan';

    $custCompany = e((string)($customer['company_name'] ?? '-'));
    $custAddr = e((string)($customer['address'] ?? '-'));
    $picName = e((string)($customer['pic_name'] ?: 'Bagian Keuangan'));
    $picTitle = e((string)($customer['pic_title'] ?: 'Finance / Procurement'));
    $cid = e((string)($customer['customer_cid'] ?: 'PROSES-AKTIVASI'));

    $statusRaw = strtolower((string)($invoice['status'] ?? 'unpaid'));
    $today = date('Y-m-d');
    if (in_array($statusRaw, ['unpaid', 'partial'], true) && $dueDate !== '' && $dueDate < $today) {
        $statusRaw = 'overdue';
    }
    $statusMap = [
        'paid' => ['LUNAS', '#15803d', '#dcfce7', '#86efac'],
        'partial' => ['DIBAYAR SEBAGIAN', '#1d4ed8', '#dbeafe', '#93c5fd'],
        'overdue' => ['JATUH TEMPO', '#b91c1c', '#fee2e2', '#fca5a5'],
        'void' => ['DIBATALKAN (VOID)', '#475569', '#f1f5f9', '#cbd5e1'],
        'unpaid' => ['BELUM LUNAS', '#b45309', '#fef3c7', '#fcd34d'],
    ];
    [$stLabel, $stColor, $stBg, $stBorder] = $statusMap[$statusRaw] ?? $statusMap['unpaid'];

    $items = json_decode((string)($invoice['items_json'] ?? '[]'), true);
    if (!is_array($items) || count($items) === 0) {
        $items = [[
            'description' => ($invoice['package_name'] ?: 'Layanan Internet Korporat') . ($periodRaw ? " (Periode {$periodRaw})" : ''),
            'qty' => '1',
            'unit_price' => (float)($invoice['subtotal'] ?? 0),
            'amount' => (float)($invoice['subtotal'] ?? 0),
        ]];
    }

    $rowsHtml = '';
    foreach ($items as $idx => $it) {
        $desc = e((string)($it['description'] ?? 'Item Layanan'));
        $qty = e((string)($it['qty'] ?? '1'));
        $unitPrice = (float)($it['unit_price'] ?? 0);
        $amount = (float)($it['amount'] ?? $unitPrice);
        $rowsHtml .= "
            <tr>
                <td class=\"text-center\">" . ($idx + 1) . "</td>
                <td>{$desc}</td>
                <td class=\"text-center\">{$qty}</td>
                <td class=\"text-right\">" . formatRupiah($unitPrice) . "</td>
                <td class=\"text-right\"><strong>" . formatRupiah($amount) . "</strong></td>
            </tr>
        ";
    }

    $subtotal = (float)($invoice['subtotal'] ?? 0);
    $discount = (float)($invoice['discount_amount'] ?? 0);
    $dpp = max(0.0, $subtotal - $discount);
    $taxRate = (float)($invoice['tax_rate'] ?? 11);
    $taxAmount = (float)($invoice['tax_amount'] ?? 0);
    $totalAmount = (float)($invoice['total_amount'] ?? ($dpp + $taxAmount));
    $paidAmount = (float)($invoice['paid_amount'] ?? 0);
    $remaining = max(0.0, $totalAmount - $paidAmount);

    $discountRow = $discount > 0
        ? "<tr><td colspan=\"4\" class=\"text-right\">Diskon / Potongan</td><td class=\"text-right\">-" . formatRupiah($discount) . "</td></tr>"
        : '';
    $dppRow = "<tr><td colspan=\"4\" class=\"text-right\">Dasar Pengenaan Pajak (DPP)</td><td class=\"text-right\">" . formatRupiah($dpp) . "</td></tr>";
    $taxRow = $taxRate > 0
        ? "<tr><td colspan=\"4\" class=\"text-right\">PPN " . e((string)$taxRate) . "%</td><td class=\"text-right\">" . formatRupiah($taxAmount) . "</td></tr>"
        : "<tr><td colspan=\"4\" class=\"text-right\">Pajak (Non-PPN)</td><td class=\"text-right\">Rp 0</td></tr>";
    $paidRows = $paidAmount > 0 ? "
        <tr><td colspan=\"4\" class=\"text-right\">Sudah Dibayar</td><td class=\"text-right\" style=\"color:#15803d;font-weight:700;\">-" . formatRupiah($paidAmount) . "</td></tr>
        <tr class=\"doc-total-row\"><td colspan=\"4\" class=\"text-right\"><strong>SISA TAGIHAN</strong></td><td class=\"text-right\"><strong>" . formatRupiah($remaining) . "</strong></td></tr>
    " : '';

    $paymentHistoryHtml = '';
    if (count($payments) > 0) {
        $pLines = '';
        foreach ($payments as $p) {
            $pLines .= "<li><strong>" . e((string)$p['payment_number']) . "</strong> &bull; " . e(formatTanggalIndo((string)$p['payment_date'])) . " &bull; " . e((string)$p['method']) . ($p['reference_no'] ? " (Ref: " . e((string)$p['reference_no']) . ")" : '') . " &mdash; <strong>" . formatRupiah((float)$p['amount']) . "</strong></li>";
        }
        $paymentHistoryHtml = "
        <div class=\"doc-highlight-box\" style=\"border-left-color:#16a34a;margin-top:8px;\">
            <div class=\"doc-box-title\">Riwayat Pembayaran Diterima:</div>
            <ul class=\"doc-list\" style=\"margin-bottom:0;\">{$pLines}</ul>
        </div>";
    }

    $notesHtml = trim((string)($invoice['notes'] ?? '')) !== ''
        ? "<p><strong>Catatan Invoice:</strong> " . nl2br(e((string)$invoice['notes'])) . "</p>"
        : '';

    $kopSurat = renderKopSurat($company, $primary, $brandInitials);
    $stampSvg = renderDigitalStamp($company['company_name'], $invNo, $primary);
    $subject = "Invoice Penagihan {$invNo} - " . ($customer['company_name'] ?? 'Pelanggan');

    $bodyHtml = "
        <div style=\"display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:10px;border-bottom:2px solid {$primary};padding-bottom:8px;\">
            <div>
                <div style=\"font-size:18px;font-weight:800;letter-spacing:.5px;color:{$primary};\">INVOICE PENAGIHAN RESMI</div>
                <div style=\"font-size:11.5px;color:#475569;margin-top:2px;\">{$typeLabel} &bull; Periode: <strong>" . e($periodLabel) . "</strong></div>
            </div>
            <div style=\"text-align:right;\">
                <div style=\"display:inline-block;padding:4px 12px;border-radius:6px;font-size:11px;font-weight:800;letter-spacing:.6px;color:{$stColor};background:{$stBg};border:1.5px solid {$stBorder};\">{$stLabel}</div>
                <div style=\"font-size:11px;color:#334155;margin-top:4px;\">No. Invoice: <strong>" . e($invNo) . "</strong></div>
            </div>
        </div>

        <div style=\"display:grid;grid-template-columns:1.25fr 1fr;gap:12px;margin-bottom:10px;font-size:11.5px;\">
            <div style=\"background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;\">
                <div style=\"font-size:10px;text-transform:uppercase;letter-spacing:.4px;color:#64748b;font-weight:700;margin-bottom:3px;\">Ditagihkan Kepada:</div>
                <div style=\"font-weight:700;font-size:12.5px;color:#0f172a;\">{$custCompany}</div>
                <div>CID: <strong>{$cid}</strong> &bull; Segmen: " . e((string)($customer['segment'] ?? '-')) . "</div>
                <div>Up: {$picName} ({$picTitle})</div>
                <div style=\"color:#475569;\">{$custAddr}</div>
            </div>
            <div style=\"background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;\">
                <div style=\"font-size:10px;text-transform:uppercase;letter-spacing:.4px;color:#64748b;font-weight:700;margin-bottom:3px;\">Detail Dokumen Tagihan:</div>
                <table style=\"width:100%;font-size:11px;border-collapse:collapse;\">
                    <tr><td style=\"color:#64748b;padding:1px 0;\">Tanggal Terbit</td><td style=\"text-align:right;font-weight:600;\">{$tglIndo}</td></tr>
                    <tr><td style=\"color:#64748b;padding:1px 0;\">Jatuh Tempo</td><td style=\"text-align:right;font-weight:700;color:#b91c1c;\">{$dueIndo}</td></tr>
                    <tr><td style=\"color:#64748b;padding:1px 0;\">No. PO / Kontrak</td><td style=\"text-align:right;font-weight:600;\">" . e((string)($customer['po_number'] ?: '-')) . "</td></tr>
                    <tr><td style=\"color:#64748b;padding:1px 0;\">NPWP Penyedia</td><td style=\"text-align:right;\">" . e((string)($company['npwp'] ?: '-')) . "</td></tr>
                </table>
            </div>
        </div>

        <div class=\"doc-body\">
            <table class=\"doc-table\">
                <thead>
                    <tr>
                        <th style=\"width:6%\" class=\"text-center\">No</th>
                        <th style=\"width:46%\">Deskripsi Layanan / Keterangan</th>
                        <th style=\"width:12%\" class=\"text-center\">Qty</th>
                        <th style=\"width:18%\" class=\"text-right\">Harga Satuan</th>
                        <th style=\"width:18%\" class=\"text-right\">Jumlah (IDR)</th>
                    </tr>
                </thead>
                <tbody>{$rowsHtml}</tbody>
                <tfoot>
                    <tr><td colspan=\"4\" class=\"text-right\">Subtotal</td><td class=\"text-right\">" . formatRupiah($subtotal) . "</td></tr>
                    {$discountRow}
                    {$dppRow}
                    {$taxRow}
                    <tr class=\"doc-total-row\">
                        <td colspan=\"4\" class=\"text-right\"><strong>TOTAL TAGIHAN (INCL. PPN)</strong></td>
                        <td class=\"text-right\"><strong>" . formatRupiah($totalAmount) . "</strong></td>
                    </tr>
                    {$paidRows}
                </tfoot>
            </table>
            <p style=\"margin:6px 0;\"><em>Terbilang: # " . terbilang($remaining > 0 && $statusRaw !== 'paid' ? $remaining : $totalAmount) . " Rupiah #</em></p>

            <div class=\"doc-highlight-box\">
                <div class=\"doc-box-title\">Informasi Rekening Pembayaran Resmi:</div>
                <div style=\"display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:11.5px;margin-top:4px;\">
                    <div>
                        Bank: <strong>" . e((string)($company['bank_name'] ?: '-')) . "</strong><br>
                        No. Rekening: <strong>" . e((string)($company['bank_account_no'] ?: '-')) . "</strong><br>
                        Atas Nama: <strong>" . e((string)($company['bank_account_name'] ?: $company['legal_name'])) . "</strong>
                    </div>
                    <div>
                        Mohon cantumkan nomor invoice <strong>" . e($invNo) . "</strong> pada berita transfer dan kirimkan konfirmasi bukti bayar ke email <strong>" . e((string)($company['email'] ?: '-')) . "</strong> atau WhatsApp <strong>" . e((string)($company['whatsapp'] ?: $company['phone'])) . "</strong>.
                    </div>
                </div>
            </div>
            {$paymentHistoryHtml}
            {$notesHtml}
        </div>
        " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, false, trim((string)($invoice['created_by'] ?? '')), trim((string)($invoice['created_by'] ?? '')) !== '' ? 'Finance & Billing' : '') . "
    ";

    $footerHtml = renderViruzsFooter($company, $primary);
    $watermarkHtml = renderViruzsWatermark($primary);
    $fullHtml = "<div class=\"doc-sheet doc-sheet-viruzs\" style=\"--doc-primary: {$primary}; --doc-accent: #f27c1e;\">{$watermarkHtml}<div class=\"doc-sheet-top\">{$kopSurat}<div class=\"doc-main-content\">{$bodyHtml}</div></div>{$footerHtml}</div>";

    return [
        'subject' => $subject,
        'html' => $fullHtml,
    ];
}

function buildFinancialReportHtml(array $company, string $periodLabel, array $summary, array $monthlyRows, array $segmentRows, array $invoices): array
{
    $primary = $company['primary_color'] ?: '#1e3a8a';
    $city = $company['city'] ?: 'Jakarta';
    $brandInitials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $company['brand_code'] ?: $company['company_name']), 0, 3));
    $reportNo = 'FIN-RPT/' . date('Y/m/d');
    $tglIndo = formatTanggalIndo(date('Y-m-d'));

    $kopSurat = renderKopSurat($company, $primary, $brandInitials);
    $stampSvg = renderDigitalStamp($company['company_name'], $reportNo, $primary);

    $monthlyHtml = '';
    foreach ($monthlyRows as $m) {
        $monthlyHtml .= "
            <tr>
                <td><strong>" . e((string)$m['period']) . "</strong></td>
                <td class=\"text-center\">" . (int)$m['count'] . "</td>
                <td class=\"text-right\">" . formatRupiah((float)$m['dpp']) . "</td>
                <td class=\"text-right\">" . formatRupiah((float)$m['ppn']) . "</td>
                <td class=\"text-right\">" . formatRupiah((float)$m['cost']) . "</td>
                <td class=\"text-right\" style=\"color:#15803d;font-weight:700;\">" . formatRupiah((float)$m['profit']) . "</td>
                <td class=\"text-right\" style=\"color:#1d4ed8;font-weight:700;\">" . formatRupiah((float)$m['cash_in']) . "</td>
                <td class=\"text-right\" style=\"color:#b45309;\">" . formatRupiah((float)$m['receivable']) . "</td>
            </tr>
        ";
    }
    if ($monthlyHtml === '') {
        $monthlyHtml = "<tr><td colspan=\"8\" class=\"text-center\">Belum ada data transaksi pada periode ini.</td></tr>";
    }

    $segHtml = '';
    foreach ($segmentRows as $s) {
        $segHtml .= "
            <tr>
                <td><strong>" . e((string)$s['segment']) . "</strong></td>
                <td class=\"text-center\">" . (int)$s['count'] . "</td>
                <td class=\"text-right\">" . formatRupiah((float)$s['total_billed']) . "</td>
                <td class=\"text-right\" style=\"color:#15803d;font-weight:700;\">" . formatRupiah((float)$s['cash_in']) . "</td>
                <td class=\"text-right\" style=\"color:#b91c1c;\">" . formatRupiah((float)$s['receivable']) . "</td>
            </tr>
        ";
    }
    if ($segHtml === '') {
        $segHtml = "<tr><td colspan=\"5\" class=\"text-center\">Belum ada rincian segmen.</td></tr>";
    }

    $invHtml = '';
    $limitInv = array_slice($invoices, 0, 25);
    foreach ($limitInv as $inv) {
        $rem = max(0.0, (float)$inv['total_amount'] - (float)$inv['paid_amount']);
        $st = strtoupper((string)$inv['status']);
        $invHtml .= "
            <tr>
                <td><strong>" . e((string)$inv['invoice_number']) . "</strong></td>
                <td>" . e((string)($inv['company_name'] ?? '-')) . "</td>
                <td class=\"text-center\">" . e((string)($inv['billing_period'] ?: '-')) . "</td>
                <td class=\"text-right\">" . formatRupiah((float)$inv['total_amount']) . "</td>
                <td class=\"text-right\">" . formatRupiah((float)$inv['paid_amount']) . "</td>
                <td class=\"text-right\">" . formatRupiah($rem) . "</td>
                <td class=\"text-center\"><strong>" . e($st) . "</strong></td>
            </tr>
        ";
    }
    if ($invHtml === '') {
        $invHtml = "<tr><td colspan=\"7\" class=\"text-center\">Tidak ada daftar invoice.</td></tr>";
    }

    $bodyHtml = "
        <div class=\"doc-pks-header\" style=\"margin-bottom:10px;\">
            <div class=\"doc-pks-title\">LAPORAN KEUANGAN, ARUS KAS &amp; LABA KOTOR LAYANAN</div>
            <div class=\"doc-pks-number\">Periode: <strong>" . e($periodLabel) . "</strong> &bull; Dicetak: {$tglIndo}</div>
        </div>
        <div class=\"doc-body\">
            <table class=\"doc-table\" style=\"margin-bottom:10px;\">
                <thead>
                    <tr>
                        <th style=\"width:35%\">Indikator Keuangan</th>
                        <th style=\"width:25%\" class=\"text-right\">Nilai (IDR)</th>
                        <th style=\"width:40%\">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>Total Tagihan Terbit (Gross incl. PPN)</td><td class=\"text-right\"><strong>" . formatRupiah((float)$summary['total_billed']) . "</strong></td><td>" . (int)$summary['invoice_count'] . " invoice aktif (non-void)</td></tr>
                    <tr><td>Pendapatan Bersih / Omzet (DPP)</td><td class=\"text-right\"><strong>" . formatRupiah((float)$summary['total_dpp']) . "</strong></td><td>Pendapatan sebelum PPN 11%</td></tr>
                    <tr><td>Kewajiban PPN 11%</td><td class=\"text-right\">" . formatRupiah((float)$summary['total_tax']) . "</td><td>Pajak Pertambahan Nilai terhitung</td></tr>
                    <tr><td>Total HPP / Modal Layanan Paket</td><td class=\"text-right\">" . formatRupiah((float)$summary['total_cost']) . "</td><td>Akumulasi estimasi biaya bandwidth &amp; modal</td></tr>
                    <tr><td><strong>Estimasi Laba Kotor (Gross Profit)</strong></td><td class=\"text-right\" style=\"color:#15803d;\"><strong>" . formatRupiah((float)$summary['gross_profit']) . " (" . number_format((float)$summary['margin_pct'], 1) . "%)</strong></td><td>DPP Omzet dikurangi Total HPP Modal</td></tr>
                    <tr><td><strong>Kas Masuk Realisasi (Cash-In Terbayar)</strong></td><td class=\"text-right\" style=\"color:#1d4ed8;\"><strong>" . formatRupiah((float)$summary['total_paid']) . "</strong></td><td>Collection rate " . number_format((float)$summary['collection_pct'], 1) . "%</td></tr>
                    <tr><td><strong>Piutang Usaha (AR Belum Lunas)</strong></td><td class=\"text-right\" style=\"color:#b91c1c;\"><strong>" . formatRupiah((float)$summary['total_receivable']) . "</strong></td><td>Termasuk overdue " . formatRupiah((float)$summary['total_overdue']) . "</td></tr>
                </tbody>
            </table>

            <div style=\"font-weight:700;font-size:11.5px;color:{$primary};margin:8px 0 4px;\">1. Rekap Arus Kas &amp; Laba Kotor Per Periode</div>
            <table class=\"doc-table\" style=\"margin-bottom:10px;font-size:10.5px;\">
                <thead>
                    <tr>
                        <th>Periode</th><th class=\"text-center\">Inv</th><th class=\"text-right\">Omzet DPP</th><th class=\"text-right\">PPN 11%</th><th class=\"text-right\">HPP Modal</th><th class=\"text-right\">Laba Kotor</th><th class=\"text-right\">Kas Masuk</th><th class=\"text-right\">Piutang</th>
                    </tr>
                </thead>
                <tbody>{$monthlyHtml}</tbody>
            </table>

            <div style=\"font-weight:700;font-size:11.5px;color:{$primary};margin:8px 0 4px;\">2. Kontribusi Pendapatan Per Segmen</div>
            <table class=\"doc-table\" style=\"margin-bottom:10px;font-size:10.5px;\">
                <thead>
                    <tr>
                        <th>Segmen</th><th class=\"text-center\">Jumlah Inv</th><th class=\"text-right\">Total Tagihan</th><th class=\"text-right\">Kas Masuk</th><th class=\"text-right\">Piutang</th>
                    </tr>
                </thead>
                <tbody>{$segHtml}</tbody>
            </table>

            <div style=\"font-weight:700;font-size:11.5px;color:{$primary};margin:8px 0 4px;\">3. Daftar Invoice Periode Ini" . (count($invoices) > 25 ? ' (25 Terbaru)' : '') . "</div>
            <table class=\"doc-table\" style=\"font-size:10px;\">
                <thead>
                    <tr>
                        <th>No. Invoice</th><th>Pelanggan</th><th class=\"text-center\">Periode</th><th class=\"text-right\">Total</th><th class=\"text-right\">Terbayar</th><th class=\"text-right\">Sisa</th><th class=\"text-center\">Status</th>
                    </tr>
                </thead>
                <tbody>{$invHtml}</tbody>
            </table>
        </div>
        " . renderSingleSignature($company, $city, $tglIndo, $stampSvg, true) . "
    ";

    $footerHtml = renderViruzsFooter($company, $primary);
    $watermarkHtml = renderViruzsWatermark($primary);
    $fullHtml = "<div class=\"doc-sheet doc-sheet-viruzs doc-print-compact\" style=\"--doc-primary: {$primary}; --doc-accent: #f27c1e;\">{$watermarkHtml}<div class=\"doc-sheet-top\">{$kopSurat}<div class=\"doc-main-content\">{$bodyHtml}</div></div>{$footerHtml}</div>";

    return [
        'subject' => "Laporan Keuangan & Penagihan - {$periodLabel}",
        'html' => $fullHtml,
    ];
}
