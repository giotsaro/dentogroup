<?php
/**
 * Booking Form — connected to dentogroup-booking plugin
 * @package DentoGroup
 */
$plugin_active = is_plugin_active('dentogroup-booking/dentogroup-booking.php');
?>
<form id="dentogroup-booking-form" class="booking-form" novalidate>
  <?php wp_nonce_field('dentogroup_booking_nonce','_booking_nonce'); ?>
  <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
  <input type="hidden" name="lang" value="<?php echo esc_attr(dentogroup_get_current_language()); ?>">

  <div class="form-row form-row--2col">
    <div class="form-group">
      <label class="form-label" for="b-fname"><?php echo esc_html(dc_text('სახელი *','First Name *','Имя *')); ?></label>
      <input type="text" id="b-fname" name="fname" class="form-control" required autocomplete="given-name"
             placeholder="<?php echo esc_attr(dc_text('სახელი','John','Иван')); ?>">
    </div>
    <div class="form-group">
      <label class="form-label" for="b-lname"><?php echo esc_html(dc_text('გვარი','Last Name','Фамилия')); ?></label>
      <input type="text" id="b-lname" name="lname" class="form-control" autocomplete="family-name"
             placeholder="<?php echo esc_attr(dc_text('გვარი','Doe','Иванов')); ?>">
    </div>
  </div>

  <div class="form-row form-row--2col">
    <div class="form-group">
      <label class="form-label" for="b-phone"><?php echo esc_html(dc_text('ტელეფონი *','Phone *','Телефон *')); ?></label>
      <input type="tel" id="b-phone" name="phone" class="form-control" required autocomplete="tel" placeholder="+995 599 20 33 55">
    </div>
    <div class="form-group">
      <label class="form-label" for="b-email"><?php echo esc_html(dc_text('ელ-ფოსტა','Email','Эл. почта')); ?></label>
      <input type="email" id="b-email" name="email" class="form-control" autocomplete="email" placeholder="name@example.com">
    </div>
  </div>

  <div class="form-group">
    <label class="form-label" for="b-service"><?php echo esc_html(dc_text('სერვისი','Service','Услуга')); ?></label>
    <select id="b-service" name="service" class="form-control">
      <option value=""><?php echo esc_html(dc_text('სერვისის არჩევა...','Select a service...','Выберите услугу...')); ?></option>
      <?php
      $services = get_posts(array('post_type'=>'dc_service','posts_per_page'=>20,'post_status'=>'publish'));
      foreach($services as $s){
        $title = get_post_meta($s->ID,'_service_title_'.dentogroup_get_current_language(),true) ?: $s->post_title;
        echo '<option value="'.esc_attr($s->post_title).'">'.esc_html($title).'</option>';
      }
      if(!$services){
        $defaults = array(dc_text('ზოგადი კონსულტაცია','General Consultation','Общая консультация'),dc_text('კბილების გათეთრება','Teeth Whitening','Отбеливание'),dc_text('ორთოდონტია','Orthodontics','Ортодонтия'),dc_text('იმპლანტოლოგია','Implantology','Имплантология'),dc_text('კოსმეტიკური','Cosmetic','Косметическая'),dc_text('ბავშვთა','Pediatric','Детская'));
        foreach($defaults as $d) echo '<option value="'.esc_attr($d).'">'.esc_html($d).'</option>';
      }
      ?>
    </select>
  </div>

  <div class="form-row form-row--2col">
    <div class="form-group">
      <label class="form-label" for="b-date"><?php echo esc_html(dc_text('სასურველი თარიღი','Preferred Date','Предпочтительная дата')); ?></label>
      <input type="date" id="b-date" name="date" class="form-control" required
             min="<?php echo esc_attr(date('Y-m-d',strtotime('+1 day'))); ?>">
    </div>
    <div class="form-group">
      <label class="form-label" for="b-time"><?php echo esc_html(dc_text('სასურველი დრო','Preferred Time','Предпочтительное время')); ?></label>
      <select id="b-time" name="time" class="form-control">
        <?php
        $wh = get_option('dg_working_hours', array());
        if(!$wh) $wh = array('monday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1));
        $open = $close = '';
        foreach($wh as $day => $info){
          if(!empty($info['enabled'])){
            $open = $info['open'];
            $close = $info['close'];
            break;
          }
        }
        if(!$open) $open = '10:00';
        if(!$close) $close = '20:00';
        $times = array();
        $current = strtotime($open);
        $end = strtotime($close);
        while($current < $end){
          $times[] = date('H:i', $current);
          $current = strtotime('+30 minutes', $current);
        }
        foreach($times as $t) echo '<option value="'.esc_attr($t).'">'.esc_html($t).'</option>';
        ?>
      </select>
    </div>
  </div>

  <div class="form-group">
    <label class="form-label" for="b-note"><?php echo esc_html(dc_text('შენიშვნა','Additional Notes','Примечание')); ?></label>
    <textarea id="b-note" name="note" class="form-control" rows="2"
              placeholder="<?php echo esc_attr(dc_text('ნებისმიერი დამატებითი ინფო...','Any additional info...','Любая дополнительная информация...')); ?>"></textarea>
  </div>

  <div class="form-group form-consent">
    <label class="consent-label">
      <input type="checkbox" name="consent" required>
      <span><?php echo esc_html(dc_text('ვეთანხმები კონფიდენციალობის პოლიტიკას','I agree to the Privacy Policy','Согласен с политикой конфиденциальности')); ?></span>
    </label>
  </div>

  <div id="booking-status" class="booking-status" role="alert" aria-live="polite" hidden></div>

  <button type="submit" class="btn btn-accent booking-submit" id="booking-submit">
    <span class="btn-text"><?php echo esc_html(dc_text('ვიზიტის დაჯავშნა','Book Appointment','Записаться на приём')); ?></span>
    <span class="btn-loading" hidden><?php echo esc_html(dc_text('გაგზავნა...','Sending...','Отправка...')); ?></span>
  </button>
</form>

<script>
(function(){
  var form = document.getElementById('dentogroup-booking-form');
  if(!form) return;
  var btn     = document.getElementById('booking-submit');
  var btnText = btn ? btn.querySelector('.btn-text') : null;
  var btnLoad = btn ? btn.querySelector('.btn-loading') : null;
  var statusEl = document.getElementById('booking-status');
  var API = (window.dentogroupData && window.dentogroupData.pluginActive)
            ? window.dentogroupData.apiBase + 'public/book'
            : '<?php echo esc_js(admin_url("admin-ajax.php")); ?>';
  var usePlugin = window.dentogroupData && window.dentogroupData.pluginActive;

  function showStatus(msg, type){
    if(!statusEl) return;
    statusEl.textContent = msg;
    statusEl.className = 'booking-status ' + type;
    statusEl.hidden = false;
    if(type==='success') setTimeout(function(){statusEl.hidden=true;},7000);
  }

  form.addEventListener('submit', async function(e){
    e.preventDefault();
    var fname = form.querySelector('[name="fname"]').value.trim();
    var phone = form.querySelector('[name="phone"]').value.trim();
    var consent = form.querySelector('[name="consent"]').checked;
    if(!fname || !phone){ showStatus('<?php echo esc_js(dc_text("სახელი და ტელეფონი სავალდებულოა","Name and phone are required","Имя и телефон обязательны")); ?>', 'error'); return; }
    if(!consent){ showStatus('<?php echo esc_js(dc_text("დაეთანხმეთ პოლიტიკას","Please accept the policy","Примите политику")); ?>', 'error'); return; }
    if(btn) btn.disabled = true;
    if(btnText) btnText.hidden = true;
    if(btnLoad) btnLoad.hidden = false;
    statusEl && (statusEl.hidden = true);

    var lname = form.querySelector('[name="lname"]').value.trim();
    var body = {
      patient_name: (fname + ' ' + lname).trim(),
      phone:    phone,
      email:    form.querySelector('[name="email"]').value.trim(),
      service:  form.querySelector('[name="service"]').value,
      date:     form.querySelector('[name="date"]').value,
      time:     form.querySelector('[name="time"]').value,
      note:     form.querySelector('[name="note"]').value,
      lang:     form.querySelector('[name="lang"]').value,
      nonce:    form.querySelector('[name="_booking_nonce"]').value,
      website:  form.querySelector('[name="website"]').value,
    };

    try {
      // No X-WP-Nonce: the public endpoint needs no login, and a nonce made
      // for another action makes WordPress reject the request (403).
      var headers = {'Content-Type':'application/json'};

      var payload = usePlugin ? JSON.stringify(body) : JSON.stringify(Object.assign({action:'dentogroup_booking'},body));
      var r = await fetch(usePlugin ? API : '<?php echo esc_js(admin_url("admin-ajax.php")); ?>', {method:'POST',headers:headers,body:payload,credentials:'same-origin'});
      var d = await r.json();
      if((d.success === true) || (d.success === undefined && r.ok)){
        showStatus(d.message || '<?php echo esc_js(dc_text("ვიზიტი დაჯავშნილია! მალე დაგიკავშირდებით.","Appointment booked! We'll contact you soon.","Запись принята! Мы свяжемся с вами.")); ?>', 'success');
        form.reset();
      } else {
        showStatus(d.message || d.data && d.data.message || '<?php echo esc_js(dc_text("შეცდომა. სცადეთ ხელახლა.","Error. Please try again.","Ошибка. Попробуйте снова.")); ?>', 'error');
      }
    } catch(err){
      showStatus('<?php echo esc_js(dc_text("კავშირის შეცდომა.","Connection error.","Ошибка соединения.")); ?>', 'error');
    }
    if(btn) btn.disabled = false;
    if(btnText) btnText.hidden = false;
    if(btnLoad) btnLoad.hidden = true;
  });
})();
</script>
