<?php
declare(strict_types=1);

/**
 * Premium name search must find portal admins (login ardavan and display name).
 * Non-premium search keeps those accounts out. Portal admins stay exempt.
 */

$users = [
    10 => ['login' => 'nedajavaheri', 'premium' => true, 'admin' => false, 'owner' => false],
    20 => ['login' => 'ardavan', 'premium' => true, 'admin' => true, 'owner' => false],
    30 => ['login' => 'member', 'premium' => false, 'admin' => false, 'owner' => false],
    1  => ['login' => 'eshahabian', 'premium' => true, 'admin' => true, 'owner' => true],
];

function casting_user_is_listed_portal_admin($id): bool
{
    global $users;

    return !empty($users[(int) $id]['admin']);
}

function casting_user_is_portal_owner($id): bool
{
    global $users;

    return !empty($users[(int) $id]['owner']);
}

function casting_user_is_super_admin($id): bool
{
    return casting_user_is_listed_portal_admin($id);
}

function casting_user_is_premium($id): bool
{
    global $users;

    return !empty($users[(int) $id]['premium']);
}

function casting_strlen($value): int
{
    return function_exists('mb_strlen') ? mb_strlen((string) $value, 'UTF-8') : strlen((string) $value);
}

require __DIR__ . '/../includes/member-search-visibility.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$premium_exclude = casting_member_search_exclude_ids([10, 20, 1], 10, true);
check(!in_array(20, $premium_exclude, true), 'premium name search must keep ardavan');
check(!in_array(1, $premium_exclude, true), 'premium name search must keep eshahabian');
check(in_array(10, $premium_exclude, true), 'the viewer stays excluded');

$plain_exclude = casting_member_search_exclude_ids([30, 20, 1], 30, false);
check(in_array(20, $plain_exclude, true), 'non-premium search must still hide ardavan');
check(in_array(1, $plain_exclude, true), 'non-premium search must still hide eshahabian');
check(in_array(30, $plain_exclude, true), 'non-premium viewer stays excluded');

check(casting_member_search_reveal_named_portal_admins(10, 'ardavan'), 'premium query reveals admins');
check(casting_member_search_reveal_named_portal_admins(10, 'اردوان'), 'premium Persian query reveals admins');
check(!casting_member_search_reveal_named_portal_admins(10, '  '), 'blank query does not reveal admins');
check(!casting_member_search_reveal_named_portal_admins(30, 'ardavan'), 'non-premium query does not reveal admins');
check(casting_member_search_reveal_named_portal_admins(1, 'ندا'), 'portal admin search stays allowed');
check(casting_viewer_may_find_hidden_portal_admins(1), 'portal owner is exempt');
check(casting_viewer_may_find_hidden_portal_admins(20), 'listed portal admin is exempt');
check(!casting_viewer_may_find_hidden_portal_admins(30), 'ordinary member is not exempt');

check(casting_member_search_accepts_member_role(20, '', true), 'roleless portal admin is searchable for premium');
check(!casting_member_search_accepts_member_role(20, '', false), 'roleless portal admin stays hidden without reveal');
check(!casting_member_search_accepts_member_role(30, '', true), 'roleless ordinary member is not included');
check(casting_member_search_accepts_member_role(30, 'talent', false), 'member with a role stays searchable');

$login_needles = casting_search_name_needles('ardavan');
check(casting_search_text_matches_any_needle('ardavan', $login_needles), 'login ardavan matches');
check(casting_search_text_matches_any_needle('Ardavan', $login_needles), 'login match is case-insensitive');
check(!casting_search_text_matches_any_needle('neda', $login_needles), 'unrelated login does not match');

$display_needles = casting_search_name_needles('اردوان');
check(casting_search_text_matches_any_needle('اردوان', $display_needles), 'Persian display name matches');
check(casting_search_text_matches_any_needle('اردوان جعفری', $display_needles), 'partial Persian display name matches');
check(casting_search_text_matches_any_needle('اردوان', casting_search_name_needles('اردوان')), 'arabic yeh variant still matches');
check(casting_search_name_needles('ا') === [], 'one character is not a search');

function casting_portal_admin_logins(): array
{
    return ['ardavan', 'eshahabian'];
}

function get_user_by($field, $value)
{
    $login = strtolower((string) $value);
    if ($field !== 'login') {
        return false;
    }
    if ($login === 'ardavan') {
        return (object) ['ID' => 20, 'user_login' => 'ardavan', 'display_name' => 'اردوان'];
    }
    if ($login === 'eshahabian') {
        return (object) ['ID' => 1, 'user_login' => 'eshahabian', 'display_name' => 'عماد شهابیان'];
    }

    return false;
}

function get_user_meta($id, $key, $single = true)
{
    return '';
}

$by_persian = casting_named_portal_admin_users('اردوان', 10);
check(count($by_persian) === 1 && (int) $by_persian[0]->ID === 20, 'Persian name search returns ardavan');
$by_login = casting_named_portal_admin_users('ardavan', 0);
check(count($by_login) === 1 && (int) $by_login[0]->ID === 20, 'login search returns ardavan');
check(casting_named_portal_admin_users('ندا', 0) === [], 'unrelated name does not return portal admins');
check(casting_named_portal_admin_users('اردوان', 20) === [], 'the viewer is not returned as himself');

function casting_portal_admin_logins(): array
{
    return ['ardavan', 'eshahabian'];
}

function get_user_by($field, $value)
{
    $value = strtolower((string) $value);
    if ($field === 'login' && $value === 'ardavan') {
        return (object) ['ID' => 20, 'user_login' => 'ardavan', 'display_name' => 'اردوان'];
    }
    if ($field === 'login' && $value === 'eshahabian') {
        return (object) ['ID' => 1, 'user_login' => 'eshahabian', 'display_name' => 'عماد شهابیان'];
    }

    return false;
}

function get_user_meta($id, $key, $single = true)
{
    return '';
}

$found = casting_named_portal_admin_users('اردوان', 10);
check(count($found) === 1 && (int) $found[0]->ID === 20, 'Persian name search returns ardavan');
check(casting_named_portal_admin_users('ardavan', 10)[0]->user_login === 'ardavan', 'login search returns ardavan');
check(casting_named_portal_admin_users('ندا', 10) === [], 'unrelated name does not return admins');
check(casting_named_portal_admin_users('اردوان', 20) === [], 'the viewer is not returned as himself');

echo "member search visibility checks passed.\n";
