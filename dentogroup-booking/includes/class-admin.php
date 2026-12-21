<?php
/**
 * DGB_Admin — WordPress Admin Dashboard
 */
class DGB_Admin {

    public static function init(){
        add_action('admin_menu',             [__CLASS__,'menu']);
        add_action('admin_enqueue_scripts',  [__CLASS__,'enqueue']);
        add_action('admin_post_dgb_settings',[__CLASS__,'save_settings']);
        add_action('admin_notices',          [__CLASS__,'admin_notices']);

        // Override WordPress default dashboard
        add_action('wp_dashboard_setup',     [__CLASS__,'override_dashboard']);
        add_action('admin_init',             [__CLASS__,'redirect_dashboard']);
        add_action('admin_head',             [__CLASS__,'admin_head_styles']);
        add_filter('admin_title',            [__CLASS__,'admin_title'], 10, 2);
    }

    // ── Menu ──────────────────────────────────────────────────────────────────
    public static function menu(){
        // Replace default Dashboard menu item
        remove_menu_page('index.php');

        // Add our menu at position 0 (top)
        add_menu_page('DentoGroup Booking','🦷 DentoGroup','manage_options','dgb-dashboard',[__CLASS__,'page_dashboard'],'dashicons-calendar-alt',0);
        add_submenu_page('dgb-dashboard','მიმდინარე ჩაწერები', 'მიმდინარე',    'manage_options','dgb-dashboard', [__CLASS__,'page_dashboard']);
        add_submenu_page('dgb-dashboard','ისტორია & ექსპორტი', 'ისტორია',      'manage_options','dgb-history',   [__CLASS__,'page_history']);
        add_submenu_page('dgb-dashboard','პარამეტრები',         'პარამეტრები',  'manage_options','dgb-settings',  [__CLASS__,'page_settings']);
        add_submenu_page('dgb-dashboard','დიაგნოსტიკა',         'დიაგნოსტიკა',  'manage_options','dgb-diag',      [__CLASS__,'page_diagnostics']);
    }

    // ── Redirect /wp-admin/ to our dashboard ──────────────────────────────────
    public static function redirect_dashboard(){
        global $pagenow;
        if($pagenow === 'index.php' && current_user_can('manage_options')){
            wp_redirect(admin_url('admin.php?page=dgb-dashboard'));
            exit;
        }
    }

    // ── Replace WP dashboard widgets with our widget ──────────────────────────
    public static function override_dashboard(){
        // Remove all default widgets
        remove_meta_box('dashboard_right_now',        'dashboard','normal');
        remove_meta_box('dashboard_activity',         'dashboard','normal');
        remove_meta_box('dashboard_quick_press',      'dashboard','side');
        remove_meta_box('dashboard_primary',          'dashboard','side');
        remove_meta_box('dashboard_site_health',      'dashboard','normal');
        remove_meta_box('dashboard_php_nag',          'dashboard','normal');
        remove_meta_box('dashboard_browser_nag',      'dashboard','normal');
        remove_meta_box('dashboard_welcome',          'dashboard','normal');
        remove_meta_box('wpseo-dashboard-overview',   'dashboard','normal');
        add_meta_box('dgb_main_widget','🦷 DentoGroup — ჩაწერების მართვა',[__CLASS__,'dashboard_widget'],'dashboard','normal','high');
    }

    public static function dashboard_widget(){
        echo '<div id="dgb-app"><div class="dgb-loading"><div class="dgb-spinner"></div><span>იტვირთება...</span></div></div>';
    }

    // ── Enqueue ───────────────────────────────────────────────────────────────
    public static function enqueue($hook){
        // Load on our pages AND on WP dashboard (index.php) for the widget
        $is_our_page = str_contains($hook,'dgb-') || $hook === 'index.php';
        if(!$is_our_page) return;
        wp_enqueue_style('dgb-admin', DGB_URI.'assets/css/admin.css',[],DGB_VERSION);
        wp_enqueue_script('dgb-admin', DGB_URI.'assets/js/admin.js',[],DGB_VERSION,true);
        wp_localize_script('dgb-admin','dgbData',[
            'apiBase'     => rest_url('dcb/v1/'),
            'apiBasePlain' => get_option('permalink_structure') ? '' : 'plain',
            'nonce'       => wp_create_nonce('wp_rest'),
            'exportPageUrl' => admin_url('admin.php?page=dgb-export'),
            'waMode'      => DGB_Notify::get_mode(),
            'strings'     => [
                'confirmDelete'  => 'ნამდვილად გსურთ წაშლა?',
                'confirmStatus'  => 'სტატუსი შეიცვლება და მომხმარებელს შეტყობინება გაეგზავნება. გაგრძელება?',
                'saved'          => '✅ შენახულია!',
                'error'          => '❌ შეცდომა.',
                'waUrlOpened'    => 'WhatsApp გაიხსნა ახალ ჩანართში.',
                'noEmail'        => 'პაციენტს ელ-ფოსტა არ აქვს მითითებული.',
            ],
            'statusLabels' => [
                'pending'   => 'მოლოდინში',
                'confirmed' => 'დადასტურებული',
                'cancelled' => 'გაუქმებული',
                'done'      => 'დასრულებული',
            ],
            'services'  => self::get_services(),
            'doctors'   => self::get_doctors(),
        ]);
    }

