<?php
/**
 * DGB_Email — All email sending logic v2
 * - Multilingual (ka/en/ru)
 * - ICS calendar attachment (file-based, auto-cleanup)
 * - Custom from address
 * - Editable templates with reset
 * - Google Maps link in address
 */
class DGB_Email {

    // ── Option keys ──────────────────────────────────────────────────────────
    const OPT_FROM_EMAIL   = 'dgb_from_email';
    const OPT_FROM_NAME    = 'dgb_from_name';
    const OPT_TPL_PREFIX   = 'dgb_tpl_';   // + lang + _ + type
    const ICS_DIR_OPTION   = 'dgb_ics_dir';

    // ── Get from address ─────────────────────────────────────────────────────
    public static function get_from(){
        return [
            'email' => get_option(self::OPT_FROM_EMAIL, get_option('admin_email')),
            'name'  => get_option(self::OPT_FROM_NAME,  get_bloginfo('name')),
        ];
    }

    // ── Get admin recipients ─────────────────────────────────────────────────
    public static function get_admin_recipients(){
        $list    = get_option('dgb_email_recipients','');
        $enabled = get_option('dgb_email_recipients_enabled',[]);
        $admin   = get_option('admin_email');
        $recipients = [];
        if(get_option('dgb_email_admin_enabled',1)) $recipients[] = $admin;
        if($list){
            $emails = array_map('trim', explode(',', $list));
            foreach($emails as $i=>$em){
                if(is_email($em) && !empty($enabled[$i])) $recipients[] = $em;
            }
        }
        return array_unique(array_filter($recipients));
    }

    // ── Format date ──────────────────────────────────────────────────────────
    private static function fmt_date($d){
        $p = explode('-',$d);
        return count($p)===3 ? $p[2].'.'.$p[1].'.'.$p[0] : $d;
    }

    // ── Google Maps URL ──────────────────────────────────────────────────────
    private static function maps_url(){
        // Use saved place URL if set (most accurate)
        $place_url = get_option('dgb_maps_place_url','');
        if($place_url) return $place_url;
        $lat  = get_option('dg_map_lat', get_theme_mod('dg_map_lat','41.7213839'));
        $lng  = get_option('dg_map_lng', get_theme_mod('dg_map_lng','44.7806208'));
        $addr = get_option('dgb_clinic_address', get_theme_mod('dg_address','V.Bochorishvili 24, Tbilisi'));
        if($lat && $lng) return "https://www.google.com/maps?q={$lat},{$lng}";
        return "https://www.google.com/maps/search/".rawurlencode($addr);
    }

