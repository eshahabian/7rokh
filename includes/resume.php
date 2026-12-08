<?php
declare(strict_types=1);

require_once __DIR__ . '/profile.php';

/**
 * دانلود رزومهٔ اعضای دیگر فقط برای عماد شهابیان (eshahabian)، ardavan،
 * و مدیران پورتال. بقیه فقط رزومهٔ خودشان را می‌گیرند.
 */
function casting_user_can_download_member_resumes(int $user_id): bool
{
    if ($user_id <= 0) {
        return false;
    }
    if (casting_user_is_portal_owner($user_id)
        || casting_user_is_listed_portal_admin($user_id)
        || (function_exists('casting_user_is_super_admin') && casting_user_is_super_admin($user_id))
    ) {
        return true;
    }
    $user = get_user_by('id', $user_id);
    if (!$user) {
        return false;
    }

    return in_array(strtolower((string) $user->user_login), ['eshahabian', 'ardavan'], true);
}

function casting_resume_fa_digits(string $value): string
{
    return strtr($value, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

function casting_resume_real_email(string $email): string
{
    $email = trim($email);
    if ($email === '' || !is_email($email)) {
        return '';
    }
    if (str_ends_with(strtolower($email), '@users.7rokh.ir')) {
        return '';
    }

    return $email;
}

function casting_resume_icon(string $name): string
{
    $icons = [
        'user' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="3.1"/><path d="M5.6 19.2c.8-3.1 3.2-4.8 6.4-4.8s5.6 1.7 6.4 4.8"/></svg>',
        'edu' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 10 12 5l9 5-9 5-9-5z"/><path d="M7 12.2V16c1.6 1.4 3.3 2 5 2s3.4-.6 5-2v-3.8"/></svg>',
        'work' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5.6A1.6 1.6 0 0 1 9.6 4h4.8A1.6 1.6 0 0 1 16 5.6V7"/><path d="M3 12h18"/></svg>',
        'award' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="9" r="4.5"/><path d="M8.8 13.2 7.2 20.5 12 18.2l4.8 2.3-1.6-7.3"/></svg>',
        'mail' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>',
        'phone' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M8 3h8a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M11 18h2"/></svg>',
        'pin' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.1"/></svg>',
        'cal' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M8 3.5V7M16 3.5V7M3.5 10h17"/></svg>',
        'video' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="6" width="12" height="12" rx="2"/><path d="m15 10 6-3v10l-6-3"/></svg>',
        'skill' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.2"/></svg>',
    ];

    return $icons[$name] ?? '';
}

/**
 * @param array<string, mixed> $profile
 * @return array{
 *   name:string,
 *   role:string,
 *   photo:string,
 *   initial:string,
 *   bio:string,
 *   education:list<array{title:string,meta:string}>,
 *   works:list<array{title:string,meta:string}>,
 *   work_note:string,
 *   awards:list<array{title:string,year:string}>,
 *   facts:list<array{label:string,value:string}>,
 *   activities:list<array{title:string,meta:string}>,
 *   info:list<array{label:string,text:string,icon:string,ltr:bool}>,
 *   skills:list<array{label:string,width:int}>,
 *   show_skills:bool
 * }
 */
function casting_resume_embedded_photo(array $profile): string
{
    $fallback = trim((string) ($profile['photo_full'] ?? ''));
    if ($fallback === '') {
        $fallback = trim((string) ($profile['photo_url'] ?? ''));
    }
    $id = (int) ($profile['photo_id'] ?? 0);
    if ($id <= 0 || !function_exists('get_attached_file')) {
        return $fallback;
    }

    $path = '';
    if (function_exists('image_get_intermediate_size') && function_exists('wp_get_upload_dir')) {
        $medium = image_get_intermediate_size($id, 'medium');
        if (is_array($medium) && !empty($medium['path'])) {
            $uploads = wp_get_upload_dir();
            $candidate = rtrim((string) ($uploads['basedir'] ?? ''), '/\\') . '/' . ltrim((string) $medium['path'], '/\\');
            if (is_file($candidate)) {
                $path = $candidate;
            }
        }
    }
    if ($path === '') {
        $original = get_attached_file($id);
        if (is_string($original) && is_file($original)) {
            $path = $original;
        }
    }
    if ($path === '' || !is_readable($path)) {
        return $fallback;
    }
    $size = filesize($path);
    if ($size === false || $size <= 0 || $size > 4000000) {
        return $fallback;
    }
    $raw = file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return $fallback;
    }
    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $image = @imagecreatefromstring($raw);
        if ($image !== false) {
            $width = imagesx($image);
            $height = imagesy($image);
            $max = 900;
            if ($width > $max || $height > $max) {
                $scale = $max / max($width, $height);
                $nw = max(1, (int) round($width * $scale));
                $nh = max(1, (int) round($height * $scale));
                $scaled = imagecreatetruecolor($nw, $nh);
                if ($scaled !== false) {
                    imagecopyresampled($scaled, $image, 0, 0, 0, 0, $nw, $nh, $width, $height);
                    imagedestroy($image);
                    $image = $scaled;
                }
            }
            ob_start();
            imagejpeg($image, null, 86);
            $jpeg = ob_get_clean();
            imagedestroy($image);
            if (is_string($jpeg) && $jpeg !== '') {
                return 'data:image/jpeg;base64,' . base64_encode($jpeg);
            }
        }
    }

    return $fallback;
}

