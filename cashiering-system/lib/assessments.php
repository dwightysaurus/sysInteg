<?php
/**
 * Fee assessments and payments — the business rules of the Cashiering System.
 *
 *  - The Registration Portal sends a submitted enrollment; we compute the
 *    itemized fees and store an assessment (one per enrollment_ref).   -> Requirement 2
 *  - The cashier records a payment; zero/negative amounts are rejected,
 *    an OR number is issued, and the portal is notified.               -> Requirement 3
 */

function api_online(): bool
{
    return setting('api_online', '1') === '1';
}

/** Fee rules (from the settings table). */
function fee_rules(): array
{
    return [
        'tuition_per_unit'  => (float)setting('tuition_per_unit', '150'),
        'laboratory_fee'    => (float)setting('laboratory_fee', '1200'),
        'miscellaneous_fee' => (float)setting('miscellaneous_fee', '1850'),
    ];
}

/** Itemized fees for a list of subjects. */
function compute_fees(int $units, array $subjects): array
{
    $r = fee_rules();
    $hasLab = false;
    foreach ($subjects as $s) {
        $hasLab = $hasLab || !empty($s['has_lab']);
    }
    $items = [
        ['label' => sprintf('Tuition (₱%s × %d units)', number_format($r['tuition_per_unit'], 0), $units),
         'amount' => round($r['tuition_per_unit'] * $units, 2)],
        ['label' => 'Laboratory fee', 'amount' => $hasLab ? round($r['laboratory_fee'], 2) : 0.0],
        ['label' => 'Miscellaneous fees', 'amount' => round($r['miscellaneous_fee'], 2)],
    ];
    return ['items' => $items, 'total' => round(array_sum(array_column($items, 'amount')), 2)];
}

function find_assessment(int $id, bool $forUpdate = false): ?array
{
    return db_one('SELECT * FROM assessments WHERE id = ?' . ($forUpdate ? ' FOR UPDATE' : ''), [$id]);
}

function find_assessment_by_ref(string $ref): ?array
{
    return db_one('SELECT * FROM assessments WHERE enrollment_ref = ?', [$ref]);
}

function assessment_items(int $id): array
{
    return array_map(
        fn($i) => ['label' => $i['label'], 'amount' => (float)$i['amount']],
        db_all('SELECT label, amount FROM assessment_items WHERE assessment_id = ? ORDER BY sort_order, id', [$id])
    );
}

function assessment_subjects(int $id): array
{
    return db_all('SELECT code, title, units, has_lab, section, schedule FROM assessment_subjects WHERE assessment_id = ? ORDER BY id', [$id]);
}

function assessment_payment(int $id): ?array
{
    return db_one(
        'SELECT p.*, CONCAT(u.first_name, " ", u.last_name) AS cashier_name
           FROM payments p JOIN users u ON u.id = p.cashier_id
          WHERE p.assessment_id = ?',
        [$id]
    );
}

/** The assessment object exchanged with the Registration Portal (see API.md). */
function assessment_public(array $a): array
{
    $p = assessment_payment((int)$a['id']);
    return [
        'assessment_no'  => $a['assessment_no'],
        'enrollment_ref' => $a['enrollment_ref'],
        'student_no'     => $a['student_no'],
        'term'           => $a['term'],
        'total_units'    => (int)$a['total_units'],
        'items'          => assessment_items((int)$a['id']),
        'total'          => (float)$a['total'],
        'status'         => $a['status'],
        'amount_paid'    => $p ? (float)$p['amount_paid'] : null,
        'or_number'      => $p['or_number'] ?? null,
        'paid_at'        => $p['paid_at'] ?? null,
    ];
}

/**
 * Create the assessment for an enrollment sent by the portal.
 * Idempotent: the same enrollment_ref always returns the same assessment.
 * Returns [assessment row, bool created].
 */