    // ── ICS file generation ──────────────────────────────────────────────────
    public static function build_ics($booking){
        $addr   = get_option('dgb_clinic_address', get_theme_mod('dg_address','V.Bochorishvili 24, Tbilisi'));
        $date   = $booking['date'] ?? '';
        $time   = $booking['time'] ?? '00:00';
        $dp     = explode('-',$date);
        $tp     = explode(':',$time);
        if(count($dp)!==3||count($tp)<2) return '';

        $tz = function_exists('wp_timezone_string') ? wp_timezone_string() : get_option('timezone_string');
        $offset = (float) get_option('gmt_offset', 0);
        $dt_start_obj = null;

        if($tz){
            try {
                $dt_start_obj = new DateTime("{$date} {$time}", new DateTimeZone($tz));
            } catch (Exception $e) {
                $dt_start_obj = null;
            }
        }

        if(!$dt_start_obj){
            try {
                $dt_start_obj = new DateTime("{$date} {$time}", new DateTimeZone('UTC'));
                if($offset !== 0){
                    $dt_start_obj->modify(sprintf('%+d hours', -$offset));
                }
            } catch (Exception $e) {
                return '';
            }
        }

        $dt_end_obj = clone $dt_start_obj;
        $dt_end_obj->modify('+1 hour');

        // Keep in local timezone for ICS (subtract 4 hours from UTC equivalent)
        $dt_start = $dt_start_obj->format('Ymd\THis');
        $dt_end   = $dt_end_obj->format('Ymd\THis');
        $dt_stamp = (new DateTime('now', new DateTimeZone('UTC')))->format('Ymd\THis').'Z';
        $uid      = 'dgb-'.($booking['id']??rand()).'-'.time().'@dentogroup.ge';
        $esc = function($s){
            return str_replace([',',';',"\n"],['\\,','\\;','\\n'],$s ?? '');
        };

        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\nPRODID:-//DentoGroup//Booking//KA\r\n"
             . "BEGIN:VTIMEZONE\r\nTZID:Asia/Tbilisi\r\nBEGIN:STANDARD\r\nDTSTART:20260101T000000\r\nTZOFFSETFROM:+0400\r\nTZOFFSETTO:+0400\r\nTZNAME:GET\r\nEND:STANDARD\r\nEND:VTIMEZONE\r\n"
             . "BEGIN:VEVENT\r\n"
             . "UID:{$uid}\r\n"
             . "SEQUENCE:0\r\n"
             . "DTSTAMP:{$dt_stamp}\r\n"
             . "DTSTART;TZID=Asia/Tbilisi:{$dt_start}\r\n"
             . "DTEND;TZID=Asia/Tbilisi:{$dt_end}\r\n"
             . "SUMMARY:".$esc('DentoGroup — '.($booking['service']??'ვიზიტი'))."\r\n"
             . "DESCRIPTION:".$esc(($booking['patient_name']??'')."\nსერვისი: ".($booking['service']??'')."\nექიმი: ".($booking['doctor']??''))."\r\n"
             . "LOCATION:".$esc($addr)."\r\n"
             . "STATUS:CONFIRMED\r\n"
             . "BEGIN:VALARM\r\nTRIGGER:-PT1H\r\nACTION:DISPLAY\r\nDESCRIPTION:DentoGroup ვიზიტი 1 საათში\r\nEND:VALARM\r\n"
             . "END:VEVENT\r\nEND:VCALENDAR\r\n";
    }

    /**
     * Save ICS to upload dir, return URL + path
     * File auto-deleted after appointment date via cron
     */
    public static function save_ics_file($booking){
        $ics = self::build_ics($booking);
        if(!$ics) return null;

        $upload   = wp_upload_dir();
        $dir      = trailingslashit($upload['basedir']).'dgb-ics/';
        $base_url = trailingslashit($upload['baseurl']).'dgb-ics/';

        if(!file_exists($dir)) wp_mkdir_p($dir);

        // .htaccess: allow ICS to be served directly without PHP
        $htaccess = $dir.'.htaccess';
        if(!file_exists($htaccess)){
            file_put_contents($htaccess,
                "Options -Indexes\n".
                "<FilesMatch \"\\.ics$\">\n".
                "  Header set Content-Type \"text/calendar; charset=utf-8\"\n".
                "  Header set Content-Disposition \"attachment; filename=dentogroup-appointment.ics\"\n".
                "</FilesMatch>\n"
            );
        }

        // Stable filename by booking ID — overwrites on re-confirm
        $bid      = (int)($booking['id'] ?? 0);
        $filename = $bid > 0
            ? "appointment-{$bid}.ics"
            : "appointment-".substr(md5(serialize($booking)),0,12).".ics";

        $filepath = $dir.$filename;
        file_put_contents($filepath, $ics);

        return [
            'url'  => $base_url.$filename, // Direct static file — works on iOS/Android
            'path' => $filepath,
            'date' => $booking['date'] ?? '',
        ];
    }

    // Cron: cleanup expired ICS files
    public static function cleanup_ics(){
        $upload = wp_upload_dir();
        $dir    = $upload['basedir'].'/dgb-ics/';
        if(!is_dir($dir)) return;
        $today = strtotime(current_time('Y-m-d'));
        foreach(glob($dir.'*.ics') as $file){
            // Parse date from ICS DTSTART
            $content = file_get_contents($file);
            preg_match('/DTSTART:(\d{4})(\d{2})(\d{2})/',$content,$m);
            if($m){
                $file_date = mktime(0,0,0,(int)$m[2],(int)$m[3],(int)$m[1]);
                if($file_date < $today) @unlink($file);
            }
        }
    }

