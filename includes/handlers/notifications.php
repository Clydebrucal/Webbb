<?php

/* Processes requests to read one or all active notifications. */
if ($action === 'mark_notification_read') {
    $notificationId = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$notificationId || $notificationId <= 0) {
        throw new RuntimeException('Choose a valid notification.');
    }

    $userId = (int)$_SESSION['user_id'];
    $notificationStmt = $pdo->prepare(
        'SELECT target_page,target_id,category FROM notifications
         WHERE id=? AND recipient_user_id=? AND is_active=1 LIMIT 1'
    );
    $notificationStmt->execute([$notificationId,$userId]);
    $notification = $notificationStmt->fetch(PDO::FETCH_ASSOC);
    if (!$notification) {
        throw new RuntimeException('This notification is no longer available.');
    }

    $markRead = $pdo->prepare(
        'UPDATE notifications SET is_read=1
         WHERE id=? AND recipient_user_id=? AND is_active=1'
    );
    $markRead->execute([$notificationId,$userId]);

    $validPages = ['dashboard','ingredients','alerts','reports','recipes','orders','sales','users','settings','audit_logs'];
    $categoryPages = [
        'inventory' => 'ingredients',
        'stock' => 'reports',
        'orders' => 'orders',
        'sales' => 'sales',
        'account' => 'settings',
    ];
    $targetPage = (string)($notification['target_page'] ?? '');
    if (!in_array($targetPage, $validPages, true)) {
        $category = (string)($notification['category'] ?? '');
        $targetPage = $categoryPages[$category] ?? 'dashboard';
    }

    $target = ['page' => $targetPage];
    $targetId = (int)($notification['target_id'] ?? 0);
    if ($targetPage === 'orders' && $targetId > 0) {
        $target['order_id'] = $targetId;
    }
    redirect('index.php?' . http_build_query($target));
}

if ($action === 'mark_all_notifications_read') {
    $pdo->prepare(
        'UPDATE notifications SET is_read=1
         WHERE recipient_user_id=? AND is_active=1 AND is_read=0'
    )->execute([(int)$_SESSION['user_id']]);
    $returnPage = in_array($page, ['dashboard','ingredients','alerts','reports','recipes','orders','sales','users','settings','audit_logs'], true)
        ? $page
        : 'dashboard';
    redirect('index.php?' . http_build_query(['page' => $returnPage]));
}
