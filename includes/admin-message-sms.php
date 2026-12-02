<?php
declare(strict_types=1);

/** Send an alert after a new portal message or submission has been saved. */
function casting_admin_message_notify_sms(int $sender_id, int $recipient_id, string $channel = 'chat'): void
{
    if (defined('CASTING_ADMIN_MESSAGE_SMS_ENABLED') && !CASTING_ADMIN_MESSAGE_SMS_ENABLED) {
        error_log('[casting-admin-message-sms] Notifications disabled (' . $channel . ')');
        return;
    }

    // Send directly in the calling request, outside shutdown handlers.
    ignore_user_abort(true);
    if (function_exists('set_time_limit')) {
        @set_time_limit(60);
    }
    casting_admin_message_deliver_sms($sender_id, $recipient_id, $channel);
}

function casting_admin_message_sender_is_premium(int $sender_id): bool
{
    if (!function_exists('casting_user_is_premium')) {
        require_once __DIR__ . '/premium.php';
    }

    return function_exists('casting_user_is_premium') && casting_user_is_premium($sender_id);
}

function casting_admin_message_deliver_sms(int $sender_id, int $recipient_id, string $channel): void
{
    try {
        $manager_logins = function_exists('casting_sms_admin_logins')
            ? casting_sms_admin_logins()
            : ['eshahabian', 'ardavan'];
        if ($channel === 'chat') {
            if ($sender_id <= 0 || $recipient_id <= 0 || $sender_id === $recipient_id) {
                return;
            }
            $sender = get_user_by('id', $sender_id);
            if (!$sender || !get_user_by('id', $recipient_id)) {
                return;
            }
            $sender_is_manager = in_array(strtolower((string) $sender->user_login), $manager_logins, true);
            if (!$sender_is_manager && !casting_admin_message_sender_is_premium($sender_id)) {
                return;
            }
            $targets = [$recipient_id => true];
        } else {
            $manager_ids = [];
            foreach ($manager_logins as $login) {
                $manager = get_user_by('login', $login);
                if ($manager && (int) $manager->ID > 0) {
                    $manager_ids[(int) $manager->ID] = true;
                }
            }
            $targets = $manager_ids;
            unset($targets[$sender_id]);
            if (isset($manager_ids[$sender_id]) && $recipient_id > 0 && $recipient_id !== $sender_id
                && get_user_by('id', $recipient_id)) {
                $targets[$recipient_id] = true;
            }
        }
        if (!$targets) {
            return;
        }
        if (!function_exists('casting_sms_send_text')) {
            require_once __DIR__ . '/sms.php';
        }
        if (!casting_sms_is_configured()) {
            error_log('[casting-admin-message-sms] Gateway not configured (' . $channel . ')');
            return;
        }
        if (!function_exists('casting_normalize_mobile')) {
            require_once __DIR__ . '/profile.php';
        }

        $notices = [
            'contact' => 'پاسخ جدیدی در بخش تماس با ما ثبت شد.',
            'contact_inbox' => 'پیام جدیدی در بخش تماس با ما ثبت شد.',
            'contest' => 'ویدیوی جدیدی برای مسابقه ثبت شد.',
            'news' => 'خبر جدیدی برای بررسی و انتشار ارسال شد.',
            'chat' => 'پیام جدیدی در پیام‌رسان پورتال ثبت شد.',
        ];
        $notice = $notices[$channel] ?? $notices['chat'];
        $body = $channel === 'chat'
            ? "۷ رخ\nپیام جدید دارید. به پنل کاربری مراجعه کنید."
            : "۷ رخ\n" . $notice . "\nبرای بررسی وارد حساب خود شوید.";
        $sent_mobiles = [];
        $chat_pattern = $channel === 'chat' && defined('CASTING_CHAT_SMS_PATTERN_ID')
            ? trim((string) CASTING_CHAT_SMS_PATTERN_ID)
            : '';
        $mobile_keys = ['casting_mobile', 'casting_mobile2'];
        foreach (array_keys($targets) as $user_id) {
            foreach ($mobile_keys as $meta_key) {
                $mobile = casting_normalize_mobile((string) get_user_meta($user_id, $meta_key, true));
                if (!preg_match('/^09\d{9}$/', $mobile) || isset($sent_mobiles[$mobile])) {
                    continue;
                }
                $sent_mobiles[$mobile] = true;
                try {
                    $result = $chat_pattern !== ''
                        ? casting_sms_send_pattern_fixed($mobile, $chat_pattern)
                        : casting_sms_send_text($mobile, $body, 8);
                    if (empty($result['ok'])) {
                        error_log('[casting-admin-message-sms] Gateway request failed (' . $channel . ', user ' . $user_id
                            . ', code ' . (int) ($result['code'] ?? -1) . ', HTTP ' . (int) ($result['http'] ?? 0) . ')');
                    } else {
                        $ref = (string) ($result['ref_id'] ?? '');
                        $ref_log = preg_match('/^[a-zA-Z0-9-]{1,64}$/D', $ref) ? ', ref ' . $ref : '';
                        error_log('[casting-admin-message-sms] Gateway accepted (' . $channel . ', user ' . $user_id . $ref_log . ')');
                    }
                } catch (Throwable $e) {
                    error_log('[casting-admin-message-sms] Gateway request failed for user ' . $user_id);
                }
            }
        }
        if ($sent_mobiles === []) {
            error_log('[casting-admin-message-sms] No valid mobile (' . $channel
                . ', recipient ' . $recipient_id . ')');
        }
    } catch (Throwable $e) {
        error_log('[casting-admin-message-sms] Notification failed for channel ' . $channel);
    }
}