    // ── Default templates ────────────────────────────────────────────────────
    public static function get_default_template($lang, $type){
        $addr    = '{{addr}}';
        $maps    = '{{maps_url}}';
        $ics     = '{{ics_url}}';
        $phone   = '{{clinic_phone}}';

        $defaults = [
            'confirmed' => [
                'ka' => [
                    'subject' => 'DentoGroup — ვიზიტი დადასტურებულია ✅',
                    'body'    => '<h2 style="color:#1a6fa8">გამარჯობა, {{name}}! 👋</h2>
<p>თქვენი ვიზიტი <strong>დადასტურებულია</strong>.</p>
<table style="width:100%;max-width:500px;border-collapse:collapse;margin:20px 0">
  <tr><td style="padding:10px;background:#f0f7ff;border-radius:6px 6px 0 0;color:#666;font-size:13px">📅 თარიღი</td><td style="padding:10px;background:#f0f7ff;border-radius:6px 6px 0 0;font-weight:600">{{date}}</td></tr>
  <tr><td style="padding:10px;color:#666;font-size:13px">⏰ დრო</td><td style="padding:10px;font-weight:600">{{time}}</td></tr>
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">🦷 სერვისი</td><td style="padding:10px;background:#f0f7ff">{{service}}</td></tr>
  <tr><td style="padding:10px;color:#666;font-size:13px">👨‍⚕️ ექიმი</td><td style="padding:10px">{{doctor}}</td></tr>
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">📍 მისამართი</td><td style="padding:10px;background:#f0f7ff"><a href="'.$maps.'" style="color:#1a6fa8">{{addr}}</a></td></tr>
</table>
<p style="margin-top:20px">
  <a href="'.$ics.'" style="display:inline-block;background:#1a6fa8;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;margin-right:8px">📅 კალენდარში დამატება</a>
  <a href="mailto:'.$phone.'" style="display:inline-block;background:#2aab7e;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none">✉ გვიპასუხე</a>
</p>
<p style="color:#aaa;font-size:12px;margin-top:24px">DentoGroup | {{addr}} | {{clinic_phone}}</p>',
                ],
                'en' => [
                    'subject' => 'DentoGroup — Appointment Confirmed ✅',
                    'body'    => '<h2 style="color:#1a6fa8">Hello, {{name}}! 👋</h2>
<p>Your appointment has been <strong>confirmed</strong>.</p>
<table style="width:100%;max-width:500px;border-collapse:collapse;margin:20px 0">
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">📅 Date</td><td style="padding:10px;background:#f0f7ff;font-weight:600">{{date}}</td></tr>
  <tr><td style="padding:10px;color:#666;font-size:13px">⏰ Time</td><td style="padding:10px;font-weight:600">{{time}}</td></tr>
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">🦷 Service</td><td style="padding:10px;background:#f0f7ff">{{service}}</td></tr>
  <tr><td style="padding:10px;color:#666;font-size:13px">👨‍⚕️ Doctor</td><td style="padding:10px">{{doctor}}</td></tr>
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">📍 Address</td><td style="padding:10px;background:#f0f7ff"><a href="'.$maps.'" style="color:#1a6fa8">{{addr}}</a></td></tr>
</table>
<p><a href="'.$ics.'" style="display:inline-block;background:#1a6fa8;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;margin-right:8px">📅 Add to Calendar</a>
<a href="mailto:'.$phone.'" style="display:inline-block;background:#2aab7e;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none">✉ Reply</a></p>
<p style="color:#aaa;font-size:12px;margin-top:24px">DentoGroup | {{addr}} | {{clinic_phone}}</p>',
                ],
                'ru' => [
                    'subject' => 'DentoGroup — Запись подтверждена ✅',
                    'body'    => '<h2 style="color:#1a6fa8">Здравствуйте, {{name}}! 👋</h2>
<p>Ваша запись <strong>подтверждена</strong>.</p>
<table style="width:100%;max-width:500px;border-collapse:collapse;margin:20px 0">
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">📅 Дата</td><td style="padding:10px;background:#f0f7ff;font-weight:600">{{date}}</td></tr>
  <tr><td style="padding:10px;color:#666;font-size:13px">⏰ Время</td><td style="padding:10px;font-weight:600">{{time}}</td></tr>
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">🦷 Услуга</td><td style="padding:10px;background:#f0f7ff">{{service}}</td></tr>
  <tr><td style="padding:10px;color:#666;font-size:13px">👨‍⚕️ Врач</td><td style="padding:10px">{{doctor}}</td></tr>
  <tr><td style="padding:10px;background:#f0f7ff;color:#666;font-size:13px">📍 Адрес</td><td style="padding:10px;background:#f0f7ff"><a href="'.$maps.'" style="color:#1a6fa8">{{addr}}</a></td></tr>
</table>
<p><a href="'.$ics.'" style="display:inline-block;background:#1a6fa8;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;margin-right:8px">📅 Добавить в календарь</a>
<a href="mailto:'.$phone.'" style="display:inline-block;background:#2aab7e;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none">✉ Ответить</a></p>
<p style="color:#aaa;font-size:12px;margin-top:24px">DentoGroup | {{addr}} | {{clinic_phone}}</p>',
                ],
            ],
            'reminder' => [
                'ka' => [
                    'subject' => 'DentoGroup — შეხსენება: 1 საათში ⏰',
                    'body'    => '<h2 style="color:#d97706">⏰ შეხსენება</h2><p>გამარჯობა, <strong>{{name}}</strong>!</p><p>1 საათში გაქვთ ვიზიტი DentoGroup-ში:</p><p style="font-size:18px;font-weight:600">📅 {{date}} — {{time}}</p><p>📍 <a href="{{maps_url}}" style="color:#1a6fa8">{{addr}}</a></p><p style="color:#aaa;font-size:12px">DentoGroup | {{clinic_phone}}</p>',
                ],
                'en' => [
                    'subject' => 'DentoGroup — Reminder: 1 hour ⏰',
                    'body'    => '<h2 style="color:#d97706">⏰ Reminder</h2><p>Hello, <strong>{{name}}</strong>!</p><p>Your appointment is in 1 hour:</p><p style="font-size:18px;font-weight:600">📅 {{date}} — {{time}}</p><p>📍 <a href="{{maps_url}}" style="color:#1a6fa8">{{addr}}</a></p><p style="color:#aaa;font-size:12px">DentoGroup | {{clinic_phone}}</p>',
                ],
                'ru' => [
                    'subject' => 'DentoGroup — Напоминание: 1 час ⏰',
                    'body'    => '<h2 style="color:#d97706">⏰ Напоминание</h2><p>Здравствуйте, <strong>{{name}}</strong>!</p><p>Ваш визит через 1 час:</p><p style="font-size:18px;font-weight:600">📅 {{date}} — {{time}}</p><p>📍 <a href="{{maps_url}}" style="color:#1a6fa8">{{addr}}</a></p><p style="color:#aaa;font-size:12px">DentoGroup | {{clinic_phone}}</p>',
                ],
            ],
            'admin_new' => [
                'ka' => [
                    'subject' => '📋 ახალი ჩაწერა — {{name}}',
                    'body'    => '<h2>📋 ახალი ჩაწერა</h2><table style="border-collapse:collapse;font-size:13px"><tr><td style="padding:6px 12px;color:#666">პაციენტი:</td><td style="padding:6px 12px"><strong>{{name}}</strong></td></tr><tr><td style="padding:6px 12px;color:#666">ტელეფონი:</td><td style="padding:6px 12px">{{phone}}</td></tr><tr><td style="padding:6px 12px;color:#666">ელ-ფოსტა:</td><td style="padding:6px 12px">{{email}}</td></tr><tr><td style="padding:6px 12px;color:#666">სერვისი:</td><td style="padding:6px 12px">{{service}}</td></tr><tr><td style="padding:6px 12px;color:#666">ექიმი:</td><td style="padding:6px 12px">{{doctor}}</td></tr><tr><td style="padding:6px 12px;color:#666">თარიღი/დრო:</td><td style="padding:6px 12px"><strong>{{date}} — {{time}}</strong></td></tr></table><p style="margin-top:16px"><a href="{{admin_url}}" style="background:#1a6fa8;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none">Admin Panel-ში ნახვა</a></p>',
                ],
            ],
        ];
        return $defaults[$type][$lang] ?? $defaults[$type]['ka'] ?? ['subject'=>'','body'=>''];
    }

