<?php
/**
 * Template Part: Doctors Grid — Carousel for 5+ doctors
 * @package DentoGroup
 */
$lang = dentogroup_get_current_language();
$doctors_query = new WP_Query(array('post_type'=>'dc_doctor','posts_per_page'=>-1,'post_status'=>'publish','orderby'=>'menu_order','order'=>'ASC'));

$doctors = array();
if($doctors_query->have_posts()):
    while($doctors_query->have_posts()): $doctors_query->the_post();
        $spec = get_post_meta(get_the_ID(),'_dc_specialty_'.$lang,true) ?: get_post_meta(get_the_ID(),'_dc_specialty_ka',true);
        $exp  = get_post_meta(get_the_ID(),'_dc_experience',true);
        ob_start();
        if(has_post_thumbnail()) the_post_thumbnail('dentogroup-team',array('loading'=>'lazy','alt'=>get_the_title()));
        else echo '<div class="doctor-avatar"><span>'.esc_html(mb_substr(get_the_title(),0,1)).'</span></div>';
        $photo = ob_get_clean();
        $doctors[] = array('name'=>get_the_title(),'specialty'=>$spec,'experience'=>$exp,'permalink'=>get_permalink(),'photo'=>$photo);
    endwhile;
    wp_reset_postdata();
else:
    $fb = array(
        array(dc_text('ნინო გელაშვილი','Nino Gelashvili','Нино Гелашвили'),dc_text('ორთოდონტი','Orthodontist','Ортодонт'),'12'),
        array(dc_text('გიორგი ბერიძე','Giorgi Beridze','Гиорги Беридзе'),dc_text('იმპლანტოლოგი','Implantologist','Имплантолог'),'15'),
        array(dc_text('მარიამ ქობალია','Mariam Kobalia','Мариам Кобалиа'),dc_text('ბავშვთა სტომ.','Pediatric Dentist','Детский стоматолог'),'9'),
        array(dc_text('დავით ჯაფარიძე','David Japaridze','Давид Джапаридзе'),dc_text('კოსმეტიკური სტომ.','Cosmetic Dentist','Косметолог'),'11'),
        array(dc_text('ანა კოპალიანი','Ana Kopaliani','Ана Копалиани'),dc_text('პაროდონტოლოგი','Periodontist','Пародонтолог'),'8'),
        array(dc_text('ლუკა მესხიშვილი','Luka Meskhishvili','Лука Месхишвили'),dc_text('ქირურგ-სტომ.','Oral Surgeon','Хирург-стоматолог'),'10'),
    );
    foreach($fb as $f) $doctors[]=array('name'=>$f[0],'specialty'=>$f[1],'experience'=>$f[2],'permalink'=>'#','photo'=>'<div class="doctor-avatar"><span>'.esc_html(mb_substr($f[0],0,1)).'</span></div>');
endif;

$total = count($doctors);
$use_slider = $total > 4;
$slider_id  = 'dg-slider-'.wp_rand(1000,9999);
?>

<?php if($use_slider): ?>
<div class="dg-slider-wrap" id="<?php echo esc_attr($slider_id); ?>">
  <div class="dg-slider-viewport">
    <div class="dg-slider-track">
      <?php foreach($doctors as $doc): ?>
      <div class="dg-slide">
        <article class="card doctor-card">
          <div class="doctor-photo"><?php echo $doc['photo']; ?></div>
          <div class="doctor-info">
            <h3 class="doctor-name"><?php echo esc_html($doc['name']); ?></h3>
            <?php if($doc['specialty']): ?><p class="doctor-specialty"><?php echo esc_html($doc['specialty']); ?></p><?php endif; ?>
            <?php if($doc['experience']): ?><p class="doctor-experience"><?php echo esc_html($doc['experience'].' '.dc_text('წ.','yrs','лет')); ?></p><?php endif; ?>
            <a href="<?php echo esc_url($doc['permalink']); ?>" class="doctor-link"><?php echo esc_html(dc_text('პროფილი','Profile','Профиль')); ?></a>
          </div>
        </article>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="dg-slider-controls">
    <button class="dg-btn-prev" aria-label="<?php echo esc_attr(dc_text('წინა','Previous','Назад')); ?>">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
    </button>
    <div class="dg-dots">
      <?php $pages=max(1,$total-3); for($i=0;$i<$pages;$i++): ?>
      <button class="dg-dot<?php echo $i===0?' dg-dot--active':''; ?>" data-idx="<?php echo $i; ?>"></button>
      <?php endfor; ?>
    </div>
    <button class="dg-btn-next" aria-label="<?php echo esc_attr(dc_text('შემდეგი','Next','Далее')); ?>">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
    </button>
  </div>
  <p class="dg-counter"><span class="dg-cc">1</span>–<span class="dg-ce">4</span> / <?php echo $total; ?></p>
</div>