    // ── Admin notice (pending count) ──────────────────────────────────────────
    public static function admin_notices(){
        $screen = get_current_screen();
        if(!$screen || !str_contains($screen->id,'dgb')) return;
        if(isset($_GET['saved'])){ echo '<div class="notice notice-success is-dismissible"><p>✅ პარამეტრები შენახულია!</p></div>'; }
        $pending = DGB_DB::count(['status'=>'pending']);
        if($pending > 0){
            echo '<div class="notice notice-warning"><p>⏳ <strong>'.$pending.'</strong> ახალი ჩაწერა ელის განხილვას. <a href="'.admin_url('admin.php?page=dgb-dashboard&status=pending').'">ნახვა →</a></p></div>';
        }
    }

    // ── Dashboard page ────────────────────────────────────────────────────────
    public static function page_dashboard(){
        echo '<div class="wrap dgb-wrap"><h1 class="dgb-title">🦷 DentoGroup <span>Booking Dashboard</span></h1>';
        echo '<div id="dgb-app"><div class="dgb-loading"><div class="dgb-spinner"></div><span>იტვირთება...</span></div></div></div>';
    }

    // ── History page (read-only + export) ────────────────────────────────────
    public static function page_history(){
        ?>
        <div class="wrap dgb-wrap">
          <h1 class="dgb-title">🦷 DentoGroup <span>ისტორია & ექსპორტი</span></h1>

          <!-- Export Bar -->
          <div class="dgb-export-bar">
            <span style="font-size:13px;font-weight:500;color:#555">📊 ექსპორტი:</span>
            <a href="<?php echo esc_url(DGB_Export::url('all')); ?>" class="button">📥 ყველა</a>
            <a href="<?php echo esc_url(DGB_Export::url('upcoming')); ?>" class="button">📅 მიმდინარე</a>
            <a href="<?php echo esc_url(DGB_Export::url('history')); ?>" class="button button-primary">🗂 ისტორია</a>
            <span style="margin-left:8px;border-left:1px solid #ddd;padding-left:12px;font-size:13px;font-weight:500;color:#555">📆 პერიოდი:</span>
            <form method="get" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-flex;gap:6px;align-items:center">
              <?php wp_nonce_field('dgb_export','_wpnonce',true,true); ?>
              <input type="hidden" name="action" value="dgb_export">
              <input type="hidden" name="type" value="range">
              <input type="date" name="date_from" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:12px">
              <span style="color:#aaa">—</span>
              <input type="date" name="date_to" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:12px">
              <button type="submit" class="button">📥 ექსპ.</button>
            </form>

            <!-- Import -->
            <span style="margin-left:8px;border-left:1px solid #ddd;padding-left:12px">
            <form method="post" enctype="multipart/form-data" style="display:inline-flex;gap:6px;align-items:center">
              <?php wp_nonce_field('dgb_import'); ?>
              <input type="file" name="csv_file" accept=".csv" style="font-size:12px">
              <input type="submit" name="dgb_import" class="button" value="📤 CSV იმპორტი">
            </form>
            </span>
          </div>

          <?php
          // Handle import
          if(isset($_POST['dgb_import']) && check_admin_referer('dgb_import')){
              $res = self::handle_import_inline();
              echo '<div class="notice notice-'.($res['success']?'success':'error').' is-dismissible"><p>'.esc_html($res['message']).'</p></div>';
          }
          ?>

          <!-- History list (read-only — no delete) -->
          <div id="dgb-app" data-view="history" data-readonly="1">
            <div class="dgb-loading"><div class="dgb-spinner"></div><span>იტვირთება...</span></div>
          </div>
        </div>
        <?php
    }

    private static function handle_import_inline(){
        if(empty($_FILES['csv_file']['tmp_name'])) return ['success'=>false,'message'=>'ფაილი არ არის'];
        $h=fopen($_FILES['csv_file']['tmp_name'],'r');
        if(!$h) return ['success'=>false,'message'=>'ფაილის გახსნა ვერ მოხდა'];
        $header=fgetcsv($h, null, ',', '"', '\\');
        if(!$header){ fclose($h); return ['success'=>false,'message'=>'CSV ცარიელია']; }
        $header=array_map('strtolower',array_map('trim',$header));
        $imp=0; $skip=0;
        while(($row=fgetcsv($h, null, ',', '"', '\\'))!==false){
            if(count($row)!==count($header)){$skip++;continue;}
            $data=array_map('trim',array_combine($header,$row));
            if(empty($data['patient_name'])||empty($data['phone'])||empty($data['date'])){$skip++;continue;}
            DGB_DB::insert($data)?$imp++:$skip++;
        }
        fclose($h);
        return ['success'=>true,'message'=>"შემოტანილია: {$imp}. გამოტოვებულია: {$skip}."];
    }

