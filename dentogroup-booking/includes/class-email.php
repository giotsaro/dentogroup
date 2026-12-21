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
        // Saved by the settings page as [['email'=>..., 'enabled'=>0|1], ...]
        $extra   = get_option('dgb_extra_emails',[]);
        $admin   = get_option('admin_email');
        $recipients = [];
        if(get_option('dgb_email_admin_enabled',1)) $recipients[] = $admin;
        if(is_array($extra)){
            foreach($extra as $row){
                $em = $row['email'] ?? '';
                if(is_email($em) && !empty($row['enabled'])) $recipients[] = $em;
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
        // Stable UID: opening the file twice updates the same event, no duplicate
        $uid      = !empty($booking['id']) ? 'dgb-'.(int)$booking['id'].'@dentogroup.ge' : 'dgb-'.wp_generate_uuid4().'@dentogroup.ge';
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
     * Signed token for the public ICS link (REST route dcb/v1/ics/{id}).
     */
    public static function ics_token($booking_id){
        return hash_hmac('sha256', 'dgb-ics-'.(int)$booking_id, wp_salt('auth'));
    }

    /**
     * Write the ICS to a private temp file for the email attachment.
     * The caller deletes it after sending. Nothing is stored in uploads,
     * so patient data is never reachable by a guessable public URL.
     */
    private static function temp_ics_file($booking){
        $ics = self::build_ics($booking);
        if(!$ics) return null;
        $tmp = wp_tempnam('dentogroup-appointment');
        if(!$tmp) return null;
        $path = $tmp.'.ics';
        if(!@rename($tmp, $path)) $path = $tmp;
        if(file_put_contents($path, $ics) === false){ @unlink($path); return null; }
        return $path;
    }

    // Cron: remove the old public ICS folder that earlier versions created
    // in uploads (it held patient names under guessable file names).
    public static function cleanup_ics(){
        $upload = wp_upload_dir();
        $dir    = trailingslashit($upload['basedir']).'dgb-ics/';
        if(!is_dir($dir)) return;
        foreach((array)glob($dir.'*') as $file){
            if(is_file($file)) @unlink($file);
        }
        foreach(['.htaccess'] as $hidden){
            if(file_exists($dir.$hidden)) @unlink($dir.$hidden);
        }
        @rmdir($dir);
    }

    // ── Default templates ────────────────────────────────────────────────────
    // Bodies hold only the message content. The branded frame (logo header,
    // footer with address/phone) is added by send(), so custom templates saved
    // in the editor get the same look.
    public static function get_default_template($lang, $type){
        $btn  = 'display:inline-block;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;margin:0 8px 8px 0';
        $blue = $btn.';background:#1a6fa8;color:#ffffff';
        $grn  = $btn.';background:#2aab7e;color:#ffffff';
        $lt   = $btn.';background:#f0f7ff;color:#1a6fa8';
        $lbl  = 'padding:10px 14px;color:#6b7a8d;font-size:13px;white-space:nowrap;border-bottom:1px solid #e6eef6';
        $val  = 'padding:10px 14px;color:#1a2332;font-size:14px;font-weight:600;border-bottom:1px solid #e6eef6';
        $tbl  = 'width:100%;border-collapse:collapse;background:#f0f7ff;border-radius:10px;margin:20px 0';
        $h    = 'margin:0 0 12px;font-size:22px;color:#1a2332';
        $p    = 'margin:0 0 12px;font-size:15px;line-height:1.6;color:#1a2332';

        $row = function($label, $value) use ($lbl, $val){
            return '<tr><td style="'.$lbl.'">'.$label.'</td><td style="'.$val.'">'.$value.'</td></tr>';
        };

        $L = [
            'ka' => ['hi'=>'გამარჯობა','date'=>'თარიღი','time'=>'დრო','service'=>'სერვისი','doctor'=>'ექიმი','addr'=>'მისამართი',
                     'conf_subj'=>'DentoGroup — თქვენი ვიზიტი დადასტურებულია','conf_txt'=>'თქვენი ვიზიტი <strong>დადასტურებულია</strong>. გელოდებით!',
                     'cal'=>'კალენდარში დამატება (iPhone / Outlook)','gcal'=>'Google Calendar','map'=>'რუკაზე ნახვა','call'=>'დარეკვა',
                     'change'=>'თუ ვერ მოდიხართ ან დროის შეცვლა გსურთ, გთხოვთ, დაგვირეკოთ: ',
                     'rem_subj'=>'DentoGroup — შეხსენება: ვიზიტი 1 საათში','rem_txt'=>'შეგახსენებთ, რომ <strong>1 საათში</strong> გაქვთ ვიზიტი DentoGroup-ში.'],
            'en' => ['hi'=>'Hello','date'=>'Date','time'=>'Time','service'=>'Service','doctor'=>'Doctor','addr'=>'Address',
                     'conf_subj'=>'DentoGroup — Your appointment is confirmed','conf_txt'=>'Your appointment is <strong>confirmed</strong>. We look forward to seeing you!',
                     'cal'=>'Add to calendar (iPhone / Outlook)','gcal'=>'Google Calendar','map'=>'View on map','call'=>'Call us',
                     'change'=>'If you can\'t make it or need to reschedule, please call us: ',
                     'rem_subj'=>'DentoGroup — Reminder: your appointment is in 1 hour','rem_txt'=>'This is a reminder that your appointment at DentoGroup is <strong>in 1 hour</strong>.'],
            'ru' => ['hi'=>'Здравствуйте','date'=>'Дата','time'=>'Время','service'=>'Услуга','doctor'=>'Врач','addr'=>'Адрес',
                     'conf_subj'=>'DentoGroup — Ваша запись подтверждена','conf_txt'=>'Ваша запись <strong>подтверждена</strong>. Ждём вас!',
                     'cal'=>'Добавить в календарь (iPhone / Outlook)','gcal'=>'Google Calendar','map'=>'Открыть карту','call'=>'Позвонить',
                     'change'=>'Если вы не сможете прийти или хотите изменить время, позвоните нам: ',
                     'rem_subj'=>'DentoGroup — Напоминание: визит через 1 час','rem_txt'=>'Напоминаем, что ваш визит в DentoGroup <strong>через 1 час</strong>.'],
        ];

        if($type === 'admin_new'){
            return [
                'subject' => 'ახალი ჩაწერა — {{name}}, {{date}} {{time}}',
                'body'    => '<h1 style="'.$h.'">📋 ახალი ჩაწერა საიტიდან</h1>'
                    .'<p style="'.$p.'">ჩაწერა ელოდება დადასტურებას.</p>'
                    .'<table style="'.$tbl.'">'
                    .$row('პაციენტი','{{name}}')
                    .$row('ტელეფონი','<a href="{{phone_tel}}" style="color:#1a6fa8;text-decoration:none">{{phone}}</a>')
                    .$row('ელ-ფოსტა','{{email}}')
                    .$row('სერვისი','{{service}}')
                    .$row('ექიმი','{{doctor}}')
                    .$row('თარიღი / დრო','{{date}} — {{time}}')
                    .$row('ენა','{{lang}}')
                    .$row('შენიშვნა','{{note}}')
                    .'</table>'
                    .'<p style="margin:0"><a href="{{admin_url}}" style="'.$blue.'">ადმინ პანელში გახსნა</a>'
                    .'<a href="{{phone_tel}}" style="'.$grn.'">პაციენტთან დარეკვა</a></p>',
            ];
        }

        $t = $L[$lang] ?? $L['ka'];
        $details = '<table style="'.$tbl.'">'
            .$row('📅 '.$t['date'],'{{date}}')
            .$row('⏰ '.$t['time'],'{{time}}')
            .$row('🦷 '.$t['service'],'{{service}}')
            .$row('👨‍⚕️ '.$t['doctor'],'{{doctor}}')
            .$row('📍 '.$t['addr'],'<a href="{{maps_url}}" style="color:#1a6fa8;text-decoration:none">{{addr}}</a>')
            .'</table>';

        if($type === 'reminder'){
            return [
                'subject' => $t['rem_subj'],
                'body'    => '<h1 style="'.$h.'">⏰ '.$t['hi'].', {{first_name}}!</h1>'
                    .'<p style="'.$p.'">'.$t['rem_txt'].'</p>'
                    .$details
                    .'<p style="margin:0"><a href="{{maps_url}}" style="'.$blue.'">📍 '.$t['map'].'</a>'
                    .'<a href="{{clinic_tel}}" style="'.$grn.'">📞 '.$t['call'].'</a></p>',
            ];
        }

        // confirmed (default)
        return [
            'subject' => $t['conf_subj'],
            'body'    => '<h1 style="'.$h.'">'.$t['hi'].', {{first_name}}! 👋</h1>'
                .'<p style="'.$p.'">'.$t['conf_txt'].'</p>'
                .$details
                .'<p style="margin:0"><a href="{{ics_url}}" style="'.$blue.'">📅 '.$t['cal'].'</a>'
                .'<a href="{{gcal_url}}" style="'.$lt.'">📅 '.$t['gcal'].'</a>'
                .'<a href="{{clinic_tel}}" style="'.$grn.'">📞 '.$t['call'].'</a></p>'
                .'<p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#6b7a8d">'.$t['change']
                .'<a href="{{clinic_tel}}" style="color:#1a6fa8;text-decoration:none">{{clinic_phone}}</a></p>',
        ];
    }

    // ── Get template (custom or default) ─────────────────────────────────────
    private static function get_template($lang, $type){
        $key     = self::OPT_TPL_PREFIX.$lang.'_'.$type;
        $subject = get_option($key.'_subject','');
        $body    = get_option($key.'_body','');
        if($subject && $body) return ['subject'=>$subject,'body'=>$body];
        return self::get_default_template($lang, $type);
    }

    private static function clinic_phone(){
        return get_option('dgb_clinic_phone', get_theme_mod('dg_phone','+995 599 20 33 55'));
    }

    private static function clinic_address(){
        return get_option('dgb_clinic_address', get_theme_mod('dg_address','V.Bochorishvili 24, Tbilisi'));
    }

    // Google Calendar "add event" link (Android / Gmail users)
    private static function gcal_url($booking){
        $date = $booking['date'] ?? ''; $time = $booking['time'] ?? '';
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) || !preg_match('/^\d{1,2}:\d{2}/',$time)) return '';
        try { $start = new DateTime("{$date} {$time}", wp_timezone()); } catch (Exception $e) { return ''; }
        $end = (clone $start)->modify('+1 hour');
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action'   => 'TEMPLATE',
            'text'     => 'DentoGroup — '.(($booking['service']??'') ?: 'ვიზიტი'),
            'ctz'      => wp_timezone_string(),
            'location' => self::clinic_address(),
            'details'  => trim(($booking['service']??'')."\n".($booking['doctor']??'')),
        ], '', '&', PHP_QUERY_RFC3986)
            .'&dates='.$start->format('Ymd\THis').'/'.$end->format('Ymd\THis');
    }

    // "ნინო გელაშვილი" → "ნინო" (patient emails greet by first name)
    private static function first_name($full){
        $parts = preg_split('/\s+/u', trim((string)$full));
        return $parts[0] ?? '';
    }

    // "+995 599 20 33 55" → "tel:+995599203355"
    private static function tel($phone){
        $digits = preg_replace('/[^\d+]/', '', (string)$phone);
        return $digits ? 'tel:'.$digits : '';
    }

    // ── Replace placeholders ─────────────────────────────────────────────────
    // $html=false for the subject line: plain text, no HTML entities.
    private static function replace($tpl_str, $booking, $ics_url='', $html=true){
        $e = $html ? 'esc_html' : function($s){ return trim(preg_replace('/[\r\n]+/', ' ', wp_strip_all_tags((string)$s))); };
        $u = $html ? 'esc_url'  : function($s){ return (string)$s; };
        $clinic_phone = self::clinic_phone();
        $langs = ['ka'=>'ქართული','en'=>'English','ru'=>'Русский'];
        $map = [
            '{{name}}'         => $e($booking['patient_name']??''),
            '{{first_name}}'   => $e(self::first_name($booking['patient_name']??'')),
            '{{phone}}'        => $e($booking['phone']??''),
            '{{phone_tel}}'    => $u(self::tel($booking['phone']??''), ['tel']),
            '{{email}}'        => $e(($booking['email']??'') ?: '—'),
            '{{service}}'      => $e(($booking['service']??'') ?: '—'),
            '{{doctor}}'       => $e(($booking['doctor']??'') ?: '—'),
            '{{date}}'         => $e(self::fmt_date($booking['date']??'')),
            '{{time}}'         => $e($booking['time']??''),
            '{{note}}'         => $html ? nl2br(esc_html(($booking['note']??'') ?: '—')) : $e($booking['note']??''),
            '{{lang}}'         => $e($langs[$booking['lang']??''] ?? ($booking['lang']??'')),
            '{{addr}}'         => $e(self::clinic_address()),
            '{{maps_url}}'     => $u(self::maps_url()),
            '{{ics_url}}'      => $u($ics_url),
            '{{gcal_url}}'     => $u(self::gcal_url($booking)),
            '{{clinic_phone}}' => $e($clinic_phone),
            '{{clinic_tel}}'   => $u(self::tel($clinic_phone), ['tel']),
            '{{admin_url}}'    => $u(admin_url('admin.php?page=dgb-dashboard')),
        ];
        return str_replace(array_keys($map), array_values($map), $tpl_str);
    }

    // ── Branded frame around every email ─────────────────────────────────────
    private static function frame($html_body, $lang='ka'){
        $site  = home_url('/');
        $phone = self::clinic_phone();
        $logo  = '';
        $logo_id = (int) get_theme_mod('custom_logo');
        if($logo_id){
            $src = wp_get_attachment_image_url($logo_id, 'medium');
            if($src) $logo = '<img src="'.esc_url($src).'" alt="DentoGroup" height="40" style="height:40px;width:auto;border:0;display:block">';
        }
        if(!$logo){
            $logo = '<span style="font-family:Georgia,\'Times New Roman\',serif;font-size:26px;font-weight:700;color:#1a6fa8">Dento</span>'
                  . '<span style="font-family:Georgia,\'Times New Roman\',serif;font-size:26px;font-weight:700;color:#2aab7e">Group</span>';
        }
        return '<!DOCTYPE html><html lang="'.esc_attr($lang).'"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;padding:0;background:#f0f7ff">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f0f7ff;padding:24px 12px">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(26,111,168,.10)">'
            . '<tr><td style="padding:20px 28px;border-bottom:3px solid #1a6fa8"><a href="'.esc_url($site).'" style="text-decoration:none">'.$logo.'</a></td></tr>'
            . '<tr><td style="padding:28px;font-family:Arial,\'Helvetica Neue\',sans-serif;color:#1a2332">'.$html_body.'</td></tr>'
            . '<tr><td style="padding:18px 28px;background:#f7fafd;font-family:Arial,sans-serif;font-size:12px;line-height:1.6;color:#6b7a8d">'
            . 'DentoGroup · '.esc_html(self::clinic_address()).'<br>'
            . '<a href="'.esc_url(self::tel($phone), ['tel']).'" style="color:#1a6fa8;text-decoration:none">'.esc_html($phone).'</a>'
            . ' · <a href="'.esc_url($site).'" style="color:#1a6fa8;text-decoration:none">dentogroup.ge</a>'
            . '</td></tr></table></td></tr></table></body></html>';
    }

    // ── Core send ─────────────────────────────────────────────────────────────
    private static function send($to, $subject, $html_body, $attachments=[], $lang='ka'){
        $from = self::get_from();
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: '.$from['name'].' <'.sanitize_email($from['email']).'>',
        ];
        if(is_email(get_option(self::OPT_FROM_EMAIL,''))) $headers[] = 'Reply-To: '.sanitize_email(get_option(self::OPT_FROM_EMAIL));
        return wp_mail($to, $subject, self::frame($html_body, $lang), $headers, $attachments);
    }

    // ── Send confirmation to patient ──────────────────────────────────────────
    public static function send_confirmation($booking){
        if(empty($booking['email'])||!is_email($booking['email'])) return false;
        $lang = $booking['lang']??'ka';
        $tpl  = self::get_template($lang,'confirmed');

        // Signed link to the ICS (REST route) + the same file as an attachment
        $bid     = (int)($booking['id']??0);
        $ics_url = $bid > 0 ? add_query_arg('t', self::ics_token($bid), rest_url("dcb/v1/ics/{$bid}")) : '';

        $subject = self::replace($tpl['subject'], $booking, $ics_url, false);
        $body    = self::replace($tpl['body'],    $booking, $ics_url);

        // Also attach ICS file directly (works on iOS/Android/Outlook)
        $ics_path    = self::temp_ics_file($booking);
        $attachments = $ics_path ? [$ics_path] : [];

        $sent = self::send($booking['email'], $subject, $body, $attachments, $lang);
        if($ics_path) @unlink($ics_path);
        return $sent;
    }

    // ── Send reminder ─────────────────────────────────────────────────────────
    public static function send_reminder($booking){
        if(empty($booking['email'])||!is_email($booking['email'])) return false;
        $lang    = $booking['lang']??'ka';
        $tpl     = self::get_template($lang,'reminder');
        $subject = self::replace($tpl['subject'], $booking, '', false);
        $body    = self::replace($tpl['body'],    $booking);
        return self::send($booking['email'], $subject, $body, [], $lang);
    }

    // ── Notify admin of new booking ───────────────────────────────────────────
    public static function send_admin_new($booking){
        $recipients = self::get_admin_recipients();
        if(empty($recipients)) return;
        $tpl     = self::get_template('ka','admin_new');
        $subject = self::replace($tpl['subject'], $booking, '', false);
        $body    = self::replace($tpl['body'],    $booking);
        foreach($recipients as $to) self::send($to, $subject, $body);
    }
}

// Cron cleanup hook
add_action('dgb_cleanup_ics', [ 'DGB_Email', 'cleanup_ics' ]);
