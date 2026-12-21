<?php
/**
 * DGB_API — REST endpoints
 */
class DGB_API {

    public static function init(){
        add_action('rest_api_init',[__CLASS__,'register']);
    }

    public static function register(){
        $ns = 'dcb/v1';
        $auth = [__CLASS__,'auth'];

        // Public booking (rate limited)
        register_rest_route($ns,'/public/book',['methods'=>'POST','callback'=>[__CLASS__,'public_book'],'permission_callback'=>'__return_true']);

        // Admin CRUD
        register_rest_route($ns,'/bookings',          ['methods'=>'GET',   'callback'=>[__CLASS__,'list_bookings'],   'permission_callback'=>$auth]);
        register_rest_route($ns,'/bookings',          ['methods'=>'POST',  'callback'=>[__CLASS__,'create_booking'],  'permission_callback'=>$auth]);
        register_rest_route($ns,'/bookings/(?P<id>\d+)',['methods'=>'GET', 'callback'=>[__CLASS__,'get_booking'],     'permission_callback'=>$auth]);
        register_rest_route($ns,'/bookings/(?P<id>\d+)',['methods'=>'PUT', 'callback'=>[__CLASS__,'update_booking'],  'permission_callback'=>$auth]);
        register_rest_route($ns,'/bookings/(?P<id>\d+)',['methods'=>'DELETE','callback'=>[__CLASS__,'delete_booking'],'permission_callback'=>$auth]);
        register_rest_route($ns,'/bookings/(?P<id>\d+)/status',['methods'=>'PUT','callback'=>[__CLASS__,'update_status'],'permission_callback'=>$auth]);
        register_rest_route($ns,'/stats',             ['methods'=>'GET',   'callback'=>[__CLASS__,'stats'],           'permission_callback'=>$auth]);
        register_rest_route($ns,'/wa-url/(?P<id>\d+)',['methods'=>'GET','callback'=>[__CLASS__,'wa_url'],'permission_callback'=>$auth]);
        register_rest_route($ns,'/working-hours',['methods'=>'GET','callback'=>[__CLASS__,'working_hours'],'permission_callback'=>'__return_true']);

        // Email template editor (settings page)
        register_rest_route($ns,'/email-template',[
            ['methods'=>'GET',   'callback'=>[__CLASS__,'get_template'],   'permission_callback'=>$auth],
            ['methods'=>'POST',  'callback'=>[__CLASS__,'save_template'],  'permission_callback'=>$auth],
            ['methods'=>'DELETE','callback'=>[__CLASS__,'reset_template'], 'permission_callback'=>$auth],
        ]);

        // Calendar file for the patient (signed link from the confirmation email)
        register_rest_route($ns,'/ics/(?P<id>\d+)',['methods'=>'GET','callback'=>[__CLASS__,'serve_ics'],'permission_callback'=>'__return_true']);
    }

    public static function auth(){ return current_user_can('manage_options'); }

