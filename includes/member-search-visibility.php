<?php
declare(strict_types=1);

/**
 * جستجوی نام برای عضو ویژه و مدیران پورتال، حساب مدیران رسمی را برمی‌گرداند.
 * فهرست بدون نام و جستجوی اعضای غیرویژه همچنان این حساب‌ها را نشان نمی‌دهد.
 */
function casting_viewer_may_find_hidden_portal_admins(int $viewer_id): bool
{
    if ($viewer_id <= 0) {
        return false;
    }
    if (function_exists('casting_user_is_portal_owner') && casting_user_is_portal_owner($viewer_id)) {
        return true;
    }
    if (function_exists('casting_user_is_listed_portal_admin') && casting_user_is_listed_portal_admin($viewer_id)) {
        return true;
    }
    if (function_exists('casting_user_is_super_admin') && casting_user_is_super_admin($viewer_id)) {
        return true;
    }
    if (!function_exists('casting_user_is_premium')) {
        $premium = __DIR__ . '/premium.php';
        if (is_file($premium)) {
            require_once $premium;
        }
    }

    return function_exists('casting_user_is_premium') && casting_user_is_premium($viewer_id);
}

function casting_member_search_reveal_named_portal_admins(int $viewer_id, string $name_query): bool
{
    return trim($name_query) !== '' && casting_viewer_may_find_hidden_portal_admins($viewer_id);
}

/**
 * مدیران رسمی که نام یا نام کاربری‌شان با جستجو می‌خواند.
 * فهرست بدون نام آن‌ها را صدا نمی‌زند.
 *
 * @return list<WP_User>
 */
function casting_named_portal_admin_users(string $name_query, int $exclude_id = 0): array
{
    if (!function_exists('casting_portal_admin_logins') || !function_exists('get_user_by')) {
        return [];
    }
    $needles = casting_search_name_needles($name_query);
    if ($needles === []) {
        return [];
    }

    $users = [];
    foreach (casting_portal_admin_logins() as $login) {
        $user = get_user_by('login', $login);
        if (!$user || !isset($user->ID)) {
            continue;
        }
        $id = (int) $user->ID;
        if ($id <= 0 || $id === $exclude_id || isset($users[$id])) {
            continue;
        }
        $fields = [
            (string) ($user->user_login ?? ''),
            (string) ($user->display_name ?? ''),
        ];
        if (function_exists('get_user_meta')) {
            foreach (['first_name', 'last_name', 'nickname'] as $meta_key) {
                $fields[] = (string) get_user_meta($id, $meta_key, true);
            }
        }
        foreach ($fields as $field) {
            if (casting_search_text_matches_any_needle($field, $needles)) {
                $users[$id] = $user;
                break;
            }
        }
    }

    return array_values($users);
}

/**
 * @param list<int|string> $exclude_ids
 * @return list<int>
 */
function casting_member_search_exclude_ids(array $exclude_ids, int $viewer_id, bool $reveal_named_admins): array
{
    $out = [];
    $seen = [];
    foreach ($exclude_ids as $id) {
        $id = (int) $id;
        if ($id <= 0 || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        if ($reveal_named_admins
            && $id !== $viewer_id
            && function_exists('casting_user_is_listed_portal_admin')
            && casting_user_is_listed_portal_admin($id)) {
            continue;
        }
        $out[] = $id;
    }

    return $out;
}

function casting_member_search_accepts_member_role(int $member_id, string $role, bool $reveal_named_admins): bool
{
    if ($role !== '') {
        return true;
    }
    if (!$reveal_named_admins || $member_id <= 0) {
        return false;
    }

    return function_exists('casting_user_is_listed_portal_admin') && casting_user_is_listed_portal_admin($member_id);
}

/**
 * @return list<string>
 */
function casting_search_name_needles(string $q): array
{
    $q = trim($q);
    if ($q === '') {
        return [];
    }
    $length = function_exists('casting_strlen') ? casting_strlen($q) : strlen($q);
    if ($length < 2) {
        return [];
    }

    if (function_exists('casting_fa_search_variants')) {
        $variants = casting_fa_search_variants($q);
    } else {
        $variants = [
            $q,
            strtr($q, ['ی' => 'ي', 'ک' => 'ك', 'ى' => 'ي']),
            strtr($q, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک']),
        ];
    }

    $needles = [];
    foreach ($variants as $variant) {
        $variant = trim((string) $variant);
        if ($variant === '') {
            continue;
        }
        $folded = function_exists('mb_strtolower') ? mb_strtolower($variant, 'UTF-8') : strtolower($variant);
        if ($folded !== '') {
            $needles[$folded] = $folded;
        }
    }

    return array_values($needles);
}

/**
 * @param list<string> $needles
 */
function casting_search_text_matches_any_needle(string $haystack, array $needles): bool
{
    $haystack = trim($haystack);
    if ($haystack === '' || $needles === []) {
        return false;
    }
    $folded = function_exists('mb_strtolower') ? mb_strtolower($haystack, 'UTF-8') : strtolower($haystack);
    foreach ($needles as $needle) {
        $needle = (string) $needle;
        if ($needle === '') {
            continue;
        }
        $pos = function_exists('mb_strpos') ? mb_strpos($folded, $needle, 0, 'UTF-8') : strpos($folded, $needle);
        if ($pos !== false) {
            return true;
        }
    }

    return false;
}