    // ── Get template (custom or default) ─────────────────────────────────────
    private static function get_template($lang, $type){
        $key     = self::OPT_TPL_PREFIX.$lang.'_'.$type;
        $subject = get_option($key.'_subject','');
        $body    = get_option($key.'_body','');
        if($subject && $body) return ['subject'=>$subject,'body'=>$body];
        return self::get_default_template($lang, $type);
    }

    // ── Replace placeholders ─────────────────────────────────────────────────
    private static function replace($tpl_str, $booking, $ics_url=''){
        $addr         = get_option('dgb_clinic_address', get_theme_mod('dg_address','V.Bochorishvili 24, Tbilisi'));
        $clinic_phone = get_option('dgb_clinic_phone', get_theme_mod('dg_phone','+995 599 20 33 55'));
        $maps_url     = self::maps_url();
        $date_fmt     = self::fmt_date($booking['date']??'');
        return str_replace(
            ['{{name}}','{{phone}}','{{email}}','{{service}}','{{doctor}}','{{date}}','{{time}}','{{note}}','{{addr}}','{{maps_url}}','{{ics_url}}','{{clinic_phone}}','{{admin_url}}'],
            [
                esc_html($booking['patient_name']??''),
                esc_html($booking['phone']??''),
                esc_html($booking['email']??''),
                esc_html($booking['service']??''),
                esc_html($booking['doctor']??''),
                esc_html($date_fmt),
                esc_html($booking['time']??''),
                esc_html($booking['note']??''),
                esc_html($addr),
                esc_url($maps_url),
                esc_url($ics_url),
                esc_html($clinic_phone),
                esc_url(admin_url('admin.php?page=dgb-dashboard')),
            ],
            $tpl_str
        );
    }