    // ── Public booking (validated, spam-filtered, rate limited: 3 per IP per 24h) ──
    public static function public_book(WP_REST_Request $req){
        $data = $req->get_json_params()?:$req->get_params();
        $lang = in_array($data['lang']??'',['ka','en','ru'],true) ? $data['lang'] : 'ka';

        // Honeypot: real visitors never see or fill this field
        if(!empty($data['website'])){
            return rest_ensure_response(['success'=>true,'message'=>self::msg('ok',$lang)]);
        }

        // Verify nonce from theme form (optional: cached pages may omit it)
        if(!empty($data['nonce'])&&!wp_verify_nonce($data['nonce'],'dentogroup_booking_nonce')){
            return new WP_Error('nonce',self::msg('expired',$lang),['status'=>403]);
        }

        $name  = sanitize_text_field($data['patient_name']??'');
        $phone = sanitize_text_field($data['phone']??'');
        $date  = sanitize_text_field($data['date']??'');
        $time  = sanitize_text_field($data['time']??'');
        $email = trim((string)($data['email']??''));

        if(!$name||!$phone||!$date){
            return new WP_Error('validation',self::msg('required',$lang),['status'=>422]);
        }
        if(mb_strlen($name)>120 || strlen(preg_replace('/\D/','',$phone))<7 || mb_strlen($phone)>40){
            return new WP_Error('validation',self::msg('phone',$lang),['status'=>422]);
        }
        if($email!=='' && !is_email($email)){
            return new WP_Error('validation',self::msg('email',$lang),['status'=>422]);
        }
        if($time!=='' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time)){
            return new WP_Error('validation',self::msg('date',$lang),['status'=>422]);
        }
        $d = DateTime::createFromFormat('!Y-m-d',$date,wp_timezone());
        if(!$d || $d->format('Y-m-d')!==$date || $date < current_time('Y-m-d')){
            return new WP_Error('validation',self::msg('date',$lang),['status'=>422]);
        }
        $hours = DGB_DB::get_working_hours();
        $day   = strtolower($d->format('l'));
        if(isset($hours[$day]) && empty($hours[$day]['enabled'])){
            return new WP_Error('validation',self::msg('closed',$lang),['status'=>422]);
        }

        // Count only valid submissions against the limit
        $ip = $_SERVER['REMOTE_ADDR']??'0.0.0.0';
        if(!DGB_DB::check_rate_limit($ip)){
            return new WP_Error('rate_limit',self::msg('rate',$lang),['status'=>429]);
        }

        $data['status'] = 'pending';
        $data['lang']   = $lang;
        $data['note']   = mb_substr((string)($data['note']??''),0,2000);
        $id = DGB_DB::insert($data);
        if(!$id) return new WP_Error('db',self::msg('error',$lang),['status'=>500]);

        $booking = (array)DGB_DB::get($id);
        // Notify admin
        DGB_Email::send_admin_new($booking);

