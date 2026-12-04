<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/profile.php';
require_once __DIR__ . '/includes/resume.php';

if (!casting_current_user()) {
    casting_set_flash('error', 'برای گرفتن رزومه ابتدا وارد شوید.');
}
$viewer = casting_require_casting_user();
$viewer_id = (int) $viewer->ID;
$member_id = (int) ($_GET['id'] ?? 0);
if ($member_id <= 0) {
    $member_id = $viewer_id;
}

$is_self = $viewer_id === $member_id;
if (!$is_self && !casting_user_can_download_member_resumes($viewer_id)) {
    casting_set_flash('error', 'دانلود رزومهٔ اعضای دیگر فقط برای مدیران پورتال است.');
    casting_redirect('panel.php');
}
if (!$is_self && !get_user_by('id', $member_id)) {
    casting_set_flash('error', 'این کاربر پیدا نشد.');
    casting_redirect('search-users.php');
}

$profile = casting_get_profile($member_id);
$model = casting_resume_view_model($member_id, $viewer_id, $profile);
casting_render_resume_page($model, $viewer_id === $member_id, $member_id);