function create_assessment(array $p): array
{
    $ref = trim((string)($p['enrollment_ref'] ?? ''));
    $student = $p['student'] ?? null;
    $subjects = $p['subjects'] ?? null;
    if ($ref === '' || !is_array($student) || empty($student['student_no']) || !is_array($subjects) || !$subjects) {
        throw new ApiError('VALIDATION', 'enrollment_ref, student.student_no and subjects are required.', 422);
    }
    foreach ($subjects as $s) {
        if (empty($s['code']) || !isset($s['units']) || (int)$s['units'] < 1) {
            throw new ApiError('VALIDATION', 'Each subject needs a code and units.', 422);
        }
    }

    $existing = find_assessment_by_ref($ref);
    if ($existing) {
        return [$existing, false];
    }

    $units = array_sum(array_map(fn($s) => (int)$s['units'], $subjects));
    $fees = compute_fees($units, $subjects);
    $name = trim(($student['last_name'] ?? '') . ', ' . ($student['first_name'] ?? ''), ', ');

    $pdo = db();
    $pdo->beginTransaction();
    try {
        db_query(
            'INSERT INTO assessments (enrollment_ref, student_no, student_name, program, year_level, term, total_units, total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                mb_substr($ref, 0, 30), mb_substr((string)$student['student_no'], 0, 20), mb_substr($name ?: '—', 0, 170),
                mb_substr((string)($student['program'] ?? ''), 0, 20), isset($student['year_level']) ? (int)$student['year_level'] : null,
                mb_substr((string)($p['term'] ?? ''), 0, 50), $units, $fees['total'],
            ]
        );
        $id = (int)$pdo->lastInsertId();
        db_query('UPDATE assessments SET assessment_no = ? WHERE id = ?', [sprintf('AS-%s-%06d', date('Y'), $id), $id]);

        foreach ($fees['items'] as $i => $item) {
            db_query(
                'INSERT INTO assessment_items (assessment_id, label, amount, sort_order) VALUES (?, ?, ?, ?)',
                [$id, $item['label'], $item['amount'], $i]
            );
        }
        foreach ($subjects as $s) {
            db_query(
                'INSERT INTO assessment_subjects (assessment_id, code, title, units, has_lab, section, schedule) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $id, mb_substr((string)$s['code'], 0, 20), mb_substr((string)($s['title'] ?? ''), 0, 150), (int)$s['units'],
                    !empty($s['has_lab']) ? 1 : 0, mb_substr((string)($s['section'] ?? ''), 0, 20), mb_substr((string)($s['schedule'] ?? ''), 0, 60),
                ]
            );
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        // Two requests for the same enrollment at the same time: return the one that won.
        if ($e->getCode() === '23000' && ($row = find_assessment_by_ref($ref))) {
            return [$row, false];
        }
        throw $e;
    }

    $row = find_assessment($id);
    audit('Assessment created', $row['assessment_no'] . ' · ' . $ref . ' · ' . peso($row['total']), null);
    return [$row, true];
}

/**
 * Cashier records a payment. Returns [payment row or null, error message or null].
 * Rules: amount must be > 0 and cover the total; cash change must be below
 * max_change (₱1,000, the largest bill, so a bigger number is a typo);
 * GCash/Card must be exact; one payment per assessment.
 */