        return rest_ensure_response([
            'success' => true,
            'message' => self::msg('ok',$lang),
        ]);
    }

    private static function msg($key,$lang){
        $m = [
            'ok'       => ['ka'=>'ვიზიტი წარმატებით დაჯავშნილია! 24 საათის განმავლობაში დაგიკავშირდებით.','en'=>'Your appointment request has been received! We will contact you within 24 hours.','ru'=>'Заявка принята! Мы свяжемся с вами в течение 24 часов.'],
            'required' => ['ka'=>'სახელი, ტელეფონი და თარიღი სავალდებულოა','en'=>'Name, phone and date are required','ru'=>'Имя, телефон и дата обязательны'],
            'phone'    => ['ka'=>'შეამოწმეთ სახელი და ტელეფონის ნომერი','en'=>'Please check your name and phone number','ru'=>'Проверьте имя и номер телефона'],
            'email'    => ['ka'=>'ელ-ფოსტის მისამართი არასწორია','en'=>'The email address is not valid','ru'=>'Неверный адрес эл. почты'],
            'date'     => ['ka'=>'აირჩიეთ სწორი თარიღი და დრო','en'=>'Please choose a valid date and time','ru'=>'Выберите корректные дату и время'],
            'closed'   => ['ka'=>'ამ დღეს კლინიკა არ მუშაობს. აირჩიეთ სხვა დღე.','en'=>'The clinic is closed on this day. Please choose another day.','ru'=>'В этот день клиника не работает. Выберите другой день.'],
            'rate'     => ['ka'=>'ძალიან ბევრი მოთხოვნა. 24 საათში სულ 3 ჩაწერაა შესაძლებელი.','en'=>'Too many requests. Up to 3 bookings per 24 hours.','ru'=>'Слишком много запросов. Не более 3 записей за 24 часа.'],
            'expired'  => ['ka'=>'გვერდი მოძველდა. განაახლეთ და სცადეთ ხელახლა.','en'=>'The page has expired. Please refresh and try again.','ru'=>'Страница устарела. Обновите её и попробуйте снова.'],
            'error'    => ['ka'=>'შეცდომა. სცადეთ ხელახლა.','en'=>'Error. Please try again.','ru'=>'Ошибка. Попробуйте снова.'],
        ];
        return $m[$key][$lang] ?? $m[$key]['ka'];
    }

    // ── List ─────────────────────────────────────────────────────────────────
    public static function list_bookings(WP_REST_Request $req){
        $args = [
            'view'      => sanitize_text_field($req->get_param('view')?:'upcoming'),
            'search'    => sanitize_text_field($req->get_param('search')?:''),
            'status'    => sanitize_text_field($req->get_param('status')?:''),
            'date'      => sanitize_text_field($req->get_param('date')?:''),
            'date_from' => sanitize_text_field($req->get_param('date_from')?:''),
            'date_to'   => sanitize_text_field($req->get_param('date_to')?:''),
        ];
        return rest_ensure_response(['data'=>DGB_DB::get_all($args)]);
    }

    // ── Get single ───────────────────────────────────────────────────────────
    public static function get_booking(WP_REST_Request $req){
        $b = DGB_DB::get((int)$req['id']);
        if(!$b) return new WP_Error('not_found','Not found',['status'=>404]);
        return rest_ensure_response((array)$b);
    }

    // ── Create ───────────────────────────────────────────────────────────────
    public static function create_booking(WP_REST_Request $req){
        $data = $req->get_json_params()?:$req->get_params();
        $id   = DGB_DB::insert($data);
        if(!$id) return new WP_Error('db','Failed',['status'=>500]);
        $booking = (array)DGB_DB::get($id);

        // If created with 'confirmed' status → fire notification immediately
        if(($data['status']??'') === 'confirmed'){
            do_action('dgb_booking_confirmed', $booking);
        }
        return rest_ensure_response(['success'=>true,'id'=>$id,'data'=>$booking]);
    }

    // ── Update ───────────────────────────────────────────────────────────────
    public static function update_booking(WP_REST_Request $req){
        $id   = (int)$req['id'];
        $old  = DGB_DB::get($id);
        if(!$old) return new WP_Error('not_found','Not found',['status'=>404]);
        $data = $req->get_json_params()?:$req->get_params();
        if(DGB_DB::update($id,$data) === false){
            return new WP_Error('db','Failed to save',['status'=>500]);
        }
        $booking = (array)DGB_DB::get($id);
        // Status changed to confirmed from the edit form → notify the patient
        if($old->status !== 'confirmed' && ($booking['status']??'') === 'confirmed'){
            do_action('dgb_booking_confirmed', $booking);
        }
        return rest_ensure_response(['success'=>true,'data'=>$booking]);
    }

    // ── Update status (triggers notifications if confirmed) ──────────────────
    public static function update_status(WP_REST_Request $req){
        $data   = $req->get_json_params()?:$req->get_params();
        $status = sanitize_text_field($data['status']??'');
        $result = DGB_DB::update_status((int)$req['id'],$status);
        if(!$result) return new WP_Error('invalid','Invalid status',['status'=>400]);
        return rest_ensure_response(['success'=>true,'data'=>(array)DGB_DB::get((int)$req['id'])]);
    }

    // ── Delete ───────────────────────────────────────────────────────────────
    public static function delete_booking(WP_REST_Request $req){
        DGB_DB::delete((int)$req['id']);
        return rest_ensure_response(['success'=>true]);
    }

    // ── Stats ─────────────────────────────────────────────────────────────────
    public static function stats(WP_REST_Request $req){
        $today = current_time('Y-m-d');
        return rest_ensure_response([
            'total'     => DGB_DB::count(),
            'today'     => DGB_DB::count(['date'=>$today]),
            'upcoming'  => DGB_DB::count(['view'=>'upcoming']),
            'history'   => DGB_DB::count(['view'=>'history']),
            'pending'   => DGB_DB::count(['status'=>'pending']),
            'confirmed' => DGB_DB::count(['status'=>'confirmed']),
            'done'      => DGB_DB::count(['status'=>'done']),
            'cancelled' => DGB_DB::count(['status'=>'cancelled']),
        ]);
    }

    // ── Email template CRUD ──────────────────────────────────────────────────
    public static function get_template(WP_REST_Request $req){
        $lang = sanitize_text_field($req->get_param('lang')?:'ka');
        $type = sanitize_text_field($req->get_param('type')?:'confirmed');
        $key  = DGB_Email::OPT_TPL_PREFIX.$lang.'_'.$type;
        $subj = get_option($key.'_subject','');
        $body = get_option($key.'_body','');
        if(!$subj || !$body){
            $def  = DGB_Email::get_default_template($lang,$type);
            return rest_ensure_response(['subject'=>$def['subject'],'body'=>$def['body'],'is_default'=>true]);
        }
        return rest_ensure_response(['subject'=>$subj,'body'=>$body,'is_default'=>false]);
    }

    public static function save_template(WP_REST_Request $req){
        $p    = $req->get_json_params()?:$req->get_params();
        $lang = sanitize_text_field($p['lang']??'ka');
        $type = sanitize_text_field($p['type']??'confirmed');
        if(!self::valid_tpl($lang,$type)) return new WP_Error('invalid','Invalid template',['status'=>400]);
        $key  = DGB_Email::OPT_TPL_PREFIX.$lang.'_'.$type;
        update_option($key.'_subject', sanitize_text_field($p['subject']??''));
        update_option($key.'_body',    wp_kses_post($p['body']??''));
        return rest_ensure_response(['success'=>true]);
    }

    public static function reset_template(WP_REST_Request $req){
        $lang = sanitize_text_field($req->get_param('lang')?:'ka');
        $type = sanitize_text_field($req->get_param('type')?:'confirmed');
        $key  = DGB_Email::OPT_TPL_PREFIX.$lang.'_'.$type;
        delete_option($key.'_subject');
        delete_option($key.'_body');
        $def = DGB_Email::get_default_template($lang,$type);
        return rest_ensure_response(['success'=>true,'subject'=>$def['subject'],'body'=>$def['body']]);
    }

    private static function valid_tpl($lang,$type){
        return in_array($lang,['ka','en','ru'],true) && in_array($type,['confirmed','reminder','admin_new'],true);
    }

    // ── Serve ICS file ───────────────────────────────────────────────────────
    public static function serve_ics(WP_REST_Request $req){
        $id = (int)$req['id'];
        // Simple token verification: hash of booking id + secret
        $token = (string)($req->get_param('t')?:'');
        if(!hash_equals(DGB_Email::ics_token($id), $token)){
            return new WP_Error('invalid','Invalid token',['status'=>403]);
        }
        $b = DGB_DB::get($id);
        if(!$b || $b->status === 'cancelled') return new WP_Error('not_found','Not found',['status'=>404]);
        $ics = DGB_Email::build_ics((array)$b);
        if(!$ics) return new WP_Error('ics','Could not generate ICS',['status'=>500]);

        // Output directly
        header('Content-Type: text/calendar; charset=utf-8');
        // inline: iPhone Safari then shows the "Add to Calendar" sheet directly
        header('Content-Disposition: inline; filename="dentogroup-appointment.ics"');
        header('Cache-Control: no-cache');
        echo $ics;
        exit;
    }

    // ── Working hours (public) ───────────────────────────────────────────────
    public static function working_hours(){
        return rest_ensure_response(DGB_DB::get_working_hours());
    }

    // ── WhatsApp click URL ────────────────────────────────────────────────────
    public static function wa_url(WP_REST_Request $req){
        $b = DGB_DB::get((int)$req['id']);
        if(!$b) return new WP_Error('not_found','Not found',['status'=>404]);
        $type = sanitize_text_field($req->get_param('type')?:'confirmed');
        return rest_ensure_response(['url'=>DGB_Notify::get_wa_url((array)$b,$type)]);
    }
}