function casting_resume_view_model(int $member_id, int $viewer_id, array $profile): array
{
    $name = trim((string) ($profile['name'] ?? ''));
    if ($name === '') {
        $name = trim((string) ($profile['first_name'] ?? '') . ' ' . (string) ($profile['last_name'] ?? ''));
    }
    $initial = $name !== ''
        ? (function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1))
        : '؟';

    $photo = casting_resume_embedded_photo($profile);

    if (!function_exists('casting_profile_hides_talent_fields')) {
        $activities_file = __DIR__ . '/activities.php';
        if (is_file($activities_file)) {
            require_once $activities_file;
        }
    }
    $activity_keys = is_array($profile['activities'] ?? null) ? $profile['activities'] : [];
    $show_talent = !function_exists('casting_profile_hides_talent_fields')
        || !casting_profile_hides_talent_fields($activity_keys, $member_id);
    $show_artistic = function_exists('casting_activities_show_artistic_works')
        && casting_activities_show_artistic_works($activity_keys);

    $is_self = $viewer_id === $member_id;
    $full = $is_self || casting_user_can_download_member_resumes($viewer_id);
    $show_contact = $full;

    $info = [];
    $push_info = static function (string $label, string $text, string $icon, bool $ltr) use (&$info): void {
        $info[] = [
            'label' => $label,
            'text'  => trim($text),
            'icon'  => $icon,
            'ltr'   => $ltr,
        ];
    };
    $email = $show_contact ? casting_resume_real_email((string) ($profile['email'] ?? '')) : '';
    $mobile = $show_contact ? trim((string) ($profile['mobile'] ?? '')) : '';
    $phone = $show_contact ? trim((string) ($profile['phone'] ?? '')) : '';
    $push_info('ایمیل', $email, 'mail', true);
    $push_info('موبایل', $mobile !== '' ? casting_resume_fa_digits($mobile) : '', 'phone', true);
    $mobile2 = $show_contact ? trim((string) ($profile['mobile2'] ?? '')) : '';
    if ($mobile2 !== '' && $mobile2 !== $mobile) {
        $push_info('موبایل دوم', casting_resume_fa_digits($mobile2), 'phone', true);
    }
    $push_info('تلفن', $phone !== '' ? casting_resume_fa_digits($phone) : '', 'phone', true);

    $provinces = casting_province_labels();
    $province = trim((string) ($provinces[(string) ($profile['province'] ?? '')] ?? ''));
    $city = trim((string) ($profile['city'] ?? ''));
    $push_info('استان', $province, 'pin', false);
    $push_info('شهر', $city, 'pin', false);

    $birth = '';
    if ($full) {
        $birth = casting_format_jalali_from_gregorian((string) ($profile['birthdate'] ?? ''));
        if ($birth !== '') {
            $birth = casting_resume_fa_digits($birth);
        }
    }
    $push_info('تاریخ تولد', $birth, 'cal', false);
    $age = trim((string) ($profile['age'] ?? ''));
    $push_info('سن', ($age !== '' && ctype_digit($age)) ? casting_resume_fa_digits($age) . ' سال' : '', 'cal', false);

    $years = trim((string) ($profile['experience'] ?? ''));
    $years_text = ($years !== '' && ctype_digit($years) && (int) $years > 0)
        ? casting_resume_fa_digits($years) . ' سال'
        : '';
    $push_info('سابقه', $years_text, 'work', false);
    if ($show_talent) {
        $video = trim((string) ($profile['video_url'] ?? ''));
        if ($video === '') {
            $video = trim((string) ($profile['video_file_url'] ?? ''));
        }
        $push_info('ویدیو', $video, 'video', $video !== '');
    }

    $education = [];
    $degrees = casting_education_degree_labels();
    foreach (casting_normalize_education_items($profile['education_items'] ?? []) as $item) {
        $education[] = [
            'title' => (string) ($degrees[$item['degree']] ?? ''),
            'meta'  => (string) $item['university'],
        ];
    }
    $education_note = trim((string) ($profile['education'] ?? ''));
    if ($education_note !== '') {
        $education[] = ['title' => $education_note, 'meta' => ''];
    }

    $works = [];
    $types = casting_work_type_labels();
    $push_work = static function (array $rows) use (&$works, $types): void {
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $type = (string) ($types[(string) ($row['type'] ?? '')] ?? '');
            $works[] = [
                'title' => $type !== '' ? $type . ' «' . $title . '»' : $title,
                'meta'  => '',
            ];
        }
    };
    if ($show_talent) {
        $push_work(is_array($profile['work_credits'] ?? null) ? $profile['work_credits'] : []);
    }
    if ($show_artistic) {
        $push_work(is_array($profile['artistic_works'] ?? null) ? $profile['artistic_works'] : []);
    }

    $awards = [];
    foreach (casting_normalize_award_items($profile['award_items'] ?? ($profile['awards'] ?? [])) as $award) {
        $awards[] = [
            'title' => (string) $award['title'],
            'year'  => casting_resume_fa_digits((string) $award['year']),
        ];
    }

    $skills = [];
    $language_bits = [];
    if ($show_talent) {
    $skill_labels = casting_skill_labels();
    foreach (casting_normalize_skill_items($profile['skill_items'] ?? []) as $row) {
        $key = $row['skill'];
        if ($key === 'other') {
            $label = trim($row['note']);
            if ($label === '') {
                $label = trim((string) ($profile['skills_other'] ?? ''));
            }
            if ($label === '') {
                continue;
            }
        } else {
            $label = (string) ($skill_labels[$key] ?? '');
        }
        if ($label === '') {
            continue;
        }
        $skills[] = ['label' => $label, 'width' => 100];
    }
    $other = trim((string) ($profile['skills_other'] ?? ''));
    if ($other !== '' && !in_array($other, array_column($skills, 'label'), true)) {
        $skills[] = ['label' => $other, 'width' => 100];
    }

    $levels = casting_language_level_labels();
    foreach (casting_normalize_language_items($profile['language_items'] ?? []) as $lang) {
        $label = (string) $lang['name'];
        $level = (string) ($levels[$lang['level']] ?? '');
        if ($level !== '') {
            $label .= ' (' . $level . ')';
        }
        if ($label !== '') {
            $language_bits[] = $label;
        }
    }
    if ($skills === []) {
        $legacy = trim((string) ($profile['skills'] ?? ''));
        if ($legacy !== '' && $legacy !== '—') {
            foreach (preg_split('/\s*[،,]\s*/u', $legacy) ?: [] as $part) {
                $part = trim((string) $part);
                if ($part === '' || $part === '—') {
                    continue;
                }
                $skills[] = ['label' => $part, 'width' => 100];
            }
        }
    }
    }

    $facts = [];
    $push_fact = static function (string $label, string $value) use (&$facts): void {
        $value = trim($value);
        if ($value === '—') {
            $value = '';
        }
        $facts[] = ['label' => $label, 'value' => $value];
    };
    $genders = casting_gender_labels();
    $push_fact('جنسیت', (string) ($genders[(string) ($profile['gender'] ?? '')] ?? ''));
    if ($show_talent) {
        $push_fact('قد', casting_format_body_metric_value('height', (string) ($profile['height'] ?? '')));
        $push_fact('وزن', casting_format_body_metric_value('weight', (string) ($profile['weight'] ?? '')));
        $push_fact('رنگ چشم', (string) (casting_eye_color_labels()[(string) ($profile['eye_color'] ?? '')] ?? ''));
        $push_fact('رنگ مو', (string) (casting_hair_color_labels()[(string) ($profile['hair_color'] ?? '')] ?? ''));
        $push_fact('رنگ پوست', (string) (casting_look_labels()[(string) ($profile['look'] ?? '')] ?? ''));
        $accent = casting_format_accent_display(
            (string) ($profile['accent'] ?? ''),
            (string) ($profile['accent_other'] ?? '')
        );
        $push_fact('لهجه', $accent);
        $age_ranges = casting_age_range_options();
        $age_key = (string) ($profile['apparent_age_range'] ?? '');
        $apparent = ($age_key !== '' && isset($age_ranges[$age_key]['label'])) ? (string) $age_ranges[$age_key]['label'] : '';
        $push_fact('رده سنی ظاهری', $apparent);
        $push_fact('زبان', implode('، ', $language_bits));
        $push_fact('آمادگی', (string) (casting_availability_labels()[(string) ($profile['availability'] ?? '')] ?? ''));
        $health = casting_format_health_display(
            (string) ($profile['health_well'] ?? ''),
            (string) ($profile['health_status'] ?? '')
        );
        $push_fact('سلامت', $health);
    }
    $license_key = (string) ($profile['activity_license'] ?? '');
    $license_text = $license_key === 'yes' ? 'دارد' : ($license_key === 'no' ? 'ندارد' : '');
    $push_fact('پروانه فعالیت', $license_text);
    $orgs = casting_format_artistic_membership(is_array($profile['artistic_membership'] ?? null) ? $profile['artistic_membership'] : []);
    $push_fact('تشکل هنری', $orgs);

    if (!function_exists('casting_group_activities_for_display')) {
        $activities_file = __DIR__ . '/activities.php';
        if (is_file($activities_file)) {
            require_once $activities_file;
        }
    }
    $activities = [];
    if (function_exists('casting_group_activities_for_display')) {
        $groups = casting_group_activities_for_display(
            is_array($profile['activities'] ?? null) ? $profile['activities'] : [],
            $member_id,
            $viewer_id
        );
        foreach ($groups as $group) {
            $items = isset($group['items']) && is_array($group['items']) ? $group['items'] : [];
            $meta = trim(implode('، ', array_map('strval', $items)));
            $title = trim((string) ($group['category'] ?? ''));
            if ($title === '' && $meta === '') {
                continue;
            }
            $activities[] = ['title' => $title !== '' ? $title : $meta, 'meta' => $title !== '' ? $meta : ''];
        }
    }

    return [
        'name'      => $name !== '' ? $name : 'بدون نام',
        'role'      => casting_user_public_role_label($member_id),
        'photo'     => $photo,
        'initial'   => $initial,
        'bio'       => trim((string) ($profile['bio'] ?? '')),
        'education' => $education,
        'works'     => $works,
        'work_note' => trim((string) ($profile['work_history'] ?? '')),
        'awards'    => $awards,
        'facts'      => $facts,
        'activities' => $activities,
        'info'        => $info,
        'skills'      => $skills,
        'show_skills' => $show_talent,
    ];
}