function record_payment(int $assessmentId, $tendered, string $method, string $referenceNo, array $cashier): array
{
    if (!is_numeric($tendered) || (float)$tendered <= 0) {
        return [null, 'Amount must be greater than zero.'];
    }
    if (!is_finite((float)$tendered) || (float)$tendered > 99999999) {   // DECIMAL(10,2) limit
        return [null, 'Enter a valid amount.'];
    }
    $tendered = round((float)$tendered, 2);
    if (!in_array($method, ['Cash', 'GCash', 'Card'], true)) {
        return [null, 'Choose a payment method.'];
    }
    if ($method !== 'Cash' && trim($referenceNo) === '') {
        return [null, 'Enter the ' . $method . ' reference number.'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $a = find_assessment($assessmentId, true);
        if (!$a) {
            $pdo->rollBack();
            return [null, 'Assessment not found.'];
        }
        if ($a['status'] === 'paid') {
            $pdo->rollBack();
            return [null, 'This assessment is already paid.'];
        }
        $total = (float)$a['total'];
        if ($tendered < $total) {
            $pdo->rollBack();
            return [null, 'Amount is less than the total due (' . peso($total) . ').'];
        }
        $maxChange = (float)config('max_change', 1000);
        if ($method === 'Cash' && $tendered - $total >= $maxChange) {
            $pdo->rollBack();
            return [null, 'Amount received is too high (change would be ' . peso($tendered - $total) . '). Check the amount.'];
        }
        if ($method !== 'Cash' && abs($tendered - $total) > 0.009) {
            $pdo->rollBack();
            return [null, $method . ' payments must be the exact total (' . peso($total) . ').'];
        }

        db_query(
            'INSERT INTO payments (assessment_id, amount_paid, amount_tendered, change_due, method, reference_no, cashier_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$assessmentId, $total, $tendered, round($tendered - $total, 2), $method, trim($referenceNo) ?: null, $cashier['id']]
        );
        $paymentId = (int)$pdo->lastInsertId();
        db_query('UPDATE payments SET or_number = ? WHERE id = ?', [sprintf('OR-%s-%06d', date('Y'), $paymentId), $paymentId]);
        db_query("UPDATE assessments SET status = 'paid', portal_notified = 0, portal_error = NULL WHERE id = ?", [$assessmentId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $payment = assessment_payment($assessmentId);
    audit('Payment recorded', $a['assessment_no'] . ' · ' . $payment['or_number'] . ' · ' . peso($total) . ' ' . $method, $cashier);
    notify_portal($assessmentId);
    return [$payment, null];
}

/**
 * Tell the Registration Portal that an assessment was paid (callback in API.md).
 * The portal also polls us, so a failure here is not fatal; the cashier can resend.
 */
function notify_portal(int $assessmentId): bool
{
    $a = find_assessment($assessmentId);
    $p = assessment_payment($assessmentId);
    if (!$a || !$p) {
        return false;
    }
    $body = json_encode([
        'enrollment_ref' => $a['enrollment_ref'],
        'assessment_no'  => $a['assessment_no'],
        'status'         => 'paid',
        'or_number'      => $p['or_number'],
        'amount_paid'    => (float)$p['amount_paid'],
        'paid_at'        => $p['paid_at'],
    ]);

    $error = null;
    [$status, $raw, $netError] = http_post_json(config('portal_callback_url'), $body, (int)config('portal_timeout', 5));
    if ($raw === null) {
        $error = 'Portal unreachable: ' . $netError;
    } else {
        $json = json_decode($raw, true);
        if (empty($json['ok'])) {
            $error = 'Portal answered HTTP ' . $status . ': ' . ($json['error']['message'] ?? 'unknown error');
        }
    }

    db_query(
        'UPDATE assessments SET portal_notified = ?, portal_error = ? WHERE id = ?',
        [$error === null ? 1 : 0, $error === null ? null : mb_substr($error, 0, 255), $assessmentId]
    );
    return $error === null;
}

/**
 * POST JSON with the shared API key. Uses cURL when the extension is on,
 * otherwise PHP streams (XAMPP sometimes ships with cURL turned off).
 * Returns [HTTP status, body or null, error message].
 */
function http_post_json(string $url, string $body, int $timeout): array
{
    $headers = ['Content-Type: application/json', 'Accept: application/json', 'X-API-Key: ' . config('api_key')];

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => $body,
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$status, $raw === false ? null : $raw, $err ?: 'no response'];
    }

    $ctx = stream_context_create(['http' => [
        'method'        => 'POST',
        'header'        => implode("\r\n", $headers),
        'content'       => $body,
        'timeout'       => $timeout,
        'ignore_errors' => true,   // still read the body on 4xx/5xx
    ]]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        $last = error_get_last();
        return [0, null, $last['message'] ?? 'no response'];
    }
    preg_match('#HTTP/\S+\s+(\d{3})#', $http_response_header[0] ?? '', $m);
    return [(int)($m[1] ?? 0), $raw, ''];
}

/** Cashier list: filter = all | unpaid | paid, q = name / student no. / reference. */
function list_assessments(string $filter, string $q): array
{
    $where = '1 = 1';
    $params = [];
    if ($filter === 'unpaid' || $filter === 'paid') {
        $where .= ' AND a.status = ?';
        $params[] = $filter;
    }
    if ($q !== '') {
        $where .= ' AND (a.student_no LIKE ? OR a.student_name LIKE ? OR a.enrollment_ref LIKE ? OR a.assessment_no LIKE ? OR p.or_number LIKE ?)';
        array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
    }
    return db_all(
        "SELECT a.*, p.or_number, p.paid_at, p.method
           FROM assessments a LEFT JOIN payments p ON p.assessment_id = a.id
          WHERE $where
          ORDER BY a.status = 'paid', a.created_at DESC",
        $params
    );
}
