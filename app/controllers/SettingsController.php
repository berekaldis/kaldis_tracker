<?php
namespace App\Controllers;

use App\Services\AuthService;
use App\Services\AuditService;
use App\Services\Database;
use App\Services\SettingService;
use App\Services\TelegramService;

class SettingsController
{
    /**
     * Display Bot Configuration Page (Super Admin only).
     */
    public function botConfig(): void
    {
        AuthService::requireSuperAdmin();

        $botToken = config('telegram.bot_token', '');
        $botUsername = config('telegram.bot_username', '');
        $webhookSecret = config('telegram.webhook_secret', '');
        $webhookUrl = config('telegram.webhook_url', '');
        if (empty($webhookUrl)) {
            $webhookUrl = url('webhook.php');
        }

        $trackingMode = (string)config('telegram.tracking_mode', 'all_authorized');
        $trackAllMessages = (bool)config('telegram.track_all_messages', true);
        $trackHashtag = config('telegram.track_hashtag', '#track');
        $trackCommand = config('telegram.track_command', '/track');
        $defaultDeadlineHours = (int)config('telegram.default_deadline_hours', 24);
        $notifySenderOnDeadline = (bool)(int)config('telegram.notify_sender_on_deadline', 1);
        $reportBotToken = (string)config('telegram.report_bot_token', '');
        $reportAdminChatIdsRaw = config('telegram.report_admin_chat_ids', []);
        $reportAdminChatIds = is_array($reportAdminChatIdsRaw) ? implode(', ', $reportAdminChatIdsRaw) : (string)$reportAdminChatIdsRaw;
        $postSummaryToGroup = (bool)(int)config('telegram.post_summary_to_group', 0);
        $autoSummaryOnComplete = (bool)(int)config('telegram.auto_summary_on_complete', 1);
        $autoRemindPending = (bool)(int)config('telegram.auto_remind_pending', 0);
        $retentionDays = (int)config('telegram.tracked_message_retention_days', 30);

        // Test Live Bot & Webhook Status if token is present
        $botInfo = null;
        $webhookInfo = null;
        if (!empty($botToken)) {
            $tg = new TelegramService($botToken);
            $botInfo = $tg->getMe();
            $webhookInfo = $tg->getWebhookInfo();
        }

        view('settings.bot', [
            'botToken' => $botToken,
            'botUsername' => $botUsername,
            'webhookSecret' => $webhookSecret,
            'webhookUrl' => $webhookUrl,
            'trackingMode' => $trackingMode,
            'trackAllMessages' => $trackAllMessages,
            'trackHashtag' => $trackHashtag,
            'trackCommand' => $trackCommand,
            'defaultDeadlineHours' => $defaultDeadlineHours,
            'notifySenderOnDeadline' => $notifySenderOnDeadline,
            'reportBotToken' => $reportBotToken,
            'reportAdminChatIds' => $reportAdminChatIds,
            'postSummaryToGroup' => $postSummaryToGroup,
            'autoSummaryOnComplete' => $autoSummaryOnComplete,
            'autoRemindPending' => $autoRemindPending,
            'retentionDays' => $retentionDays,
            'botInfo' => $botInfo,
            'webhookInfo' => $webhookInfo,
            'pageTitle' => 'Bot Configuration',
        ]);
    }