    // ── Core send ─────────────────────────────────────────────────────────────
    private static function send($to, $subject, $html_body, $attachments=[]){
        $from = self::get_from();
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: '.esc_html($from['name']).' <'.sanitize_email($from['email']).'>',
        ];
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head>'
              . '<body style="font-family:Arial,sans-serif;color:#222;max-width:600px;margin:0 auto;padding:20px">'
              . $html_body
              . '</body></html>';
        return wp_mail($to, $subject, $html, $headers, $attachments);
    }

    // ── Send confirmation to patient ──────────────────────────────────────────
    public static function send_confirmation($booking){
        if(empty($booking['email'])||!is_email($booking['email'])) return false;
        $lang = $booking['lang']??'ka';
        $tpl  = self::get_template($lang,'confirmed');

        // Generate ICS file (static URL) + REST API fallback URL
        $ics_data  = self::save_ics_file($booking);
        $bid       = (int)($booking['id']??0);
        $api_token = $bid > 0 ? substr(md5($bid.wp_salt('auth')),0,12) : '';
        $api_ics   = $bid > 0 ? rest_url("dcb/v1/ics/{$bid}?t={$api_token}") : '';

        // Prefer static file URL; fall back to REST API URL
        $ics_url   = ($ics_data && !empty($ics_data['url'])) ? $ics_data['url'] : $api_ics;

        $subject = self::replace($tpl['subject'], $booking, $ics_url);
        $body    = self::replace($tpl['body'],    $booking, $ics_url);

        // Also attach ICS file directly (works on iOS/Android/Outlook)
        $attachments = [];
        if($ics_data && file_exists($ics_data['path'])){
            $attachments[] = $ics_data['path'];
        }

        return self::send($booking['email'], $subject, $body, $attachments);
    }

    // ── Send reminder ─────────────────────────────────────────────────────────
    public static function send_reminder($booking){
        if(empty($booking['email'])||!is_email($booking['email'])) return false;
        $lang    = $booking['lang']??'ka';
        $tpl     = self::get_template($lang,'reminder');
        $subject = self::replace($tpl['subject'], $booking);
        $body    = self::replace($tpl['body'],    $booking);
        return self::send($booking['email'], $subject, $body);
    }

    // ── Notify admin of new booking ───────────────────────────────────────────
    public static function send_admin_new($booking){
        $recipients = self::get_admin_recipients();
        if(empty($recipients)) return;
        $tpl     = self::get_template('ka','admin_new');
        $subject = self::replace($tpl['subject'], $booking);
        $body    = self::replace($tpl['body'],    $booking);
        foreach($recipients as $to) self::send($to, $subject, $body);
    }
}

// Cron cleanup hook
add_action('dgb_cleanup_ics', [ 'DGB_Email', 'cleanup_ics' ]);