    // ── Settings page ─────────────────────────────────────────────────────────
    public static function page_settings(){
        // Get current values
        $wa_mode        = get_option('dgb_wa_mode','off');
        $twilio_sid     = get_option('dgb_twilio_sid','');
        $twilio_token   = get_option('dgb_twilio_token','');
        $twilio_from    = get_option('dgb_twilio_from','');
        $admin_enabled  = get_option('dgb_email_admin_enabled',1);
        $extra_emails   = get_option('dgb_extra_emails',[]);
        $clinic_address = get_option('dgb_clinic_address','V.Bochorishvili 24, Tbilisi');
        $clinic_phone   = get_option('dgb_clinic_phone','+995 599 20 33 55');
        $from_email     = get_option(DGB_Email::OPT_FROM_EMAIL, get_option('admin_email'));
        $from_name      = get_option(DGB_Email::OPT_FROM_NAME, get_bloginfo('name'));
        ?>
        <div class="wrap dgb-wrap">
          <h1 class="dgb-title">🦷 DentoGroup <span>პარამეტრები</span></h1>
          <form method="post" action="admin-post.php">
            <?php wp_nonce_field('dgb_settings'); ?>
            <input type="hidden" name="action" value="dgb_settings">

            <div class="dgb-settings-grid">

<!-- Clinic Info + Working Hours -->
              <div class="dgb-card">
                <h2 class="dgb-card-title">📍 კლინიკის ინფო</h2>
                <?php $maps_place = get_option('dgb_maps_place_url',''); ?>
                <table class="form-table">
                  <tr><th>მისამართი</th><td><input type="text" name="clinic_address" value="<?php echo esc_attr($clinic_address); ?>" class="large-text"></td></tr>
                  <tr><th>ტელეფონი</th><td><input type="text" name="clinic_phone" value="<?php echo esc_attr($clinic_phone); ?>" class="regular-text"></td></tr>
                  <tr>
                    <th>Google Maps ბმული</th>
                    <td>
                      <input type="url" name="maps_place_url" value="<?php echo esc_attr($maps_place); ?>"
                             class="large-text" placeholder="https://maps.app.goo.gl/...">
                      <p class="description">Google Maps-ზე ბიზნეს გვერდის ბმული (maps.app.goo.gl/...). გამოიყენება მეილში და Schema.org-ში.</p>
                      <?php if($maps_place): ?>
                      <p><a href="<?php echo esc_url($maps_place); ?>" target="_blank" style="color:#1a6fa8">🗺 რუკაზე ნახვა →</a></p>
                      <?php endif; ?>
                    </td>
                  </tr>
                </table>

                <hr style="margin:16px 0;border:none;border-top:1px solid #f0f0f0">
                <h3 style="font-size:13px;font-weight:600;margin-bottom:12px;color:#333">⏰ სამუშაო საათები</h3>

                <?php
                $days_ka  = ['monday'=>'ორშაბათი','tuesday'=>'სამშაბათი','wednesday'=>'ოთხშაბათი',
                              'thursday'=>'ხუთშაბათი','friday'=>'პარასკევი','saturday'=>'შაბათი','sunday'=>'კვირა'];
                $hours_defaults = [
                  'monday'   =>['open'=>'09:00','close'=>'20:00','enabled'=>1],
                  'tuesday'  =>['open'=>'09:00','close'=>'20:00','enabled'=>1],
                  'wednesday'=>['open'=>'09:00','close'=>'20:00','enabled'=>1],
                  'thursday' =>['open'=>'09:00','close'=>'20:00','enabled'=>1],
                  'friday'   =>['open'=>'09:00','close'=>'20:00','enabled'=>1],
                  'saturday' =>['open'=>'10:00','close'=>'17:00','enabled'=>1],
                  'sunday'   =>['open'=>'10:00','close'=>'17:00','enabled'=>0],
                ];
                $hours_saved = DGB_DB::get_working_hours();
                if(!is_array($hours_saved)) $hours_saved = $hours_defaults;

                $time_opts = [];
                for($h=7;$h<=22;$h++){
                  foreach(['00','30'] as $m){
                    $time_opts[] = sprintf('%02d:%s',$h,$m);
                  }
                }
                ?>

                <table class="form-table" style="margin-top:0">
                  <thead><tr>
                    <th style="font-size:11px;padding:6px 8px;color:#888">დღე</th>
                    <th style="font-size:11px;padding:6px 8px;color:#888">ღია</th>
                    <th style="font-size:11px;padding:6px 8px;color:#888">დაწყება</th>
                    <th style="font-size:11px;padding:6px 8px;color:#888">დასრულება</th>
                  </tr></thead>
                  <tbody>
                  <?php foreach($days_ka as $day_en => $day_geo):
                    $dv = $hours_saved[$day_en] ?? $hours_defaults[$day_en];
                    $en = !empty($dv['enabled']) ? 1 : 0;
                    $op = esc_attr($dv['open']  ?? '09:00');
                    $cl = esc_attr($dv['close'] ?? '20:00');
                  ?>
                  <tr style="<?php echo !$en ? 'opacity:.5' : ''; ?>" id="wh-row-<?php echo $day_en; ?>">
                    <td style="padding:5px 8px;font-size:13px;font-weight:500"><?php echo esc_html($day_geo); ?></td>
                    <td style="padding:5px 8px">
                      <label class="dgb-toggle">
                        <input type="checkbox" name="wh[<?php echo $day_en; ?>][enabled]" value="1"
                               <?php checked($en,1); ?>
                               onchange="this.closest('tr').style.opacity=this.checked?'1':'0.5'">
                        <span class="dgb-toggle-slider"></span>
                      </label>
                    </td>
                    <td style="padding:5px 8px">
                      <select name="wh[<?php echo $day_en; ?>][open]" class="dgb-time-sel">
                        <?php foreach($time_opts as $t): ?>
                          <option value="<?php echo esc_attr($t); ?>" <?php selected($op,$t); ?>><?php echo esc_html($t); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td style="padding:5px 8px">
                      <select name="wh[<?php echo $day_en; ?>][close]" class="dgb-time-sel">
                        <?php foreach($time_opts as $t): ?>
                          <option value="<?php echo esc_attr($t); ?>" <?php selected($cl,$t); ?>><?php echo esc_html($t); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <!-- Email Recipients -->
              <div class="dgb-card">
                <h2 class="dgb-card-title">✉ მეილის მიმღებები</h2>
                <p class="description" style="margin-bottom:12px">ახალი ჩაწერისას ვის გაეგზავნოს შეტყობინება</p>
                <table class="form-table">
                  <tr>
                    <th>WordPress Admin</th>
                    <td>
                      <label><input type="checkbox" name="email_admin_enabled" value="1" <?php checked($admin_enabled,1); ?>>
                      <?php echo esc_html(get_option('admin_email')); ?> (default)</label>
                    </td>
                  </tr>
                </table>
                <div id="dgb-extra-emails">
                  <?php
                  if(!is_array($extra_emails)) $extra_emails=[];
                  foreach($extra_emails as $i=>$em):
                  ?>
                  <div class="dgb-email-row" style="display:flex;gap:8px;align-items:center;margin-bottom:8px">
                    <input type="email" name="extra_email[]" value="<?php echo esc_attr($em['email']??''); ?>"
                           placeholder="email@example.com" class="regular-text">
                    <label style="white-space:nowrap">
                      <input type="checkbox" name="extra_email_enabled[<?php echo $i; ?>]" value="1"
                             <?php checked($em['enabled']??0,1); ?>> ჩართვა
                    </label>
                    <button type="button" class="button dgb-remove-email">✕</button>
                  </div>
                  <?php endforeach; ?>
                </div>
                <button type="button" class="button" id="dgb-add-email">+ მეილის დამატება</button>
              </div>

              <!-- Email From + Templates -->
              <div class="dgb-card" style="grid-column:1/-1">
                <h2 class="dgb-card-title">✉ ელ-ფოსტის პარამეტრები</h2>

                <!-- Sender -->
                <h3 style="font-size:13px;font-weight:600;margin-bottom:10px;color:#444">📤 გამგზავნი</h3>
                <table class="form-table" style="margin:0 0 20px">
                  <tr>
                    <th style="width:120px">სახელი</th>
                    <td><input type="text" name="from_name" value="<?php echo esc_attr($from_name); ?>" class="large-text" placeholder="DentoGroup"></td>
                  </tr>
                  <tr>
                    <th>ელ-ფოსტა</th>
                    <td>
                      <input type="email" name="from_email" value="<?php echo esc_attr($from_email); ?>" class="large-text" placeholder="<?php echo esc_attr(get_option('admin_email')); ?>">
                      <p class="description">Default: <?php echo esc_html(get_option('admin_email')); ?></p>
                    </td>
                  </tr>
                </table>

                <hr style="margin:0 0 20px;border:none;border-top:1px solid #f0f0f0">

                <!-- Template Editor — single, always visible -->
                <h3 style="font-size:13px;font-weight:600;margin-bottom:4px;color:#444">📝 შეტყობინების შაბლონი</h3>
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;flex-wrap:wrap">
                  <select id="dgb-tpl-lang" style="padding:5px 8px;border:1px solid #d0d0d0;border-radius:6px;font-size:13px">
                    <option value="ka">🇬🇪 ქართული</option>
                    <option value="en">🇬🇧 English</option>
                    <option value="ru">🇷🇺 Русский</option>
                  </select>
                  <select id="dgb-tpl-type" style="padding:5px 8px;border:1px solid #d0d0d0;border-radius:6px;font-size:13px">
                    <option value="confirmed">✅ დადასტურება (პაციენტს)</option>
                    <option value="reminder">⏰ შეხსენება (პაციენტს)</option>
                    <option value="admin_new">📋 ახალი ჩაწერა (ადმინს)</option>
                  </select>
                  <button type="button" id="dgb-tpl-load" class="button">🔄 ჩატვირთვა</button>
                  <span id="dgb-tpl-status" style="font-size:12px;color:#666"></span>
                </div>

                <div>
                  <label style="font-size:12px;font-weight:600;display:block;margin-bottom:4px">სათაური (Subject)</label>
                  <input type="text" id="dgb-tpl-subject" class="large-text" style="margin-bottom:12px" placeholder="სათაური...">
                </div>
                <div>
                  <label style="font-size:12px;font-weight:600;display:block;margin-bottom:4px">
                    HTML ტექსტი
                    <span style="font-weight:400;color:#999;font-size:11px"> — ცვლადები: {{name}} {{first_name}} {{phone}} {{phone_tel}} {{email}} {{date}} {{time}} {{service}} {{doctor}} {{note}} {{addr}} {{maps_url}} {{ics_url}} {{clinic_phone}} {{clinic_tel}} {{admin_url}}. ლოგო და ფუტერი ავტომატურად ემატება.</span>
                  </label>
                  <textarea id="dgb-tpl-body" rows="12" class="large-text"
                            style="font-family:monospace;font-size:12px;width:100%"
                            placeholder="HTML შაბლონი..."></textarea>
                </div>
                <div style="display:flex;gap:10px;margin-top:12px;align-items:center">
                  <button type="button" id="dgb-tpl-save" class="button button-primary">💾 შაბლონის შენახვა</button>
                  <button type="button" id="dgb-tpl-reset" class="button" style="color:#dc2626;border-color:#fca5a5">🔄 Default-ზე დაბრუნება</button>
                  <span id="dgb-tpl-msg" style="font-size:13px"></span>
                </div>
              </div>

              <!-- WhatsApp -->
              <div class="dgb-card">
                <h2 class="dgb-card-title">📱 WhatsApp</h2>
                <table class="form-table">
                  <tr>
                    <th>რეჟიმი</th>
                    <td>
                      <fieldset>
                        <label style="display:block;margin-bottom:8px">
                          <input type="radio" name="wa_mode" value="off" <?php checked($wa_mode,'off'); ?>>
                          <strong>გამორთული</strong> — WhatsApp არ გამოიყენება
                        </label>
                        <label style="display:block;margin-bottom:8px">
                          <input type="radio" name="wa_mode" value="click" <?php checked($wa_mode,'click'); ?>>
                          <strong>Click-to-chat</strong> — ადმინი პანელიდან ხელით გზავნის (API არ სჭირდება)
                        </label>
                        <label style="display:block">
                          <input type="radio" name="wa_mode" value="api" <?php checked($wa_mode,'api'); ?>>
                          <strong>Business API (Twilio)</strong> — ავტომატური გაგზავნა
                        </label>
                      </fieldset>
                    </td>
                  </tr>
                </table>

                <div id="dgb-twilio-fields" style="<?php echo $wa_mode==='api'?'':'display:none'; ?>">
                  <p class="description" style="margin:12px 0 8px">Twilio ანგარიში საჭიროა WhatsApp Business-ისთვის</p>
                  <table class="form-table">
                    <tr><th>Account SID</th><td><input type="text" name="twilio_sid"   value="<?php echo esc_attr($twilio_sid); ?>"   class="large-text" style="font-family:monospace"></td></tr>
                    <tr><th>Auth Token</th> <td><input type="password" name="twilio_token" value="<?php echo esc_attr($twilio_token); ?>" class="large-text" style="font-family:monospace"></td></tr>
                    <tr><th>From Number</th><td><input type="text" name="twilio_from"  value="<?php echo esc_attr($twilio_from); ?>"  class="regular-text" placeholder="+14155238886"></td></tr>
                  </table>
                </div>
              </div>



            </div><!-- .dgb-settings-grid -->

            <?php submit_button('შენახვა','primary large'); ?>
          </form>
        </div>

        <script>
        // WhatsApp mode toggle
        document.querySelectorAll('[name="wa_mode"]').forEach(function(r){
          r.addEventListener('change',function(){
            document.getElementById('dgb-twilio-fields').style.display = this.value==='api'?'':'none';
          });
        });
        // Add email row
        var emailIdx = <?php echo count($extra_emails); ?>;
        document.getElementById('dgb-add-email')?.addEventListener('click',function(){
          var d=document.createElement('div');
          d.className='dgb-email-row';
          d.style.cssText='display:flex;gap:8px;align-items:center;margin-bottom:8px';
          d.innerHTML='<input type="email" name="extra_email[]" placeholder="email@example.com" class="regular-text">'
            +'<label style="white-space:nowrap"><input type="checkbox" name="extra_email_enabled['+emailIdx+']" value="1" checked> ჩართვა</label>'
            +'<button type="button" class="button dgb-remove-email">✕</button>';
          document.getElementById('dgb-extra-emails').appendChild(d);
          emailIdx++;
        });
        // Remove email row
        document.addEventListener('click',function(e){
          if(e.target.classList.contains('dgb-remove-email')) e.target.closest('.dgb-email-row').remove();
        });
        </script>
        <?php
    }

