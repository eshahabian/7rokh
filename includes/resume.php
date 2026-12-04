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
function casting_resume_view_model(int $member_id, int $viewer_id, array $profile): array
{
    $name = trim((string) ($profile['name'] ?? ''));
    if ($name === '') {
        $name = trim((string) ($profile['first_name'] ?? '') . ' ' . (string) ($profile['last_name'] ?? ''));
    }
    $initial = $name !== ''
        ? (function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1))
        : '؟';

    $photo = trim((string) ($profile['photo_url'] ?? ''));
    if ($photo === '') {
        $photo = trim((string) ($profile['photo_full'] ?? ''));
    }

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
    $logo = casting_e(casting_url(casting_asset('img/logo.png')));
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
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
      background: #e4ddd2;
      font-family: Vazir, Tahoma, sans-serif;
      color: #243044;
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
      background: #fff;
      position: relative;
      overflow: hidden;
      box-shadow: 0 16px 44px rgba(40, 32, 24, 0.16);
    }
    .blob { position: absolute; pointer-events: none; z-index: 0; }
    .blob-tl { top: -28px; left: -36px; width: 268px; height: 214px; }
    .blob-right { right: -8px; bottom: -20px; width: 210px; height: 520px; }
    .header {
      position: relative;
      z-index: 1;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 26px 28px 4px 26px;
    }
    .who { display: flex; align-items: center; gap: 16px; min-width: 0; }
    .avatar-ring {
      width: 132px;
      height: 132px;
      flex: none;
      border-radius: 50%;
      padding: 5px;
      border: 1.5px solid #c5ddd8;
      background: #fff;
    }
    .avatar-ring img, .avatar-fallback {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      height: 100%;
      border-radius: 50%;
      object-fit: cover;
      object-position: center 15%;
    }
    .avatar-fallback { background: #e7eef0; color: #1d2744; font-size: 42px; font-weight: 700; }
    .identity { text-align: center; min-width: 0; max-width: 280px; }
    .name { margin: 0; font-size: 32px; font-weight: 700; line-height: 1.25; color: #1d2744; }
    .role { margin: 2px 0 0; font-size: 15px; font-weight: 500; line-height: 1.6; color: #8b939e; }
    .logo {
      width: 78px;
      height: 78px;
      flex: none;
      object-fit: cover;
      border-radius: 10px;
      background: #000;
      position: relative;
      z-index: 2;
      box-shadow: 0 0 0 4px #fff;
    }
    .columns {
      position: relative;
      z-index: 1;
      display: grid;
      grid-template-columns: 1.28fr 0.86fr;
      direction: rtl;
      gap: 26px;
      padding: 22px 34px 36px 30px;
      align-items: start;
    }
    .col-main, .col-side { direction: rtl; min-width: 0; }
    .section { margin: 0 0 18px; break-inside: avoid; }
    .section:last-child { margin-bottom: 0; }
    h2 {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      gap: 7px;
      margin: 0 0 8px;
      font-size: 15.5px;
      font-weight: 700;
      color: #1a1a1a;
      line-height: 1.3;
    }
    h2 svg { flex: none; color: #7d8f8c; }
    .prose, .note {
      margin: 0;
      font-size: 12.2px;
      line-height: 1.95;
      color: #3e4a58;
      text-align: justify;
    }
    .edu-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 18px; }
    .entry { margin: 0 0 12px; }
    .entry:last-child { margin-bottom: 0; }
    .entry h3 { margin: 0; font-size: 13px; font-weight: 700; color: #1a1a1a; line-height: 1.5; }
    .dot {
      display: inline-block;
      width: 6px;
      height: 6px;
      margin-left: 6px;
      border-radius: 50%;
      background: #9aa3ab;
      vertical-align: middle;
      position: relative;
      top: -1px;
    }
    .entry .meta, .entry .when {
      margin: 1px 0 0;
      padding-right: 14px;
      font-size: 11.5px;
      line-height: 1.55;
      color: #66717c;
    }
    .entry .when { color: #8b939e; }
    .info-list { list-style: none; margin: 0; padding: 0; }
    .info-list li {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      gap: 8px;
      margin: 0 0 7px;
      font-size: 12.4px;
      line-height: 1.4;
      color: #3a4654;
    }
    .info-list svg { flex: none; color: #6f8f88; }
    .info-list .info-label { color: #8b939e; }
    .info-list .info-value { color: #3a4654; }
    .info-list .info-value:empty { display: none; }
    .info-list .ltr { direction: ltr; unicode-bidi: isolate; }
    .skill { margin: 0 0 8px; }
    .skill-name { margin: 0 0 3px; font-size: 12px; line-height: 1.35; color: #3a4654; text-align: right; }
    .bar {
      height: 7px;
      background: #e6e6e6;
      border-radius: 1px;
      overflow: hidden;
      display: flex;
      direction: ltr;
      justify-content: flex-end;
    }
    .bar span { display: block; height: 100%; flex: none; background: #17884a; }
    @media (max-width: 760px) {
      .columns { grid-template-columns: 1fr; padding: 16px; }
      .header { padding: 18px 16px 0; }
      .name { font-size: 26px; }
      .avatar-ring { width: 96px; height: 96px; }
      .logo { width: 64px; height: 64px; }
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
        grid-template-columns: 1.28fr 0.86fr !important;
        direction: rtl;
      }
      .header { padding: 26px 28px 4px 26px; }
      .name { font-size: 32px; }
      .avatar-ring { width: 132px; height: 132px; }
      .logo { width: 78px; height: 78px; }
      @page { size: A4; margin: 12mm; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <p>خروجی از اطلاعات پروفایل است. اگر فیلدی پر نشده باشد همان‌جا خالی می‌ماند. برای ذخیرهٔ PDF از چاپ استفاده کنید.</p>
    <div class="toolbar-actions">
      <a href="<?= $back ?>">بازگشت</a>
      <?php if ($is_self) : ?>
        <a href="<?= $edit ?>">ویرایش پروفایل</a>
      <?php endif; ?>
      <button type="button" id="resume-print">چاپ یا ذخیره PDF</button>
    </div>
  </div>

  <article class="sheet">
    <svg class="blob blob-tl" viewBox="0 0 320 260" aria-hidden="true">
      <path fill="#8ed3c9" d="M0 0h236c-8 26 22 48 4 86-16 34 18 52-6 92-26 42-84 28-124 58-22 16-52 10-74 24C20 236 0 196 0 150V0z"/>
    </svg>
    <svg class="blob blob-right" viewBox="0 0 210 740" aria-hidden="true">
      <path fill="#b9d4f6" d="M210 40c-70 18-36 78-78 118-46 44 10 86-34 132-48 50 16 98-28 148-40 46 6 90-36 132-28 28-8 62-40 78v72H210V40z"/>
    </svg>

    <header class="header">
      <div class="who">
        <div class="avatar-ring">
          <?php if ($model['photo'] !== '') : ?>
            <img src="<?= casting_e($model['photo']) ?>" alt="">
          <?php else : ?>
            <div class="avatar-fallback"><?= casting_e($model['initial']) ?></div>
          <?php endif; ?>
        </div>
        <div class="identity">
          <h1 class="name"><?= casting_e($model['name']) ?></h1>
          <?php if ($model['role'] !== '') : ?>
            <p class="role"><?= casting_e($model['role']) ?></p>
          <?php endif; ?>
        </div>
      </div>
      <img class="logo" src="<?= $logo ?>" alt="هفت‌رخ">
    </header>

    <div class="columns">
      <div class="col-main">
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

        <?php if (!empty($model['show_skills'])) : ?>
        <section class="section">
          <?php casting_resume_heading('مهارت‌ها', 'skill'); ?>
          <?php foreach ($model['skills'] as $skill) : ?>
            <div class="skill">
              <div class="skill-name"><?= casting_e($skill['label']) ?></div>
              <div class="bar"><span style="width:<?= (int) $skill['width'] ?>%"></span></div>
            </div>
          <?php endforeach; ?>
        </section>
        <?php endif; ?>
      </div>
    </div>
  </article>
  <script>
    document.getElementById('resume-print').addEventListener('click', function () {
      var go = function () { window.print(); };
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(go);
      } else {
        go();
      }
    });
  </script>
</body>
</html>
    <?php
}
