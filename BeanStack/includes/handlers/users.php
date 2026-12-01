<?php
        if ($action === 'delete_user') {
            require_admin();
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) throw new RuntimeException('Invalid user selected.');
            if ($id === (int)($_SESSION['user_id'] ?? 0)) throw new RuntimeException('You cannot delete the account you are currently using.');
            $stmt = $pdo->prepare('SELECT full_name, username, role FROM users WHERE id=?');
            $stmt->execute([$id]);
            $deletedUser = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$deletedUser) throw new RuntimeException('User account not found.');
            $delete = $pdo->prepare('DELETE FROM users WHERE id=?');
            $delete->execute([$id]);
            write_audit_log($pdo, 'User Deleted', 'Deleted account for ' . $deletedUser['full_name'] . ' (username: ' . $deletedUser['username'] . ', role: ' . $deletedUser['role'] . ', ID: ' . $id . ').');
            beanstack_notify_roles(
                $pdo,
                ['admin'],
                'account-deleted:' . $id,
                'account',
                'warning',
                'User account deleted',
                $deletedUser['full_name'] . '’s account was deleted.',
                'users'
            );
            flash('User account deleted.');
            redirect('index.php?page=users' . (!empty($_POST['popup_mode']) ? '&popup=1' : ''));
        }
        if ($action === 'change_password') {
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
            $stmt->execute([$_SESSION['user_id']]);
            $hash = $stmt->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) throw new RuntimeException('Current password is incorrect.');
            if (strlen($new) < 8) throw new RuntimeException('New password must be at least 8 characters.');
            $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['user_id']]);
            write_audit_log($pdo, 'Password Changed', 'User changed their own password.');
            beanstack_add_notification(
                $pdo,
                (int)$_SESSION['user_id'],
                'password-changed:' . bin2hex(random_bytes(12)),
                'account',
                'info',
                'Password changed',
                'Your password was changed. If this was not you, contact an administrator.',
                'settings'
            );
            flash('Password updated successfully.');
            redirect('index.php?page=settings' . (!empty($_POST['popup_mode']) ? '&popup=1' : ''));
        }