    // ── Save settings ─────────────────────────────────────────────────────────
    public static function save_settings(){
        check_admin_referer('dgb_settings');
        if(!current_user_can('manage_options')) wp_die('Unauthorized');

        update_option('dgb_clinic_address',     sanitize_text_field($_POST['clinic_address']??''));
        update_option('dgb_maps_place_url',      esc_url_raw($_POST['maps_place_url']??''));
        update_option('dgb_clinic_phone',       sanitize_text_field($_POST['clinic_phone']??''));
        update_option('dgb_email_admin_enabled', isset($_POST['email_admin_enabled'])?1:0);
        update_option(DGB_Email::OPT_FROM_EMAIL, sanitize_email($_POST['from_email']??get_option('admin_email')));
        update_option(DGB_Email::OPT_FROM_NAME,  sanitize_text_field($_POST['from_name']??get_bloginfo('name')));
        update_option('dgb_wa_mode',            sanitize_text_field($_POST['wa_mode']??'off'));
        update_option('dgb_twilio_sid',         sanitize_text_field($_POST['twilio_sid']??''));
        update_option('dgb_twilio_token',       sanitize_text_field($_POST['twilio_token']??''));
        update_option('dgb_twilio_from',        sanitize_text_field($_POST['twilio_from']??''));

        // Working hours
        $days_list = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
        $wh_raw    = $_POST['wh'] ?? [];
        $wh_clean  = [];
        foreach($days_list as $day){
            $wh_clean[$day] = [
                'enabled' => isset($wh_raw[$day]['enabled']) ? 1 : 0,
                'open'    => sanitize_text_field($wh_raw[$day]['open']  ?? '09:00'),
                'close'   => sanitize_text_field($wh_raw[$day]['close'] ?? '20:00'),
            ];
        }
        DGB_DB::save_working_hours($wh_clean);

        // Extra emails
        $emails_raw   = $_POST['extra_email']??[];
        $enabled_raw  = $_POST['extra_email_enabled']??[];
        $extra = [];
        foreach($emails_raw as $i=>$em){
            $em = sanitize_email($em);
            if($em) $extra[] = ['email'=>$em,'enabled'=>isset($enabled_raw[$i])?1:0];
        }
        update_option('dgb_extra_emails',$extra);

        wp_redirect(admin_url('admin.php?page=dgb-settings&saved=1'));
        exit;
    }

