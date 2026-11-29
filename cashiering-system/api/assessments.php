<?php
/**
 * Cashiering System API (contract in API.md). Called by the Registration Portal.
 *
 *   POST /api/assessments.php                      enrollment in → itemized fee assessment out
 *   GET  /api/assessments.php?enrollment_ref=REF   latest assessment and payment status
 *
 * Header required: X-API-Key: <shared key>
 */
require __DIR__ . '/../lib/bootstrap.php';

api(function () {
    $method = require_method('GET', 'POST');

    if (!hash_equals((string)config('api_key'), (string)($_SERVER['HTTP_X_API_KEY'] ?? ''))) {
        throw new ApiError('UNAUTHENTICATED', 'Invalid API key.', 401);
    }
    // Outage switch on the Settings screen (used to test Requirement 4)
    if (!api_online()) {
        throw new ApiError('UNAVAILABLE', 'The Cashiering System is temporarily unavailable.', 503);
    }

    if ($method === 'GET') {
        $ref = trim((string)($_GET['enrollment_ref'] ?? ''));
        $a = $ref !== '' ? find_assessment_by_ref($ref) : null;
        if (!$a) {
            throw new ApiError('NOT_FOUND', 'No assessment for that enrollment_ref.', 404);
        }
        ok(['assessment' => assessment_public($a)]);
    }

    [$a, $created] = create_assessment(input());
    ok(['assessment' => assessment_public($a)], $created ? 201 : 200);
});
