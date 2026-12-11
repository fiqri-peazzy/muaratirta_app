<?php

function getTagihanDetail($id_pel)
{
    $baseUrl = $_ENV['TAGIHAN_DETAIL_API_URL'] ?? 'http://gorontalo.homeip.net/webapi/pelanggan/getTagihanDetail';
    $token = $_ENV['TAGIHAN_API_TOKEN'] ?? '';
    $detail = callPelangganApi($baseUrl, $token, $id_pel, 'getTagihanDetail');

    if (($detail['status'] ?? null) !== 'true' || !isset($detail['pelanggan']) || !is_array($detail['pelanggan'])) {
        return $detail;
    }

    $summary = getTagihanSummary($id_pel);
    if (($summary['status'] ?? null) !== 'true') {
        if (!empty($summary['message'])) {
            error_log('getTagihan summary unavailable for id_pel=' . $id_pel . ': ' . $summary['message']);
        }
        return $detail;
    }

    if (
        !isset($summary['pelanggan'])
        || !is_array($summary['pelanggan'])
        || empty($summary['pelanggan'][0])
        || !is_array($summary['pelanggan'][0])
    ) {
        return $detail;
    }

    $detailTotal = 0;
    foreach ($detail['pelanggan'] as $row) {
        if (!isset($row['TAGIHAN']) || !is_numeric($row['TAGIHAN'])) {
            error_log('getTagihanDetail invalid TAGIHAN amount for id_pel=' . $id_pel);
            return $detail;
        }
        $detailTotal += (float) $row['TAGIHAN'];
    }

    $summaryRow = $summary['pelanggan'][0];
    if (
        !isset($summaryRow['TAGIHAN'])
        || !is_numeric($summaryRow['TAGIHAN'])
        || abs($detailTotal - (float) $summaryRow['TAGIHAN']) > 0.01
    ) {
        error_log('getTagihan and getTagihanDetail totals do not match for id_pel=' . $id_pel);
        return $detail;
    }

    foreach ($summary['pelanggan'] as $summaryRow) {
        $retribusi = $summaryRow['RET'] ?? null;
        $period = trim((string) ($summaryRow['PERIODE'] ?? ''));
        if (!is_numeric($retribusi) || (float) $retribusi <= 0) {
            continue;
        }
        if ($period === '') {
            error_log('getTagihan response has RET without PERIODE for id_pel=' . $id_pel);
            continue;
        }

        $matchedPeriod = false;
        foreach ($detail['pelanggan'] as $index => $detailRow) {
            if (trim((string) ($detailRow['PERIODE'] ?? '')) !== $period) {
                continue;
            }
            $matchedPeriod = true;

            $detailRetribusi = $detailRow['RET'] ?? null;
            if (is_numeric($detailRetribusi) && (float) $detailRetribusi > 0) {
                if (abs((float) $detailRetribusi - (float) $retribusi) > 0.01) {
                    error_log('getTagihan RET differs from getTagihanDetail RET for id_pel=' . $id_pel . ', period=' . $period);
                }
            } else {
                if (!isset($detailRow['TAGIHAN']) || !is_numeric($detailRow['TAGIHAN']) || (float) $retribusi > (float) $detailRow['TAGIHAN']) {
                    error_log('getTagihan RET exceeds period TAGIHAN for id_pel=' . $id_pel . ', period=' . $period);
                    break;
                }
                $detail['pelanggan'][$index]['RET'] = $retribusi;
            }

            break;
        }

        if (!$matchedPeriod) {
            error_log('getTagihan RET period not found in getTagihanDetail for id_pel=' . $id_pel . ', period=' . $period);
        }
    }

    return $detail;
}

function getTagihanSummary($id_pel)
{
    $baseUrl = $_ENV['TAGIHAN_API_URL'] ?? 'http://gorontalo.homeip.net/webapi/pelanggan/getTagihan';
    $token = $_ENV['TAGIHAN_API_TOKEN'] ?? '';
    return callPelangganApi($baseUrl, $token, $id_pel, 'getTagihan');
}

/**
 * Legacy customer-level retribution lookup; it does not identify a billing period.
 *
 * @return int|null Customer-level retribution, or null if the API request fails
 */
function getRetribusiPelanggan($id_pel)
{
    $baseUrl = $_ENV['RETRIBUSI_API_URL'] ?? 'http://103.133.223.242/webapinew/pelanggan/getRetribusiPelanggan';
    // Endpoint retribusi punya token sendiri; fallback ke token tagihan jika belum di-set
    $token = $_ENV['RETRIBUSI_API_TOKEN'] ?? $_ENV['TAGIHAN_API_TOKEN'] ?? '';
    $data = callPelangganApi($baseUrl, $token, $id_pel, 'getRetribusiPelanggan');

    if (($data['status'] ?? null) !== 'true') {
        return null;
    }

    return (int) ($data['pelanggan'][0]['RETRIB'] ?? 0);
}

function callPelangganApi($baseUrl, $token, $id_pel, $label)
{
    // Validasi ketat: fungsi ini menyusun URL ke API eksternal, jadi $id_pel wajib
    // numeric saja sebelum dipakai (menutup celah injeksi parameter/URL sekalipun
    // pemanggil saat ini sudah validasi juga - defense in depth).
    if (!is_numeric($id_pel)) {
        return ['status' => false, 'message' => 'No Sambung tidak valid'];
    }

    $url = $baseUrl . '?token=' . urlencode($token) . '&nosamw=' . urlencode($id_pel);
    $headers = array(
        "Content-Type: application/json; charset=UTF-8"
    );

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            error_log($label . ' curl error: ' . $curlError);
            return ['status' => false, 'message' => 'Gagal menghubungi server API'];
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            error_log($label . ' HTTP ' . $httpCode . ' for id_pel=' . $id_pel);
            return ['status' => false, 'message' => 'Server API mengembalikan error'];
        }
    } else {
        // Fallback using file_get_contents if cURL is disabled
        $options = [
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => 10
            ]
        ];
        $response = @file_get_contents($url, false, stream_context_create($options));

        if ($response === false) {
            return ['status' => false, 'message' => 'Gagal menghubungi server API'];
        }
    }

    $decoded = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log($label . ' invalid JSON response for id_pel=' . $id_pel);
        return ['status' => false, 'message' => 'Respon server API tidak valid'];
    }

    return $decoded;
}