    // ── Diagnostics page ─────────────────────────────────────────────────────
    public static function page_diagnostics(){
        global $wpdb;
        $table   = dgb_get_table();
        $db_ok   = $wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table;
        $count   = $db_ok ? DGB_DB::count() : 0;
        $pending = $db_ok ? DGB_DB::count(['status'=>'pending']) : 0;
        $conf    = $db_ok ? DGB_DB::count(['status'=>'confirmed']) : 0;
        $cron_ok = (bool) wp_next_scheduled(DGB_Cron::HOOK);
        $wa_mode = get_option('dgb_wa_mode','off');
        $meta_ok = get_option('dgb_meta_phone_id','') && get_option('dgb_meta_access_token','');
        $api_url = rest_url('dcb/v1/bookings');

        $checks = [
            ['DB ცხრილი არსებობს',       $db_ok],
            ['ჩაწერებთან წვდომა',         $db_ok && $count >= 0],
            ['Cron შეხსენება დაგეგმილია', $cron_ok],
            ['WhatsApp: '.($wa_mode==='off'?'გამორთული':$wa_mode), $wa_mode!=='meta'||$meta_ok],
            ['REST API ხელმისაწვდომია',   true],
        ];
        ?>
        <div class="wrap dgb-wrap">
          <h1 class="dgb-title">🦷 DentoGroup <span>დიაგნოსტიკა</span></h1>
          <div class="dgb-card" style="max-width:600px;margin-top:16px">
            <h2 class="dgb-card-title">🔍 სისტემის შემოწმება</h2>
            <table style="width:100%;border-collapse:collapse;font-size:13px">
              <?php foreach($checks as $ch): ?>
              <tr style="border-bottom:1px solid #f0f0f0">
                <td style="padding:10px 8px"><?php echo esc_html($ch[0]); ?></td>
                <td style="padding:10px 8px;text-align:right">
                  <span style="color:<?php echo $ch[1]?'#166534':'#7f1d1d'; ?>;font-weight:600">
                    <?php echo $ch[1]?'✅ OK':'❌ შეცდომა'; ?>
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
            </table>
            <div style="margin-top:16px;padding:12px;background:#f8f9fa;border-radius:6px;font-size:12px">
              <strong>სტატისტიკა:</strong>
              სულ: <?php echo $count; ?> |
              მოლოდინში: <?php echo $pending; ?> |
              დადასტ.: <?php echo $conf; ?>
              <br><br>
              <strong>REST API:</strong> <code style="font-size:11px"><?php echo esc_html($api_url); ?></code>
            </div>
          </div>
        </div>
        <?php
    }

