<?php
/**
 * DGB_Notify — WhatsApp Cloud API (Meta) + Click-to-chat
 *
 * Meta API docs: https://developers.facebook.com/docs/whatsapp/cloud-api
 * Two modes:
 *   click — admin manually opens wa.me link (no API needed)
 *   meta  — fully automatic via Meta Cloud API (free, 1000 msg/month)
 */
class DGB_Notify {

    // ── Option keys ───────────────────────────────────────────────────────────
    const OPT_MODE          = 'dgb_wa_mode';           // off | click | meta
    const OPT_PHONE_ID      = 'dgb_meta_phone_id';     // Phone Number ID
    const OPT_ACCESS_TOKEN  = 'dgb_meta_access_token'; // Permanent access token
    const OPT_TEMPLATE_CONF = 'dgb_meta_tpl_confirmed';// Template name confirmed
    const OPT_TEMPLATE_REM  = 'dgb_meta_tpl_reminder'; // Template name reminder
    const META_API_VERSION  = 'v19.0';

    // ── Get mode ──────────────────────────────────────────────────────────────
    public static function get_mode(){
        return get_option(self::OPT_MODE, 'off');
    }

    // ── Phone number normalizer (international format, no +) ──────────────────
    private static function normalize_phone($phone){
        $clean = preg_replace('/[^0-9]/', '', $phone);
        // Georgian numbers: if starts with 0, replace with 995
        if(substr($clean,0,1)==='0') $clean = '995'.substr($clean,1);
        // If no country code (9 digits starting with 5), add 995
        if(strlen($clean)===9 && substr($clean,0,1)==='5') $clean = '995'.$clean;
        return $clean;
    }

    // ── Build free-form message text ──────────────────────────────────────────
    public static function build_message($booking, $type='confirmed'){
        $addr  = get_option('dgb_clinic_address','V.Bochorishvili 24, Tbilisi');
        $phone = get_option('dgb_clinic_phone','+995 599 20 33 55');
        $lang  = $booking['lang'] ?? 'ka';

        // Format date: 2025-04-25 → 25.04.2025
        $date_parts = explode('-', $booking['date']??'');
        $date_fmt   = count($date_parts)===3
            ? $date_parts[2].'.'.$date_parts[1].'.'.$date_parts[0]
            : ($booking['date']??'');

        $msgs = [
            'confirmed' => [
                'ka' => "🦷 *DentoGroup*\n\nვიზიტი დადასტურებულია! ✅\n\n👤 {name}\n📅 {date}\n⏰ {time}\n🦷 {service}\n📍 {addr}\n📞 {phone}\n\nგმადლობთ! 😊",
                'en' => "🦷 *DentoGroup*\n\nAppointment Confirmed! ✅\n\n👤 {name}\n📅 {date}\n⏰ {time}\n🦷 {service}\n📍 {addr}\n📞 {phone}\n\nThank you! 😊",
                'ru' => "🦷 *DentoGroup*\n\nЗапись подтверждена! ✅\n\n👤 {name}\n📅 {date}\n⏰ {time}\n🦷 {service}\n📍 {addr}\n📞 {phone}\n\nСпасибо! 😊",
            ],
            'reminder' => [
                'ka' => "⏰ *DentoGroup — შეხსენება*\n\n{name}, 1 საათში გაქვთ ვიზიტი!\n\n📅 {date} — {time}\n📍 {addr}\n\nგელოდებით! 🦷",
                'en' => "⏰ *DentoGroup — Reminder*\n\n{name}, your appointment is in 1 hour!\n\n📅 {date} — {time}\n📍 {addr}\n\nSee you soon! 🦷",
                'ru' => "⏰ *DentoGroup — Напоминание*\n\n{name}, ваш визит через 1 час!\n\n📅 {date} — {time}\n📍 {addr}\n\nЖдём вас! 🦷",
            ],
            'pending' => [
                'ka' => "🦷 *DentoGroup*\n\nჩაწერის მოთხოვნა მიღებულია! 📋\n\n👤 {name}\n📅 {date} — {time}\n🦷 {service}\n\n24 საათში დაგიკავშირდებით დასადასტურებლად.\n📞 {phone}",
                'en' => "🦷 *DentoGroup*\n\nBooking request received! 📋\n\n👤 {name}\n📅 {date} — {time}\n🦷 {service}\n\nWe'll contact you within 24h to confirm.\n📞 {phone}",
                'ru' => "🦷 *DentoGroup*\n\nЗаявка получена! 📋\n\n👤 {name}\n📅 {date} — {time}\n🦷 {service}\n\nСвяжемся в течение 24ч для подтверждения.\n📞 {phone}",
            ],
        ];

        $tpl = $msgs[$type][$lang] ?? $msgs[$type]['ka'] ?? '';
        return str_replace(
            ['{name}', '{date}', '{time}', '{service}', '{addr}', '{phone}'],
            [
                $booking['patient_name'] ?? '',
                $date_fmt,
                $booking['time']    ?? '',
                $booking['service'] ?? '',
                $addr,
                $phone,
            ],
            $tpl
        );
    }

