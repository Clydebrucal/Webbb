<?php

/* Shares audit-log filter parsing between the page and record-management actions. */

/**
 * Normalizes audit filter input and builds validated SQL conditions with bound parameters.
 */
function beanstack_audit_log_filter_state(array $input, array $actionTypes): array
{
    $values = [];
    $error = '';
    foreach ([
        'audit_start_date' => 'start_date',
        'audit_end_date' => 'end_date',
        'audit_action' => 'action',
        'audit_search' => 'search',
    ] as $inputKey => $stateKey) {
        $rawValue = $input[$inputKey] ?? '';
        if (array_key_exists($inputKey, $input) && !is_string($rawValue)) {
            $error = $error === ''
                ? 'Use single values for filters.'
                : $error . ' Use single values for filters.';
        }
        $values[$stateKey] = is_string($rawValue) ? trim($rawValue) : '';
    }

    $where = [];
    $params = [];
    if ($values['start_date'] !== '' && !beanstack_is_valid_date($values['start_date'])) {
        $error = $error === '' ? 'Enter a valid start date.' : $error . ' Enter a valid start date.';
    } elseif ($values['start_date'] !== '') {
        $where[] = 'a.created_at >= ?';
        $params[] = $values['start_date'] . ' 00:00:00';
    }
    if ($values['end_date'] !== '' && !beanstack_is_valid_date($values['end_date'])) {
        $error = $error === '' ? 'Enter a valid end date.' : $error . ' Enter a valid end date.';
    } elseif ($values['end_date'] !== '') {
        $where[] = 'a.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
        $params[] = $values['end_date'];
    }
    if ($values['start_date'] !== '' && $values['end_date'] !== ''
        && beanstack_is_valid_date($values['start_date'])
        && beanstack_is_valid_date($values['end_date'])
        && $values['start_date'] > $values['end_date']) {
        $error = 'The end date must be on or after the start date.';
    }
    if ($values['action'] !== '') {
        if (in_array($values['action'], $actionTypes, true)) {
            $where[] = 'a.action = ?';
            $params[] = $values['action'];
        } else {
            $error = $error === '' ? 'Choose a valid action.' : $error . ' Choose a valid action.';
        }
    }
    if (strlen($values['search']) > 160) {
        $values['search'] = substr($values['search'], 0, 160);
    }
    if ($values['search'] !== '') {
        $where[] = '(a.action LIKE ? OR a.details LIKE ? OR u.full_name LIKE ? OR u.username LIKE ?)';
        $searchTerm = '%' . $values['search'] . '%';
        array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
    }

    return $values + [
        'where' => $where,
        'params' => $params,
        'error' => $error,
    ];
}