<style>
.dg-slider-wrap{position:relative;padding-bottom:48px}
.dg-slider-viewport{overflow:hidden;border-radius:12px}
.dg-slider-track{display:flex;transition:transform .4s cubic-bezier(.4,0,.2,1);will-change:transform}
.dg-slide{flex:0 0 25%;padding:0 8px;box-sizing:border-box}
.dg-slider-controls{display:flex;align-items:center;justify-content:center;gap:16px;margin-top:20px}
.dg-btn-prev,.dg-btn-next{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--dc-primary,#1a6fa8);background:#fff;color:var(--dc-primary,#1a6fa8);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s;flex-shrink:0}
.dg-btn-prev:hover,.dg-btn-next:hover{background:var(--dc-primary,#1a6fa8);color:#fff}
.dg-btn-prev:disabled,.dg-btn-next:disabled{opacity:.35;cursor:default}
.dg-dots{display:flex;gap:6px;align-items:center}
.dg-dot{width:8px;height:8px;border-radius:50%;border:none;background:#d0d0d0;cursor:pointer;padding:0;transition:all .2s}
.dg-dot--active{background:var(--dc-primary,#1a6fa8);width:22px;border-radius:4px}
.dg-counter{text-align:center;font-size:12px;color:#aaa;margin-top:8px;position:absolute;bottom:0;width:100%}
@media(max-width:1024px){.dg-slide{flex:0 0 33.333%}}
@media(max-width:768px){.dg-slide{flex:0 0 50%}}
@media(max-width:480px){.dg-slide{flex:0 0 100%}}
</style>

<script>
(function(){
  var wrap  = document.getElementById('<?php echo esc_js($slider_id); ?>');
  if(!wrap) return;
  var track = wrap.querySelector('.dg-slider-track');
  var dots  = wrap.querySelectorAll('.dg-dot');
  var prev  = wrap.querySelector('.dg-btn-prev');
  var next  = wrap.querySelector('.dg-btn-next');
  var cc    = wrap.querySelector('.dg-cc');
  var ce    = wrap.querySelector('.dg-ce');
  var total = <?php echo $total; ?>;
  var cur   = 0;

  function visible(){
    var w=wrap.offsetWidth;
    if(w>=900) return 4;
    if(w>=600) return 3;
    if(w>=420) return 2;
    return 1;
  }

  function go(idx){
    var v=visible(), max=Math.max(0,total-v);
    cur=Math.max(0,Math.min(idx,max));
    var pct=(100/v)*cur;
    track.style.transform='translateX(-'+pct+'%)';
    dots.forEach(function(d,i){d.classList.toggle('dg-dot--active',i===cur);});
    if(cc) cc.textContent=cur+1;
    if(ce) ce.textContent=Math.min(cur+v,total);
    if(prev) prev.disabled=cur===0;
    if(next) next.disabled=cur>=max;
  }

  prev && prev.addEventListener('click',function(){go(cur-1);});
  next && next.addEventListener('click',function(){go(cur+1);});
  dots.forEach(function(d){d.addEventListener('click',function(){go(parseInt(d.dataset.idx));});});

  // Touch/swipe support
  var startX=0;
  track.addEventListener('touchstart',function(e){startX=e.touches[0].clientX;},{passive:true});
  track.addEventListener('touchend',function(e){
    var dx=startX-e.changedTouches[0].clientX;
    if(Math.abs(dx)>50){dx>0?go(cur+1):go(cur-1);}
  },{passive:true});

  // Responsive resize
  var resizeT;
  window.addEventListener('resize',function(){clearTimeout(resizeT);resizeT=setTimeout(function(){go(cur);},150);});

  go(0);

  // Auto-rotate every 4 seconds
  var autoPlay = setInterval(function(){
    var v=visible(), max=Math.max(0,total-v);
    go(cur < max ? cur+1 : 0);
  }, 4000);

  // Pause on hover/touch
  wrap.addEventListener('mouseenter', function(){ clearInterval(autoPlay); });
  wrap.addEventListener('mouseleave', function(){
    autoPlay = setInterval(function(){
      var v=visible(), max=Math.max(0,total-v);
      go(cur < max ? cur+1 : 0);
    }, 4000);
  });
  wrap.addEventListener('touchstart', function(){ clearInterval(autoPlay); }, {passive:true});
})();
</script>

<?php else: ?>
<div class="doctors-grid grid-<?php echo min($total,4); ?>">
  <?php foreach($doctors as $doc): ?>
  <article class="card doctor-card">
    <div class="doctor-photo"><?php echo $doc['photo']; ?></div>
    <div class="doctor-info">
      <h3 class="doctor-name"><?php echo esc_html($doc['name']); ?></h3>
      <?php if($doc['specialty']): ?><p class="doctor-specialty"><?php echo esc_html($doc['specialty']); ?></p><?php endif; ?>
      <?php if($doc['experience']): ?><p class="doctor-experience"><?php echo esc_html($doc['experience'].' '.dc_text('წ. გამოცდილება','yrs exp.','лет опыта')); ?></p><?php endif; ?>
      <a href="<?php echo esc_url($doc['permalink']); ?>" class="doctor-link"><?php echo esc_html(dc_text('პროფილი','View Profile','Профиль')); ?></a>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