    // ── Click-to-chat URL ─────────────────────────────────────────────────────
    public static function get_wa_url($booking, $type='confirmed'){
        $phone = self::normalize_phone($booking['phone'] ?? '');
        $msg   = self::build_message($booking, $type);
        return 'https://wa.me/'.$phone.'?text='.rawurlencode($msg);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // META CLOUD API
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Send free-form text message via Meta Cloud API
     * Works within 24h window (user initiated conversation)
     * OR use approved template for outbound
     */
    public static function send_meta($booking, $type='confirmed'){
        $phone_id = get_option(self::OPT_PHONE_ID, '');
        $token    = get_option(self::OPT_ACCESS_TOKEN, '');

        if(!$phone_id || !$token){
            return ['success'=>false, 'msg'=>'Meta API not configured. Go to Booking → პარამეტრები → WhatsApp.'];
        }

        $to   = self::normalize_phone($booking['phone'] ?? '');
        $mode = self::_detect_send_mode($type);

        if($mode === 'template'){
            return self::send_meta_template($booking, $type, $phone_id, $token, $to);
        } else {
            return self::send_meta_text($booking, $type, $phone_id, $token, $to);
        }
    }

    /**
     * Send free-form text (only works if user messaged first within 24h)
     */
    private static function send_meta_text($booking, $type, $phone_id, $token, $to){
        $body = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'text',
            'text'              => [
                'preview_url' => false,
                'body'        => self::build_message($booking, $type),
            ],
        ];

        return self::_call_api($phone_id, $token, $body);
    }

    /**
     * Send approved template message (works for outbound, no 24h restriction)
     * Template must be approved in Meta Business Manager first.
     *
     * Default template names:
     *   confirmed → "appointment_confirmation"
     *   reminder  → "appointment_reminder"
     *
     * Template example (Meta format):
     *   "თქვენი ვიზიტი დადასტურებულია: {{1}} {{2}}"
     *   params: [date, time]
     */
    private static function send_meta_template($booking, $type, $phone_id, $token, $to){
        $lang = $booking['lang'] ?? 'ka';

        // Map lang to Meta language code
        $lang_map = ['ka'=>'ka', 'en'=>'en_US', 'ru'=>'ru'];
        $meta_lang = $lang_map[$lang] ?? 'ka';

        // Template name from settings (admin can override)
        $tpl_opt  = ($type === 'reminder') ? self::OPT_TEMPLATE_REM : self::OPT_TEMPLATE_CONF;
        $tpl_name = get_option($tpl_opt, $type === 'reminder' ? 'appointment_reminder' : 'appointment_confirmation');

        // Format date
        $date_parts = explode('-', $booking['date'] ?? '');
        $date_fmt   = count($date_parts)===3
            ? $date_parts[2].'.'.$date_parts[1].'.'.$date_parts[0]
            : ($booking['date']??'');

        $addr = get_option('dgb_clinic_address','V.Bochorishvili 24, Tbilisi');

        // Template parameters — matches your template's {{1}} {{2}} {{3}} placeholders
        $params = [];
        if($type === 'confirmed'){
            $params = [
                ['type'=>'text','text'=>$booking['patient_name']??''],
                ['type'=>'text','text'=>$date_fmt],
                ['type'=>'text','text'=>$booking['time']??''],
                ['type'=>'text','text'=>$booking['service']??''],
                ['type'=>'text','text'=>$addr],
            ];
        } elseif($type === 'reminder'){
            $params = [
                ['type'=>'text','text'=>$booking['patient_name']??''],
                ['type'=>'text','text'=>$date_fmt],
                ['type'=>'text','text'=>$booking['time']??''],
                ['type'=>'text','text'=>$addr],
            ];
        }

        $body = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'template',
            'template'          => [
                'name'     => $tpl_name,
                'language' => ['code' => $meta_lang],
                'components'=> [
                    ['type'=>'body','parameters'=>$params],
                ],
            ],
        ];