function casting_resume_heading(string $title, string $icon): void
{
    echo '<h2><span>' . casting_e($title) . '</span>' . casting_resume_icon($icon) . '</h2>';
}

/**
 * @param array<string, mixed> $model
 */
function casting_render_resume_page(array $model, bool $is_self, int $member_id = 0): void
{
    $font = static function (string $file): string {
        return casting_e(casting_url(casting_asset('fonts/' . $file)));
    };
    $logo = casting_e(casting_url(casting_asset('img/logo-7rokh.png')));
    $pdf_js = casting_e(casting_url(casting_asset('js/html2pdf.bundle.min.js')));
    $download_name = 'رزومه';
    $name = trim((string) ($model['name'] ?? ''));
    if ($name !== '') {
        $download_name .= '-' . preg_replace('/[\\\\\/:*?"<>|]+/u', '', $name);
    }
    $download_name .= '.pdf';
    $profile_href = casting_e(casting_url('member.php?id=' . $member_id));
    $back = casting_e(casting_url($is_self ? 'panel.php' : 'member.php?id=' . $member_id));
    $edit = casting_e(casting_url('edit-profile.php'));
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>رزومه <?= casting_e($model['name']) ?></title>
  <style>
    @font-face { font-family: Vazir; src: url("<?= $font('Vazirmatn-Regular.woff2') ?>") format("woff2"); font-weight: 400; font-display: swap; }
    @font-face { font-family: Vazir; src: url("<?= $font('Vazirmatn-Medium.woff2') ?>") format("woff2"); font-weight: 500; font-display: swap; }
    @font-face { font-family: Vazir; src: url("<?= $font('Vazirmatn-SemiBold.woff2') ?>") format("woff2"); font-weight: 600; font-display: swap; }
    @font-face { font-family: Vazir; src: url("<?= $font('Vazirmatn-Bold.woff2') ?>") format("woff2"); font-weight: 700; font-display: swap; }
    :root {
      --bg-page: #F8F9FA;
      --color-ink: #2B2D42;
      --color-muted: #5C6270;
      --color-accent-blue: #9FB8DC;
      --color-accent-sage: #A9D3C7;
      --color-accent-rose: #C9979E;
      --resume-orange: #f99d1b;
      --resume-bar: #111111;
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; overflow-x: clip; }
    body {
      background: #e8eaee;
      font-family: Vazir, Tahoma, sans-serif;
      color: var(--color-ink);
      padding: 18px 12px 40px;
    }
    .toolbar {
      width: 210mm;
      max-width: 100%;
      margin: 0 auto 12px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .toolbar p { margin: 0; font-size: 12.5px; color: #5c5348; line-height: 1.7; }
    .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .toolbar a, .toolbar button {
      font-family: inherit;
      font-size: 13px;
      font-weight: 600;
      border-radius: 999px;
      padding: 8px 14px;
      text-decoration: none;
      cursor: pointer;
      border: 1px solid #c9bfb2;
      background: #fff;
      color: #1d2744;
    }
    .toolbar button { background: #1d2744; color: #fff; border-color: #1d2744; }
    .sheet {
      width: 210mm;
      max-width: 100%;
      min-height: 297mm;
      margin: 0 auto;
      background: var(--bg-page);
      position: relative;
      overflow: hidden;
      overflow-x: clip;
      box-shadow: 0 16px 44px rgba(43, 45, 66, 0.08);
    }
    .wave-rail {
      position: absolute;
      top: 228px;
      right: 8px;
      width: 26px;
      height: calc(100% - 280px);
      z-index: 1;
      pointer-events: none;
      color: var(--color-accent-blue);
    }
    .letterhead {
      position: relative;
      z-index: 4;
      padding-top: 14px;
      background: var(--bg-page);
    }
    .letterhead-logo {
      display: flex;
      justify-content: flex-end;
      padding: 0 18px 14px;
    }
    .brand-bar {
      height: 10px;
      background: var(--resume-bar);
    }
    .header {
      position: relative;
      z-index: 2;
      display: flex;
      align-items: center;
      justify-content: flex-start;
      gap: 18px;
      min-height: 300px;
      padding: 22px 252px 18px 28px;
    }
    .portrait {
      position: absolute;
      top: 0;
      right: 0;
      width: 240px;
      height: 280px;
      z-index: 2;
      filter: drop-shadow(0 14px 22px rgba(43, 45, 66, 0.16));
    }
    .portrait img, .avatar-fallback {
      display: block;
      width: 100%;
      height: 100%;
      object-fit: cover;
      object-position: center 18%;
      clip-path: url(#resume-portrait-clip);
      -webkit-clip-path: url(#resume-portrait-clip);
    }
    body.pdf-capture .sheet { overflow: visible !important; }
    body.pdf-capture .portrait { filter: none !important; }
    body.pdf-capture .portrait img,
    body.pdf-capture .avatar-fallback {
      clip-path: none !important;
      -webkit-clip-path: none !important;
    }
    .portrait-stroke {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 3;
      pointer-events: none;
    }
    .avatar-fallback {
      display: flex;
      align-items: center;
      justify-content: center;
      background: #e7ebf0;
      color: var(--color-ink);
      font-size: 48px;
      font-weight: 700;
    }
    .identity { text-align: right; min-width: 0; }
    .name { margin: 0; font-size: 32px; font-weight: 700; line-height: 1.25; color: var(--color-ink); }
    .role { margin: 4px 0 0; font-size: 15px; font-weight: 500; line-height: 1.6; color: var(--color-muted); }
    .logo {
      width: 96px;
      height: auto;
      flex: none;
      object-fit: contain;
      background: var(--resume-bar);
      display: block;
    }
    .columns {
      position: relative;
      z-index: 1;
      display: grid;
      grid-template-columns: 1.38fr 0.74fr;
      direction: rtl;
      gap: 34px;
      padding: 6px 42px 56px 28px;
      align-items: start;
    }
    .col-main, .col-side { direction: rtl; min-width: 0; }
    .section { margin: 0 0 16px; break-inside: avoid; }
    .section + .section {
      border-top: 2mm solid var(--resume-orange);
      margin-top: 4px;
      padding-top: 14px;
    }
    .section:last-child { margin-bottom: 0; }
    .resume-foot {
      position: relative;
      z-index: 2;
      margin: 8px 42px 28px 28px;
      padding-top: 8px;
      border-top: 2mm solid var(--resume-orange);
    }
    .resume-foot p {
      margin: 0;
      font-size: 11.5px;
      line-height: 1.85;
      color: var(--color-muted);
    }
    .resume-foot .verify {
      direction: ltr;
      unicode-bidi: isolate;
      text-align: right;
      word-break: break-all;
    }
    .resume-foot a {
      color: var(--color-ink);
      font-weight: 600;
      text-decoration: underline;
      text-underline-offset: 2px;
    }
    h2 {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      gap: 8px;
      margin: 0 0 12px;
      font-size: 15.5px;
      font-weight: 700;
      color: var(--color-ink);
      line-height: 1.3;
    }
    h2 svg { flex: none; color: var(--color-muted); }
    .prose, .note {
      margin: 0;
      font-size: 12.4px;
      line-height: 1.95;
      color: var(--color-muted);
      text-align: justify;
    }
    .edu-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 18px; }
    .entry { margin: 0 0 12px; }
    .entry:last-child { margin-bottom: 0; }
    .entry h3 { margin: 0; font-size: 13px; font-weight: 700; color: var(--color-ink); line-height: 1.5; }
    .dot {
      display: inline-block;
      width: 6px;
      height: 6px;
      margin-left: 6px;
      border-radius: 50%;
      background: var(--color-accent-blue);
      vertical-align: middle;
      position: relative;
      top: -1px;
    }
    .entry .meta, .entry .when {
      margin: 1px 0 0;
      padding-right: 14px;
      font-size: 11.5px;
      line-height: 1.55;
      color: var(--color-muted);
    }
    .info-list { list-style: none; margin: 0; padding: 0; }
    .info-list li {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      gap: 8px;
      margin: 0 0 7px;
      font-size: 12.4px;
      line-height: 1.4;
      color: var(--color-ink);
    }
    .info-list svg { flex: none; color: var(--color-accent-blue); }
    .info-list .info-label { color: var(--color-muted); }
    .info-list .info-value { color: var(--color-ink); }
    .info-list .info-value:empty { display: none; }
    .info-list .ltr { direction: ltr; unicode-bidi: isolate; }
    .skill-list { display: grid; gap: 14px; }
    .skill { margin: 0; }
    .skill-name { margin: 0 0 6px; font-size: 12.4px; line-height: 1.4; color: var(--color-ink); text-align: right; }
    .bar {
      height: 0;
      background: none;
      border: 0;
      border-bottom: 2px solid var(--color-accent-blue);
      border-radius: 0;
      overflow: visible;
    }
    .bar span { display: none; }
    .skill:nth-child(3n+2) .bar { border-bottom-color: var(--color-accent-sage); }
    .skill:nth-child(3n+3) .bar { border-bottom-color: var(--color-accent-rose); }
    @media (max-width: 760px) {
      .columns { grid-template-columns: 1fr; padding: 8px 16px 36px; }
      .letterhead { padding-top: 12px; }
      .letterhead-logo { padding: 0 12px 12px; }
      .header { min-height: 0; padding: 196px 16px 8px; }
      .portrait { width: 168px; height: 196px; }
      .name { font-size: 26px; }
      .logo { width: 76px; height: auto; }
      .resume-foot { margin: 8px 16px 24px; }
      .wave-rail { display: none; }
    }
    @media print {
      body, .sheet, .name, .role, .prose, .note, h2, h3, .meta, .when, .skill-name, .info-list li {
        font-family: Tahoma, "Segoe UI", sans-serif;
      }
      body {
        background: #fff;
        padding: 0;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      .toolbar { display: none !important; }
      .sheet {
        box-shadow: none;
        width: auto;
        max-width: none;
        min-height: 0;
        overflow: visible;
      }
      .columns {
        display: grid !important;
        grid-template-columns: 1.38fr 0.74fr !important;
        direction: rtl;
        padding: 6px 42px 56px 28px;
      }
      .header { min-height: 300px; padding: 22px 252px 18px 28px; }
      .portrait { width: 240px; height: 280px; }
      .name { font-size: 32px; }
      .logo { width: 96px; height: auto; }
      .brand-bar, .section + .section, .resume-foot {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      .wave-rail { display: block; }
      @page { size: A4; margin: 12mm; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <p id="resume-note">خروجی از اطلاعات پروفایل است. اگر فیلدی پر نشده باشد همان‌جا خالی می‌ماند.</p>
    <div class="toolbar-actions">
      <a href="<?= $back ?>">بازگشت</a>
      <?php if ($is_self) : ?>
        <a href="<?= $edit ?>">ویرایش پروفایل</a>
      <?php endif; ?>
      <button type="button" id="resume-save" data-filename="<?= casting_e($download_name) ?>">ذخیره PDF</button>
    </div>
  </div>

  <article class="sheet">
    <svg width="0" height="0" aria-hidden="true">
      <defs>
        <clipPath id="resume-portrait-clip" clipPathUnits="objectBoundingBox">
          <path d="M1 0 H0.325 C0.15 0.043 0.042 0.193 0.108 0.364 C0.025 0.521 0.142 0.657 0.075 0.821 C0.167 0.957 0.408 1 0.625 0.95 C0.85 0.893 1 0.764 1 0.579 Z"/>
        </clipPath>
      </defs>
    </svg>
    <svg class="wave-rail" viewBox="0 0 26 640" preserveAspectRatio="none" aria-hidden="true">
      <path fill="none" stroke="currentColor" stroke-width="1.6" d="M16 0c-10 28 8 52-2 84s-12 58 2 88 14 52-4 86-16 62 2 94 16 54-2 88-14 58 4 90 12 48-6 80"/>
    </svg>

    <div class="letterhead">
      <div class="letterhead-logo">
        <img class="logo" src="<?= $logo ?>" alt="7ROKH">
      </div>
      <div class="brand-bar" aria-hidden="true"></div>
    </div>

    <header class="header">
      <div class="portrait">
        <?php if ($model['photo'] !== '') : ?>
          <img src="<?= casting_e($model['photo']) ?>" alt="">
        <?php else : ?>
          <div class="avatar-fallback"><?= casting_e($model['initial']) ?></div>
        <?php endif; ?>
        <svg class="portrait-stroke" viewBox="0 0 240 280" aria-hidden="true">
          <path fill="none" stroke="#9FB8DC" stroke-width="1.25" d="M240 0 H78 C36 12 10 54 26 102 C6 146 34 184 18 230 C40 268 98 280 150 266 C204 250 240 214 240 162 Z"/>
        </svg>
      </div>
      <div class="identity">
        <h1 class="name"><?= casting_e($model['name']) ?></h1>
        <?php if ($model['role'] !== '') : ?>
          <p class="role"><?= casting_e($model['role']) ?></p>
        <?php endif; ?>
      </div>
    </header>

    <div class="columns">
      <div class="col-main">
        <section class="section">
          <?php casting_resume_heading('نوع فعالیت', 'work'); ?>
          <?php foreach ($model['activities'] as $activity) : ?>
            <article class="entry">
              <h3><span class="dot"></span><?= casting_e($activity['title']) ?></h3>
              <?php if ($activity['meta'] !== '') : ?>
                <p class="meta"><?= casting_e($activity['meta']) ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </section>

        <section class="section">
          <?php casting_resume_heading('درباره من', 'user'); ?>
          <?php if ($model['bio'] !== '') : ?>
            <p class="prose"><?= nl2br(casting_e($model['bio'])) ?></p>
          <?php endif; ?>
        </section>

        <section class="section">
          <?php casting_resume_heading('سوابق تحصیلی', 'edu'); ?>
          <?php foreach ($model['education'] as $item) : ?>
            <article class="entry">
              <h3><span class="dot"></span><?= casting_e($item['title']) ?></h3>
              <?php if ($item['meta'] !== '') : ?>
                <p class="meta"><?= casting_e($item['meta']) ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </section>

        <section class="section">
          <?php casting_resume_heading('تجربه کاری', 'work'); ?>
          <?php foreach ($model['works'] as $work) : ?>
            <article class="entry">
              <h3><span class="dot"></span><?= casting_e($work['title']) ?></h3>
              <?php if ($work['meta'] !== '') : ?>
                <p class="meta"><?= casting_e($work['meta']) ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
          <?php if ($model['work_note'] !== '') : ?>
            <p class="note"><?= nl2br(casting_e($model['work_note'])) ?></p>
          <?php endif; ?>
        </section>

        <section class="section">
          <?php casting_resume_heading('جوایز و افتخارات', 'award'); ?>
          <?php foreach ($model['awards'] as $award) : ?>
            <article class="entry">
              <h3><span class="dot"></span><?= casting_e($award['title']) ?></h3>
              <?php if ($award['year'] !== '') : ?>
                <p class="when"><?= casting_e($award['year']) ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </section>
      </div>

      <div class="col-side">
        <section class="section">
          <?php casting_resume_heading('اطلاعات شخصی', 'user'); ?>
          <ul class="info-list">
            <?php foreach ($model['info'] as $row) : ?>
              <li>
                <span class="info-label"><?= casting_e((string) ($row['label'] ?? '')) ?></span>
                <span class="info-value<?= !empty($row['ltr']) ? ' ltr' : '' ?>"><?= casting_e($row['text']) ?></span>
                <?= casting_resume_icon($row['icon']) ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>

        <section class="section">
          <?php casting_resume_heading('مشخصات', 'user'); ?>
          <?php foreach ($model['facts'] as $fact) : ?>
            <article class="entry">
              <h3><span class="dot"></span><?= casting_e($fact['label']) ?></h3>
              <?php if ($fact['value'] !== '') : ?>
                <p class="meta"><?= casting_e($fact['value']) ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </section>

        <?php if (!empty($model['show_skills'])) : ?>
        <section class="section">
          <?php casting_resume_heading('مهارت‌ها', 'skill'); ?>
          <div class="skill-list">
            <?php foreach ($model['skills'] as $skill) : ?>
              <div class="skill">
                <div class="skill-name"><?= casting_e($skill['label']) ?></div>
                <div class="bar"></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>
      </div>
    </div>

    <footer class="resume-foot">
      <p class="verify"><a href="<?= $profile_href ?>"><?= $profile_href ?></a></p>
      <p>این رزومه از منابع موجود در سامانه ارتباط هنرمندان ۷رخ استخراج شد.</p>
    </footer>
  </article>
  <script src="<?= $pdf_js ?>"></script>
  <script>
    (function () {
      var button = document.getElementById('resume-save');
      if (!button) return;
      var label = 'ذخیره PDF';
      var exportEndpoint = <?= wp_json_encode(casting_url('resume-export.php')) ?>;
      var exportNonce = <?= wp_json_encode(wp_create_nonce('casting_resume_export')) ?>;

      function inApp() {
        if (window.CastingApp && typeof window.CastingApp.setSecureCapture === 'function') return true;
        try {
          var cap = window.Capacitor;
          if (cap && typeof cap.isNativePlatform === 'function' && cap.isNativePlatform()) return true;
        } catch (err) {}
        var ua = String(navigator.userAgent || '');
        return /Capacitor/i.test(ua) || /ir\.rokh7/i.test(ua);
      }

      function bridgeMethod(name) {
        var app = window.CastingApp;
        if (!app) return false;
        try {
          var value = app[name];
          if (typeof value === 'function') return true;
          if (value != null) {
            var text = String(value);
            if (text.indexOf('function') !== -1 || text.indexOf('native code') !== -1) return true;
          }
        } catch (err) {
          return true;
        }
        try {
          return name in app && app[name] != null;
        } catch (err2) {
          return false;
        }
      }

      function hasBridge() {
        return bridgeMethod('beginSave') && bridgeMethod('appendSave') && bridgeMethod('finishSave');
      }

      function note(text) {
        var el = document.getElementById('resume-note');
        if (el && text) el.textContent = text;
      }

      function rasterCover(img) {
        var src = img.currentSrc || img.getAttribute('src') || '';
        if (!src || src.indexOf('data:') === 0) return Promise.resolve('');
        var boxW = img.clientWidth || 240;
        var boxH = img.clientHeight || 280;
        return fetch(src, { credentials: 'same-origin' }).then(function (res) {
          if (!res.ok) throw new Error('photo');
          return res.blob();
        }).then(function (blob) {
          var local = URL.createObjectURL(blob);
          return new Promise(function (resolve) {
            var probe = new Image();
            probe.onload = function () {
              var canvas = document.createElement('canvas');
              canvas.width = Math.max(1, Math.round(boxW * 2));
              canvas.height = Math.max(1, Math.round(boxH * 2));
              var ctx = canvas.getContext('2d');
              var scale = Math.max(canvas.width / probe.naturalWidth, canvas.height / probe.naturalHeight);
              var dw = probe.naturalWidth * scale;
              var dh = probe.naturalHeight * scale;
              ctx.drawImage(probe, (canvas.width - dw) / 2, (canvas.height - dh) * 0.18, dw, dh);
              URL.revokeObjectURL(local);
              resolve(canvas.toDataURL('image/jpeg', 0.92));
            };
            probe.onerror = function () {
              URL.revokeObjectURL(local);
              resolve('');
            };
            probe.src = local;
          });
        }).catch(function () { return ''; });
      }

      function unlockPortraitShape() {
        var saved = [];
        var styles = document.querySelectorAll('style');
        for (var i = 0; i < styles.length; i++) {
          var text = styles[i].textContent || '';
          if (text.indexOf('clip-path') === -1) continue;
          saved.push({ node: styles[i], text: text });
          styles[i].textContent = text
            .replace(/clip-path:\s*url\([^;]+\)/g, 'clip-path:none')
            .replace(/-webkit-clip-path:\s*url\([^;]+\)/g, '-webkit-clip-path:none');
        }
        return function () {
          for (var j = 0; j < saved.length; j++) saved[j].node.textContent = saved[j].text;
        };
      }

      function prepareSheetForPdf(sheet) {
        var img = sheet.querySelector('.portrait img');
        var previous = img ? (img.getAttribute('src') || '') : '';
        var restoreShape = unlockPortraitShape();
        document.body.classList.add('pdf-capture');
        var cleanup = function (putSrc) {
          return function () {
            document.body.classList.remove('pdf-capture');
            restoreShape();
            if (putSrc && previous) img.src = previous;
          };
        };
        if (!img) return Promise.resolve(cleanup(false));
        return rasterCover(img).then(function (dataUrl) {
          if (!dataUrl) return cleanup(false);
          return new Promise(function (resolve) {
            var putBack = cleanup(true);
            var timer = setTimeout(function () { resolve(putBack); }, 1500);
            img.onload = function () {
              clearTimeout(timer);
              resolve(putBack);
            };
            img.onerror = function () {
              clearTimeout(timer);
              resolve(cleanup(false));
            };
            img.src = dataUrl;
            if (img.complete) {
              clearTimeout(timer);
              resolve(putBack);
            }
          });
        });
      }

      function inlineSheetImages(sheet) {
        var images = sheet.querySelectorAll('img');
        var jobs = [];
        for (var i = 0; i < images.length; i++) {
          if (images[i].closest && images[i].closest('.portrait')) continue;
          jobs.push(inlineImage(images[i]));
        }
        return Promise.all(jobs);
      }

      function inlineImage(img) {
        var src = img.currentSrc || img.getAttribute('src') || '';
        if (!src || src.indexOf('data:') === 0) return Promise.resolve();
        return fetch(src, { credentials: 'same-origin' }).then(function (res) {
          if (!res.ok) throw new Error('image');
          return res.blob();
        }).then(function (blob) {
          return new Promise(function (resolve) {
            var reader = new FileReader();
            reader.onerror = function () { resolve(); };
            reader.onload = function () {
              var data = String(reader.result || '');
              if (!data) {
                resolve();
                return;
              }
              img.onload = function () { resolve(); };
              img.onerror = function () { resolve(); };
              img.src = data;
            };
            reader.readAsDataURL(blob);
          });
        }).catch(function () {});
      }

      function pdfFile(blob, filename) {
        try {
          return new File([blob], filename, { type: 'application/pdf' });
        } catch (err) {
          return null;
        }
      }

      function markFailed(message) {
        button.disabled = false;
        button.textContent = 'ذخیره ممکن نشد';
        if (message) note(message);
      }

      function sendPdfToApp(blob, filename) {
        return new Promise(function (resolve, reject) {
          var reader = new FileReader();
          reader.onerror = function () { reject(new Error('read')); };
          reader.onload = function () {
            try {
              var raw = String(reader.result || '');
              var comma = raw.indexOf(',');
              var base64 = comma >= 0 ? raw.slice(comma + 1) : '';
              base64 = base64.replace(/\s+/g, '');
              if (!base64) throw new Error('empty');
              var id = 'r' + Date.now();
              var size = 180000;
              var total = Math.ceil(base64.length / size);
              window.CastingApp.beginSave(id, filename, 'application/pdf', total);
              for (var i = 0; i < total; i++) {
                window.CastingApp.appendSave(id, i, base64.slice(i * size, i * size + size));
              }
              window.CastingApp.finishSave(id);
              resolve();
            } catch (err) {
              reject(err);
            }
          };
          reader.readAsDataURL(blob);
        });
      }

      function saveWithBridge(blob, filename) {
        var app = window.CastingApp;
        if (!app || !app.beginSave || !app.appendSave || !app.finishSave) {
          saveViaBrowser(blob, filename);
          return;
        }
        var done = false;
        var timer = setTimeout(function () {
          if (done) return;
          done = true;
          saveViaBrowser(blob, filename);
        }, 20000);
        window.__castingResumeSaved = function (ok) {
          if (done) return;
          done = true;
          clearTimeout(timer);
          if (!ok) {
            saveViaBrowser(blob, filename);
            return;
          }
          button.disabled = false;
          button.textContent = 'ذخیره شد';
          setTimeout(function () {
            if (button.textContent === 'ذخیره شد') button.textContent = label;
          }, 2200);
        };
        sendPdfToApp(blob, filename).catch(function () {
          if (done) return;
          done = true;
          clearTimeout(timer);
          saveViaBrowser(blob, filename);
        });
      }

      function uploadResume(blob, filename) {
        var body = new FormData();
        body.append('_wpnonce', exportNonce);
        body.append('filename', filename);
        body.append('file', blob, 'resume.pdf');
        return fetch(exportEndpoint, {
          method: 'POST',
          body: body,
          credentials: 'same-origin'
        }).then(function (res) {
          return res.json();
        }).then(function (data) {
          if (!data || !data.ok || !data.url) throw new Error('upload');
          return data.url;
        });
      }

      function startFileDownload(url, filename) {
        var link = document.createElement('a');
        link.href = url;
        link.download = filename || 'resume.pdf';
        document.body.appendChild(link);
        link.click();
        link.remove();
        button.disabled = false;
        button.textContent = 'ذخیره شد';
        note('رزومه در پوشهٔ دانلود گوشی ذخیره می‌شود.');
        setTimeout(function () {
          if (button.textContent === 'ذخیره شد') button.textContent = label;
        }, 2200);
      }

      function saveViaBrowser(blob, filename) {
        button.disabled = true;
        button.textContent = 'در حال ذخیره…';
        uploadResume(blob, filename).then(function (url) {
          startFileDownload(url, filename);
        }).catch(function () {
          markFailed('ذخیره ممکن نشد. اتصال را بررسی کنید.');
        });
      }

      button.addEventListener('click', function () {
        var filename = button.getAttribute('data-filename') || 'resume.pdf';
        var save = function () {
          try {
            if (!window.html2pdf) {
              markFailed('');
              return;
            }
            var sheet = document.querySelector('.sheet');
            if (!sheet) {
              markFailed('');
              return;
            }
            button.disabled = true;
            button.textContent = 'در حال ذخیره…';
            inlineSheetImages(sheet).then(function () {
              return prepareSheetForPdf(sheet);
            }).then(function (restore) {
            var worker = html2pdf().set({
              margin: 0,
              filename: filename,
              image: { type: 'jpeg', quality: 0.98 },
              html2canvas: {
                scale: 2,
                useCORS: true,
                backgroundColor: '#F8F9FA',
                onclone: function (doc) {
                  var sheetNode = doc.querySelector('.sheet');
                  if (sheetNode) sheetNode.style.overflow = 'visible';
                  var photos = doc.querySelectorAll('.portrait img, .portrait .avatar-fallback');
                  for (var i = 0; i < photos.length; i++) {
                    photos[i].style.clipPath = 'none';
                    photos[i].style.webkitClipPath = 'none';
                  }
                  var frame = doc.querySelector('.portrait');
                  if (frame) frame.style.filter = 'none';
                }
              },
              jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
              pagebreak: { mode: ['css', 'legacy'], avoid: ['.section', '.entry', '.header'] }
            }).from(sheet);
            var task = inApp() ? worker.outputPdf('blob') : worker.save();
            var restored = false;
            var finishPortrait = function () {
              if (restored) return;
              restored = true;
              if (typeof restore === 'function') restore();
            };
            task.then(function (result) {
              finishPortrait();
              if (!inApp()) {
                button.disabled = false;
                button.textContent = label;
                return;
              }
              if (!result || typeof result.size !== 'number') {
                markFailed('');
                return;
              }
              uploadResume(result, filename).then(function (url) {
                var sent = false;
                if (window.CastingApp) {
                  try {
                    window.CastingApp.downloadUrl(url, filename);
                    sent = true;
                  } catch (err) {}
                }
                if (!sent) window.location.href = url;
                button.disabled = false;
                button.textContent = 'ذخیره شد';
                note('رزومه در پوشهٔ دانلود گوشی ذخیره می‌شود.');
                setTimeout(function () {
                  if (button.textContent === 'ذخیره شد') button.textContent = label;
                }, 2200);
              }).catch(function () {
                markFailed('ذخیره ممکن نشد. اتصال را بررسی کنید.');
              });
            }).catch(function () {
              finishPortrait();
              markFailed('');
            });
            }).catch(function () {
              markFailed('');
            });
          } catch (err) {
            markFailed('');
          }
        };
        var started = false;
        var run = function () {
          if (started) return;
          started = true;
          save();
        };
        if (document.fonts && document.fonts.ready) {
          document.fonts.ready.then(run).catch(run);
          setTimeout(run, 2500);
        } else {
          run();
        }
      });
    })();
  </script>
</body>
</html>
    <?php
}