    /**
     * Save Bot Configuration Settings.
     */
    public function saveBotConfig(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $botToken = trim($_POST['bot_token'] ?? '');
        $botUsername = trim(ltrim($_POST['bot_username'] ?? '', '@'));
        $webhookSecret = trim($_POST['webhook_secret'] ?? '');
        $webhookUrl = trim($_POST['webhook_url'] ?? '');
        $trackingMode = trim($_POST['tracking_mode'] ?? 'all_authorized');
        if (!in_array($trackingMode, ['all_authorized', 'all_messages', 'trigger_only'])) {
            $trackingMode = 'all_authorized';
        }
        $trackAllMessages = ($trackingMode !== 'trigger_only') ? '1' : '0';
        $trackHashtag = trim($_POST['track_hashtag'] ?? '#track');
        $trackCommand = trim($_POST['track_command'] ?? '/track');
        $defaultDeadlineHours = max(0, (int)($_POST['default_deadline_hours'] ?? 24));
        $notifySenderOnDeadline = !empty($_POST['notify_sender_on_deadline']) ? '1' : '0';
        $reportBotToken = trim($_POST['report_bot_token'] ?? '');
        $rawAdminChatIds = preg_split('/[\s,]+/', trim($_POST['report_admin_chat_ids'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        $cleanAdminChatIds = [];
        foreach ($rawAdminChatIds as $cid) {
            $cid = trim($cid);
            if (preg_match('/^-?\d+$/', $cid)) {
                $cleanAdminChatIds[] = $cid;
            }
        }
        $reportAdminChatIds = implode(', ', array_values(array_unique($cleanAdminChatIds)));
        $postSummaryToGroup = !empty($_POST['post_summary_to_group']) ? '1' : '0';
        $autoSummaryOnComplete = !empty($_POST['auto_summary_on_complete']) ? '1' : '0';
        $autoRemindPending = !empty($_POST['auto_remind_pending']) ? '1' : '0';
        $retentionDays = max(0, (int)($_POST['tracked_message_retention_days'] ?? 30));

        $settingsToSave = [
            'telegram_bot_token' => $botToken,
            'telegram_bot_username' => $botUsername,
            'telegram_webhook_secret' => $webhookSecret,
            'telegram_webhook_url' => $webhookUrl,
            'telegram_tracking_mode' => $trackingMode,
            'telegram_track_all_messages' => $trackAllMessages,
            'telegram_track_hashtag' => $trackHashtag,
            'telegram_track_command' => $trackCommand,
            'telegram_default_deadline_hours' => (string)$defaultDeadlineHours,
            'telegram_notify_sender_on_deadline' => $notifySenderOnDeadline,
            'telegram_report_bot_token' => $reportBotToken,
            'telegram_report_admin_chat_ids' => $reportAdminChatIds,
            'telegram_post_summary_to_group' => $postSummaryToGroup,
            'telegram_auto_summary_on_complete' => $autoSummaryOnComplete,
            'telegram_auto_remind_pending' => $autoRemindPending,
            'telegram_tracked_message_retention_days' => (string)$retentionDays,
            'app_retention_days' => (string)$retentionDays,
        ];

        // Only update global authorized user IDs if explicitly provided
        if (isset($_POST['authorized_user_ids'])) {
            $authorizedUserIdsInput = trim($_POST['authorized_user_ids']);
            $rawIds = preg_split('/[\s,]+/', $authorizedUserIdsInput, -1, PREG_SPLIT_NO_EMPTY);
            $cleanIds = [];
            foreach ($rawIds as $id) {
                $cleanId = trim($id);
                if (preg_match('/^-?\d+$/', $cleanId)) {
                    $cleanIds[] = $cleanId;
                }
            }
            $settingsToSave['telegram_authorized_user_ids'] = implode(', ', array_values(array_unique($cleanIds)));
        }

        SettingService::setMany($settingsToSave);

        AuditService::log('bot_configuration_updated', 'settings', 'telegram', [
            'bot_username' => $botUsername,
            'webhook_url' => $webhookUrl,
            'tracking_mode' => $trackingMode,
            'track_hashtag' => $trackHashtag,
            'default_deadline_hours' => $defaultDeadlineHours,
            'notify_sender_on_deadline' => $notifySenderOnDeadline,
            'retention_days' => $retentionDays,
        ]);

        flash('success', 'Telegram Bot configuration & tracking policy have been successfully saved!');
        redirect(url('settings/bot'));
    }

    /**
     * Run manual data retention purge of expired tracked messages.
     */
    public function runCleanup(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $res = MessageTrackingService::autoDeleteOldTrackedMessages();

        if ($res['status'] === 'purged') {
            flash('success', "Auto-delete cleanup complete: {$res['deleted_count']} expired tracked message(s) older than {$res['retention_days']} days removed.");
        } elseif ($res['status'] === 'no_expired_messages') {
            flash('info', "No tracked messages older than {$res['retention_days']} days were found.");
        } else {
            flash('warning', "Retention auto-cleanup is currently disabled (set to 'Never').");
        }

        redirect(url('settings/bot'));
    }

    /**
     * Check and dispatch any due deadline summary notifications to authorized senders.
     */
    public function sendDueSummaries(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $service = new MessageTrackingService();
        $res = $service->processExpiredDeadlinesAndSendSummaries();

        if (!empty($res['summaries_sent'])) {
            flash('success', "Deadline check complete: {$res['summaries_sent']} summary report(s) delivered to authorized senders!");
        } else {
            flash('info', "No expired tracked message deadlines currently require summary report dispatch.");
        }

        redirect(url('settings/bot'));
    }

    /**
     * One-Click Set Webhook with Telegram Bot API.
     */
    public function setWebhook(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $botToken = config('telegram.bot_token', '');
        $webhookUrl = config('telegram.webhook_url', '');
        if (empty($webhookUrl)) {
            $webhookUrl = url('webhook.php');
        }
        $secretToken = config('telegram.webhook_secret', '');

        if (empty($botToken)) {
            flash('danger', 'Cannot register webhook: Bot Token is missing.');
            redirect(url('settings/bot'));
        }

        if (empty($webhookUrl) || !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            flash('danger', 'Cannot register webhook: Please provide a valid public HTTPS Webhook URL.');
            redirect(url('settings/bot'));
        }

        $tg = new TelegramService($botToken);
        $res = $tg->setWebhook($webhookUrl, $secretToken);

        if (!empty($res['ok'])) {
            AuditService::log('telegram_webhook_registered', 'settings', 'webhook', [
                'webhook_url' => $webhookUrl,
                'response' => $res['description'] ?? 'Webhook was set'
            ]);
            flash('success', 'Telegram Webhook registered successfully! ' . ($res['description'] ?? ''));
        } else {
            $err = $res['description'] ?? 'Unknown Telegram API error';
            flash('danger', 'Failed to set webhook: ' . $err);
        }

        redirect(url('settings/bot'));
    }

    /**
     * Delete Webhook from Telegram.
     */
    public function deleteWebhook(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $botToken = config('telegram.bot_token', '');
        if (empty($botToken)) {
            flash('danger', 'Bot Token is not configured.');
            redirect(url('settings/bot'));
        }

        $tg = new TelegramService($botToken);
        $res = $tg->deleteWebhook();

        if (!empty($res['ok'])) {
            AuditService::log('telegram_webhook_deleted', 'settings', 'webhook');
            flash('info', 'Telegram webhook has been removed.');
        } else {
            flash('danger', 'Failed to delete webhook: ' . ($res['description'] ?? 'Error'));
        }

        redirect(url('settings/bot'));
    }

    /**
     * Manage Admin Accounts (Super Admin only).
     */
    public function admins(): void
    {
        AuthService::requireSuperAdmin();

        $admins = Database::fetchAll(
            "SELECT a.*, tg.title AS assigned_group_title, tg.telegram_chat_id AS assigned_group_chat_id 
             FROM admins a 
             LEFT JOIN telegram_groups tg ON a.assigned_group_id = tg.id 
             ORDER BY a.created_at ASC"
        );
        $standardDepartments = ['IT', 'Operations', 'Supply Chain', 'Finance', 'Quality & Barista', 'HR & Admin', 'Marketing'];
        $dbDepts = Database::fetchAll("SELECT DISTINCT department FROM telegram_groups WHERE department IS NOT NULL AND department != ''");
        foreach ($dbDepts as $d) {
            if (!in_array($d['department'], $standardDepartments)) {
                $standardDepartments[] = $d['department'];
            }
        }

        $allGroups = Database::fetchAll("SELECT id, title, telegram_chat_id, department FROM telegram_groups ORDER BY title ASC");

        view('settings.admins', [
            'admins' => $admins,
            'departments' => $standardDepartments,
            'allGroups' => $allGroups,
            'pageTitle' => 'Admin Users Management',
        ]);
    }

    /**
     * Create New Admin Account.
     */
    public function createAdmin(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $role = trim($_POST['role'] ?? 'group_authorizer');
        $department = trim($_POST['department'] ?? '');
        $assignedGroupId = !empty($_POST['assigned_group_id']) ? (int)$_POST['assigned_group_id'] : null;
        $deptVal = (empty($department) || strcasecmp($department, 'all') === 0) ? null : $department;

        // Auto-complete domain if omitted
        if (!empty($email) && !str_contains($email, '@')) {
            $email .= '@kaldisbunna.et';
        }

        // Default password if blank
        if (empty($password)) {
            $password = 'kaldis123';
        }

        // Auto-assign department if a specific group is chosen without explicit department
        if ($assignedGroupId !== null && empty($deptVal)) {
            $g = Database::fetch("SELECT department FROM telegram_groups WHERE id = :gid", [':gid' => $assignedGroupId]);
            if ($g && !empty($g['department'])) {
                $deptVal = $g['department'];
            }
        }

        if (empty($username) || empty($email)) {
            flash('danger', 'Please provide Username and Email.');
            redirect(url('settings/admins'));
        }

        if (!in_array($role, ['super_admin', 'owner', 'group_authorizer', 'user', 'viewer'])) {
            $role = 'group_authorizer';
        }

        // Check duplicate
        $existing = Database::fetch("SELECT id FROM admins WHERE username = :u OR email = :e", [':u' => $username, ':e' => $email]);
        if ($existing) {
            flash('danger', 'An administrator with this username or email already exists.');
            redirect(url('settings/admins'));
        }

        $now = utc_now();
        Database::execute(
            "INSERT INTO admins (username, email, password_hash, role, department, assigned_group_id, is_active, created_at, updated_at)
             VALUES (:u, :e, :p, :role, :dept, :agid, 1, :now1, :now2)",
            [
                ':u' => $username,
                ':e' => $email,
                ':p' => password_hash($password, PASSWORD_DEFAULT),
                ':role' => $role,
                ':dept' => $deptVal,
                ':agid' => $assignedGroupId,
                ':now1' => $now,
                ':now2' => $now,
            ]
        );

        $newId = Database::lastInsertId();
        AuditService::log('admin_user_created', 'admin', (string)$newId, [
            'username' => $username,
            'role' => $role,
            'department' => $deptVal ?? 'All Departments',
            'assigned_group_id' => $assignedGroupId,
            'email' => $email
        ]);

        $groupLabel = '';
        if ($assignedGroupId !== null) {
            $gInfo = Database::fetch("SELECT title FROM telegram_groups WHERE id = :gid", [':gid' => $assignedGroupId]);
            $groupLabel = " restricted to group '" . ($gInfo['title'] ?? "#$assignedGroupId") . "'";
        }
        $deptLabel = $deptVal ? " ({$deptVal} Dept)" : " (Company-wide)";
        flash('success', "New user '{$username}' ({$role}){$deptLabel}{$groupLabel} created successfully!");
        redirect(url('settings/admins'));
    }

    /**
     * Update an Admin User's Department & Group assignment & Role.
     */
    public function updateAdminDepartment(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $adminId = (int)($_POST['admin_id'] ?? 0);
        $department = trim($_POST['department'] ?? '');
        $assignedGroupId = !empty($_POST['assigned_group_id']) ? (int)$_POST['assigned_group_id'] : null;
        $deptVal = (empty($department) || strcasecmp($department, 'all') === 0) ? null : $department;
        $role = trim($_POST['role'] ?? '');

        $admin = Database::fetch("SELECT * FROM admins WHERE id = :id", [':id' => $adminId]);
        if (!$admin) {
            flash('danger', 'Admin user not found.');
            redirect(url('settings/admins'));
        }

        // Auto-assign department if a specific group is chosen without explicit department
        if ($assignedGroupId !== null && empty($deptVal)) {
            $g = Database::fetch("SELECT department FROM telegram_groups WHERE id = :gid", [':gid' => $assignedGroupId]);
            if ($g && !empty($g['department'])) {
                $deptVal = $g['department'];
            }
        }

        $updateRole = $admin['role'];
        if (!empty($role) && in_array($role, ['super_admin', 'owner', 'group_authorizer', 'user', 'viewer'])) {
            $updateRole = $role;
        }

        Database::execute(
            "UPDATE admins 
             SET department = :dept, assigned_group_id = :agid, role = :role, updated_at = :now 
             WHERE id = :id",
            [
                ':dept' => $deptVal,
                ':agid' => $assignedGroupId,
                ':role' => $updateRole,
                ':now' => utc_now(),
                ':id' => $adminId,
            ]
        );

        AuditService::log('admin_department_updated', 'admin', (string)$adminId, [
            'username' => $admin['username'],
            'old_department' => $admin['department'] ?? 'All Departments',
            'new_department' => $deptVal ?? 'All Departments',
            'old_assigned_group' => $admin['assigned_group_id'],
            'new_assigned_group' => $assignedGroupId,
            'role' => $updateRole,
        ]);

        $deptLabel = $deptVal ?? 'All Departments';
        flash('success', "Access scope for '{$admin['username']}' updated successfully ({$updateRole}, {$deptLabel}).");
        redirect(url('settings/admins'));
    }

    /**
     * Toggle Admin Active Status.
     */
    public function toggleAdminStatus(): void
    {
        AuthService::requireSuperAdmin();
        AuthService::verifyCsrf();

        $adminId = (int)($_POST['admin_id'] ?? 0);
        $currentUser = AuthService::user();

        if ($adminId === (int)$currentUser['id']) {
            flash('danger', 'You cannot deactivate your own account.');
            redirect(url('settings/admins'));
        }

        $admin = Database::fetch("SELECT * FROM admins WHERE id = :id", [':id' => $adminId]);
        if (!$admin) {
            flash('danger', 'Admin user not found.');
            redirect(url('settings/admins'));
        }

        $newActive = $admin['is_active'] ? 0 : 1;
        Database::execute("UPDATE admins SET is_active = :act, updated_at = :now WHERE id = :id", [
            ':act' => $newActive,
            ':now' => utc_now(),
            ':id' => $adminId,
        ]);

        AuditService::log('admin_status_toggled', 'admin', (string)$adminId, [
            'username' => $admin['username'],
            'new_status' => $newActive ? 'active' : 'inactive'
        ]);

        flash('success', "Administrator '{$admin['username']}' is now " . ($newActive ? 'Active' : 'Deactivated') . ".");
        redirect(url('settings/admins'));
    }
}