        return self::_call_api($phone_id, $token, $body);
    }

    /**
     * Decide whether to use template or free-text
     * For clinic-initiated (confirmed/reminder) → always use template (safe)
     */
    private static function _detect_send_mode($type){
        // confirmed and reminder are always clinic-initiated → use template
        // This avoids 24h window restriction
        return 'template';
    }

    /**
     * Core API call to Meta
     */
    private static function _call_api($phone_id, $token, $body){
        $url = sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            self::META_API_VERSION,
            $phone_id
        );

        $response = wp_remote_post($url, [
            'headers' => [
                'Authorization' => 'Bearer '.$token,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode($body),
            'timeout' => 15,
        ]);

        if(is_wp_error($response)){
            error_log('[DGB] WhatsApp API error: '.$response->get_error_message());
            return ['success'=>false, 'msg'=>$response->get_error_message()];
        }

        $http_code = wp_remote_retrieve_response_code($response);
        $result    = json_decode(wp_remote_retrieve_body($response), true);

        if($http_code === 200 && !empty($result['messages'][0]['id'])){
            return ['success'=>true, 'msg'=>'Sent: '.$result['messages'][0]['id']];
        }

        // Log error details
        $err = $result['error']['message'] ?? wp_remote_retrieve_body($response);
        error_log('[DGB] WhatsApp API failed ('.$http_code.'): '.$err);
        return ['success'=>false, 'msg'=>$err, 'code'=>$http_code, 'raw'=>$result];
    }

    /**
     * Test API connection — sends a test template or checks token validity
     */
    public static function test_meta_connection(){
        $phone_id = get_option(self::OPT_PHONE_ID, '');
        $token    = get_option(self::OPT_ACCESS_TOKEN, '');
        if(!$phone_id || !$token) return ['success'=>false, 'msg'=>'Phone ID და Token შეიყვანეთ'];

        // Call phone number info endpoint to verify credentials
        $url = sprintf('https://graph.facebook.com/%s/%s', self::META_API_VERSION, $phone_id);
        $response = wp_remote_get($url, [
            'headers' => ['Authorization'=>'Bearer '.$token],
            'timeout' => 10,
        ]);

        if(is_wp_error($response)) return ['success'=>false, 'msg'=>$response->get_error_message()];

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $code = wp_remote_retrieve_response_code($response);

        if($code===200 && !empty($body['display_phone_number'])){
            return ['success'=>true, 'msg'=>'✅ დაკავშირებულია: '.$body['display_phone_number'].' ('.$body['verified_name'].')'];
        }

        $err = $body['error']['message'] ?? 'Unknown error';
        return ['success'=>false, 'msg'=>'❌ '.$err];
    }

    // ── Public interface (called by cron and status change) ───────────────────

    public static function on_confirmed($booking){
        $mode = self::get_mode();
        if($mode === 'meta')  self::send_meta($booking, 'confirmed');
        // click mode: admin opens URL manually
    }

    public static function send_reminder($booking){
        $mode = self::get_mode();
        if($mode === 'meta')  self::send_meta($booking, 'reminder');
        // click mode: cannot auto-send
    }
}
