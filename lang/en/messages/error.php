<?php

declare(strict_types=1);

return [
    'auth.header_missing' => 'Authorization header is missing',
    'auth.invalid_audience' => 'The token audience is invalid',
    'auth.invalid_issuer' => 'The token issuer is invalid',
    'auth.invalid_token' => 'Access token is invalid or has expired',
    'auth.missing_claim' => 'The token is missing a required claim: {claim}',
    'factory.detail_info.uninitialized_state' => 'Internal error: The factory state is uninitialized. You must call {methods} before performing this operation.',
    'http.forbidden' => 'You do not have permission to access this resource',
    'http.missing_request_params' => 'Missing request parameters.',
    'lock_version.invalid_negative' => 'Lock version cannot be negative: {value}',
    'optimistic.lock.failed' => '{resource} data has been modified by another user. Please refresh and try again.',
    'pagination.invalid_parameter' => 'Invalid "{parameter}" parameter',
    'rate_limit.exceeded' => 'Too many requests. Please try again after {seconds} seconds',
    'resource.modification_denied_on_deleted' => 'Action prohibited: The requested operation cannot be performed because the {resource} is marked as "{status}".',
    'resource.not_found' => '{resource} data with {field}: {value} was not found',
    'resource.status_already_set' => 'Cannot update {resource}. The status is already "{current_status}"',
    'resource.update_not_allowed_by_status' => 'Data changes are not allowed for {resource} when its status is "{current_status}"',
];