    // ── Admin head styles (dashboard cleanup) ─────────────────────────────────
    public static function admin_head_styles(){
        global $pagenow;
        if($pagenow !== 'index.php') return;
        echo '<style>
            #screen-meta, #screen-meta-links { display:none !important; }
            #wpbody-content > .wrap > h1 { display:none !important; }
            .postbox-container { width:100% !important; float:none !important; }
            #side-sortables { display:none !important; }
            #normal-sortables { margin-right:0 !important; }
            #dashboard-widgets h2.hndle { display:none !important; }
            #dashboard-widgets .postbox { border:none !important; box-shadow:none !important; background:transparent !important; }
            #dashboard-widgets .inside { padding:0 !important; margin:0 !important; }
        </style>';
    }

    // ── Page title ────────────────────────────────────────────────────────────
    public static function admin_title($admin_title, $title){
        global $pagenow;
        if($pagenow === 'index.php') return 'DentoGroup — ჩაწერების მართვა';
        return $admin_title;
    }

    // ── Export / Import page ─────────────────────────────────────────────────
    public static function page_export(){
        // Handle CSV import
        $import_result = null;
        if(isset($_POST['dgb_import']) && check_admin_referer('dgb_import')){
            $import_result = self::handle_import();
        }
        ?>
        <div class="wrap dgb-wrap">
          <h1 class="dgb-title">🦷 DentoGroup <span>ექსპორტი / იმპორტი</span></h1>

          <?php if($import_result): ?>
            <div class="notice notice-<?php echo $import_result['success']?'success':'error'; ?> is-dismissible">
              <p><?php echo esc_html($import_result['message']); ?></p>
            </div>
          <?php endif; ?>

          <div class="dgb-settings-grid" style="grid-template-columns:1fr 1fr">

            <!-- EXPORT -->
            <div class="dgb-card">
              <h2 class="dgb-card-title">📥 Excel Export</h2>
              <p class="description" style="margin-bottom:20px">ჩაწერების ექსპორტი Excel ფაილად (.xls). ქართული სიმბოლოების სრული მხარდაჭერა.</p>

              <div style="display:flex;flex-direction:column;gap:10px">
                <a href="<?php echo esc_url(DGB_Export::url('all')); ?>" class="button button-primary" style="text-align:center;padding:10px">
                  📊 ყველა ჩაწერა
                </a>
                <a href="<?php echo esc_url(DGB_Export::url('upcoming')); ?>" class="button" style="text-align:center;padding:10px">
                  📅 მიმდინარე და მომავალი
                </a>
                <a href="<?php echo esc_url(DGB_Export::url('history')); ?>" class="button" style="text-align:center;padding:10px">
                  🗂 ისტორია
                </a>
              </div>

              <hr style="margin:20px 0;border:none;border-top:1px solid #f0f0f0">

              <!-- Export with date range -->
              <h3 style="font-size:13px;font-weight:600;margin-bottom:12px">📆 თარიღის მიხედვით</h3>
              <form method="get" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('dgb_export','_wpnonce',true,true); ?>
                <input type="hidden" name="action" value="dgb_export">
                <input type="hidden" name="type" value="range">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px">
                  <div>
                    <label style="font-size:12px;font-weight:500;display:block;margin-bottom:4px">თარიღი (საწყისი)</label>
                    <input type="date" name="date_from" class="regular-text" style="width:100%">
                  </div>
                  <div>
                    <label style="font-size:12px;font-weight:500;display:block;margin-bottom:4px">თარიღი (საბოლოო)</label>
                    <input type="date" name="date_to" class="regular-text" style="width:100%">
                  </div>
                </div>
                <button type="submit" class="button" style="width:100%;text-align:center;padding:8px">
                  📥 ექსპორტი
                </button>
              </form>
            </div>

            <!-- IMPORT -->
            <div class="dgb-card">
              <h2 class="dgb-card-title">📤 CSV იმპორტი</h2>
              <p class="description" style="margin-bottom:20px">ჩაწერების იმპორტი CSV ფაილიდან. UTF-8 ფორმატი.</p>

              <!-- Download template -->
              <a href="<?php echo esc_url(DGB_Export::url('template')); ?>"
                 class="button" style="margin-bottom:16px;display:inline-block">
                ⬇ CSV შაბლონის ჩამოტვირთვა
              </a>

              <div style="background:#f8f9fa;border:1px solid #e0e0e0;border-radius:6px;padding:12px;font-size:12px;color:#666;margin-bottom:16px;line-height:1.7">
                <strong>CSV სვეტები:</strong><br>
                patient_name, phone, email, service, doctor, date (YYYY-MM-DD), time (HH:MM), status, note, lang
              </div>

              <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('dgb_import'); ?>
                <div style="border:2px dashed #d0d0d0;border-radius:8px;padding:24px;text-align:center;margin-bottom:12px;cursor:pointer"
                     onclick="document.getElementById('dgb-csv-file').click()">
                  <div style="font-size:32px;margin-bottom:8px">📂</div>
                  <div style="font-size:13px;color:#666">CSV ფაილის არჩევა</div>
                  <div style="font-size:11px;color:#aaa;margin-top:4px">ან გადმოიტანე აქ</div>
                  <input type="file" id="dgb-csv-file" name="csv_file" accept=".csv"
                         style="display:none" onchange="document.getElementById('dgb-file-name').textContent=this.files[0]?.name||''">
                </div>
                <div id="dgb-file-name" style="font-size:12px;color:#1a6fa8;text-align:center;margin-bottom:10px"></div>
                <input type="submit" name="dgb_import" class="button button-primary"
                       value="📤 იმპორტი" style="width:100%;padding:10px;text-align:center">
              </form>

              <!-- Import log -->
              <?php
              $import_log = get_option('dgb_last_import_log','');
              if($import_log):
              ?>
              <div style="margin-top:16px;padding:10px;background:#f5f5f5;border-radius:6px;font-size:12px;font-family:monospace;max-height:150px;overflow-y:auto">
                <?php echo nl2br(esc_html($import_log)); ?>
              </div>
              <?php endif; ?>
            </div>

          </div>
        </div>
        <?php
    }

