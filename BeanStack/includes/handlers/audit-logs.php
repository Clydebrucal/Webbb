<?php

if ($action === 'delete_audit_logs') {
    require_admin();

    $auditActionTypes = $pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')
        ->fetchAll(PDO::FETCH_COLUMN);
    $auditFilters = beanstack_audit_log_filter_state($_POST, $auditActionTypes);
    if ($auditFilters['error'] !== '') {
        throw new RuntimeException('Correct the audit filters before deleting records. ' . $auditFilters['error']);
    }

    $deleteAllValue = $_POST['delete_all_filtered'] ?? '';
    if (!is_string($deleteAllValue)) {
        throw new RuntimeException('Choose valid audit records to delete.');
    }
    if (!in_array($deleteAllValue, ['', '1'], true)) {
        throw new RuntimeException('Choose valid audit records to delete.');
    }
    $deleteAllFiltered = $deleteAllValue === '1';
    $rawIds = $_POST['audit_ids'] ?? [];
    if (!is_array($rawIds) || count($rawIds) > 30) {
        throw new RuntimeException('Select up to 30 audit records at a time.');
    }
    if ($deleteAllFiltered && $rawIds) {
        throw new RuntimeException('Choose either selected records or all matching records.');
    }

    $auditIds = [];
    if (!$deleteAllFiltered) {
        foreach ($rawIds as $rawId) {
            $auditId = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
            if ($auditId === false || $auditId <= 0) {
                throw new RuntimeException('Choose valid audit records to delete.');
            }
            $auditIds[] = $auditId;
        }
        $auditIds = array_values(array_unique($auditIds));
        if (!$auditIds) {
            throw new RuntimeException('Select at least one audit record to delete.');
        }
    }

    $pdo->beginTransaction();
    if ($deleteAllFiltered) {
        $filterSql = $auditFilters['where']
            ? ' WHERE ' . implode(' AND ', $auditFilters['where'])
            : '';
        $deleteStmt = $pdo->prepare(
            'DELETE a FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id' . $filterSql
        );
        $deleteStmt->execute($auditFilters['params']);
    } else {
        $placeholders = implode(',', array_fill(0, count($auditIds), '?'));
        $deleteStmt = $pdo->prepare('DELETE FROM audit_logs WHERE id IN (' . $placeholders . ')');
        $deleteStmt->execute($auditIds);
    }

    $deletedCount = $deleteStmt->rowCount();
    if ($deletedCount < 1) {
        throw new RuntimeException('No audit records were deleted. They may already have been removed.');
    }

    $scope = $deleteAllFiltered
        ? 'all records matching the active filters'
        : 'individually selected records';
    $auditRecordStmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id,action,details,created_at) VALUES (?, ?, ?, NOW())'
    );
    $auditRecordStmt->execute([
        (int)($_SESSION['user_id'] ?? 0),
        'Audit Logs Deleted',
        'Deleted ' . $deletedCount . ' audit log record' . ($deletedCount === 1 ? '' : 's')
            . '; scope: ' . $scope . '.',
    ]);
    $pdo->commit();

    $redirectQuery = ['page' => 'audit_logs'];
    $remainingActionTypes = $auditFilters['action'] !== ''
        ? $pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN)
        : [];
    foreach ([
        'start_date' => 'audit_start_date',
        'end_date' => 'audit_end_date',
        'action' => 'audit_action',
        'search' => 'audit_search',
    ] as $stateKey => $queryKey) {
        if ($auditFilters[$stateKey] !== ''
            && !($stateKey === 'action' && !in_array($auditFilters[$stateKey], $remainingActionTypes, true))) {
            $redirectQuery[$queryKey] = $auditFilters[$stateKey];
        }
    }
    flash(
        'Deleted ' . $deletedCount . ' audit log record' . ($deletedCount === 1 ? '' : 's')
            . '. The deletion was recorded in the audit history.'
    );
    redirect('index.php?' . http_build_query($redirectQuery));
}