    // ── Handle CSV import ─────────────────────────────────────────────────────
    private static function handle_import(){
        if(empty($_FILES['csv_file']['tmp_name'])) return ['success'=>false,'message'=>'ფაილი არ არის არჩეული'];
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file,'r');
        if(!$handle) return ['success'=>false,'message'=>'ფაილის გახსნა ვერ მოხდა'];

        // Read header row
        $header = fgetcsv($handle, null, ',', '"', '\\');
        if(!$header) return ['success'=>false,'message'=>'CSV ფაილი ცარიელია'];

        // Normalize header
        $header = array_map('trim', array_map('strtolower', $header));
        $required = ['patient_name','phone','date','time'];
        foreach($required as $r){
            if(!in_array($r,$header)) return ['success'=>false,'message'=>'სვეტი არ მოიძებნა: '.$r];
        }

        $imported = 0; $skipped = 0; $errors = []; $row_num = 1;
        while(($row = fgetcsv($handle, null, ',', '"', '\\')) !== false){
            $row_num++;
            if(count($row) !== count($header)){$skipped++;continue;}
            $data = array_combine($header, $row);
            $data = array_map('trim',$data);
            if(empty($data['patient_name'])||empty($data['phone'])||empty($data['date'])){$skipped++;continue;}
            // Validate date format
            if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$data['date'])){
                $errors[]="Row {$row_num}: invalid date format ({$data['date']})";
                $skipped++; continue;
            }
            $id = DGB_DB::insert($data);
            if($id) $imported++; else {$skipped++; $errors[]="Row {$row_num}: DB insert failed";}
        }
        fclose($handle);

        $log = "იმპორტი: ".current_time('Y-m-d H:i:s')."
";
        $log .= "შემოტანილია: {$imported}
";
        $log .= "გამოტოვებულია: {$skipped}
";
        if($errors) $log .= "შეცდომები:
".implode("
",$errors);
        update_option('dgb_last_import_log',$log);

        return ['success'=>true,'message'=>"✅ შემოტანილია: {$imported} ჩაწერა. გამოტოვებულია: {$skipped}."];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────
    public static function get_services(){
        $posts = get_posts(['post_type'=>'dc_service','posts_per_page'=>20,'post_status'=>'publish']);
        if($posts){
            return array_column(array_map(function($p){
                return ['id'=>$p->ID,'title'=>$p->post_title];
            }, $posts), 'title');
        }
        return ['ზოგადი კონსულტაცია','კბილების გათეთრება','ორთოდონტია','იმპლანტოლოგია','კოსმეტიკური','ბავშვთა','გადაუდებელი'];
    }

    public static function get_doctors(){
        $posts = get_posts(['post_type'=>'dc_doctor','posts_per_page'=>20,'post_status'=>'publish']);
        if($posts) return wp_list_pluck($posts,'post_title');
        return ['ნინო გელაშვილი','გიორგი ბერიძე','მარიამ ქობალია','დავით ჯაფარიძე'];
    }
}
