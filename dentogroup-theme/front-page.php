<?php
/**
 * Front Page Template
 * @package DentoGroup
 */
get_header();
$lang        = dentogroup_get_current_language();
$hero_image  = get_theme_mod('dg_hero_image','');
$hero_titles = array(
    'ka' => get_theme_mod('dg_hero_title_ka','თქვენი ღიმილი — <em>ჩვენი სიამაყე</em>'),
    'en' => get_theme_mod('dg_hero_title_en','Your Smile — <em>Our Pride</em>'),
    'ru' => get_theme_mod('dg_hero_title_ru','Ваша улыбка — <em>Наша гордость</em>'),
);
$hero_title = $hero_titles[$lang] ?? $hero_titles['ka'];
?>

<!-- HERO -->
<section class="hero-section" id="hero">
  <div class="container">
    <div class="hero-inner">
      <div class="hero-content">
        <div class="badge badge-accent hero-badge">
          <span aria-hidden="true">✓</span>
          <?php echo esc_html(get_theme_mod('dg_hero_badge',dc_text('ISO 9001 სერტიფიცირებული','ISO 9001 Certified','Сертифицировано ISO 9001'))); ?>
        </div>
        <h1 class="hero-title"><?php echo wp_kses($hero_title,array('em'=>array(),'strong'=>array(),'br'=>array())); ?></h1>
        <p class="hero-subtitle"><?php echo esc_html(dc_text(
            'თანამედროვე სტომატოლოგია — უმაღლესი სტანდარტებით და მეტი კომფორტით.',
            'Modern dentistry performed to the highest standards with maximum comfort.',
            'Современная стоматология по высшим стандартам с максимальным комфортом.'
        )); ?></p>
        <div class="hero-buttons">
          <a href="tel:+995599203355" class="btn btn-primary">+995 599 20 33 55</a>
          <a href="#services" class="btn btn-outline"><?php echo esc_html(dc_text('სერვისები →','Our Services →','Услуги →')); ?></a>
        </div>
        <div class="hero-stats">
          <div class="stat-item"><span class="stat-num">2,400+</span><span class="stat-label"><?php echo esc_html(dc_text('კმაყოფილი პაციენტი','Happy Patients','Довольных пациентов')); ?></span></div>
          <div class="stat-divider" aria-hidden="true"></div>
          <div class="stat-item"><span class="stat-num">15+</span><span class="stat-label"><?php echo esc_html(dc_text('გამოცდილების წელი','Years Experience','Лет опыта')); ?></span></div>
          <div class="stat-divider" aria-hidden="true"></div>
          <div class="stat-item"><span class="stat-num">12</span><span class="stat-label"><?php echo esc_html(dc_text('სპეციალისტი','Specialists','Специалистов')); ?></span></div>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <?php if($hero_image): ?>
          <div class="hero-image-wrapper"><img src="<?php echo esc_url($hero_image); ?>" alt="" class="hero-image" loading="eager"></div>
        <?php else: ?>
          <div class="hero-illustration"><div class="hero-circle-bg">
            <svg viewBox="0 0 200 240" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M60 70C60 50 75 38 100 38C125 38 140 50 140 70C140 86 132 98 124 106L116 160C116 167 109 174 100 174C91 174 84 167 84 160L76 106C68 98 60 86 60 70Z" fill="rgba(255,255,255,0.6)" stroke="rgba(255,255,255,0.9)" stroke-width="2"/>
            </svg>
          </div></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- SERVICES -->
<section class="section services-section" id="services">
  <div class="container">
    <div class="section-header">
      <span class="section-tag"><?php echo esc_html(dc_text('სერვისები','Services','Услуги')); ?></span>
      <h2 class="section-title"><?php echo esc_html(dc_text('ყველა სახის სტომატოლოგიური დახმარება','Complete Dental Care','Полный спектр услуг')); ?></h2>
      <p class="section-subtitle"><?php echo esc_html(dc_text('ვთავაზობთ კომპლექსურ სერვისებს ბავშვებისა და მოზრდილებისთვის','Comprehensive dental services for children and adults','Комплексные услуги для детей и взрослых')); ?></p>
    </div>
    <?php get_template_part('template-parts/services','grid'); ?>
    <div class="section-cta">
      <a href="<?php echo esc_url(home_url('/services')); ?>" class="btn btn-outline"><?php echo esc_html(dc_text('ყველა სერვისი','All Services','Все услуги')); ?></a>
    </div>
  </div>
</section>

<!-- ABOUT -->
<section class="section about-section" id="about">
  <div class="container">
    <div class="grid-2">
      <div class="about-image-col">
        <?php $about_img = get_theme_mod('dg_about_image',''); ?>
        <?php if($about_img): ?>
          <div class="about-image-wrapper"><img src="<?php echo esc_url($about_img); ?>" alt="<?php echo esc_attr(dc_text('კლინიკის შესახებ','About clinic','О клинике')); ?>" class="about-image" loading="lazy"></div>
        <?php else: ?>
          <div class="about-image-wrapper"><div class="about-placeholder">
            <div class="about-badge-float about-badge-1"><span class="about-badge-num">15+</span><span class="about-badge-label"><?php echo esc_html(dc_text('წელი','Years','лет')); ?></span></div>
            <div class="about-badge-float about-badge-2"><span>⭐ 4.9</span><span class="about-badge-label"><?php echo esc_html(dc_text('რეიტინგი','Rating','Рейтинг')); ?></span></div>
          </div></div>
        <?php endif; ?>
      </div>
      <div class="about-text-col">
        <span class="section-tag"><?php echo esc_html(dc_text('ჩვენს შესახებ','About Us','О нас')); ?></span>
        <h2 class="section-title"><?php echo esc_html(dc_text('15 წელი სრულყოფილებისკენ','15 Years of Excellence','15 лет совершенства')); ?></h2>
        <p><?php echo esc_html(dc_text(
            'ჩვენი გუნდი შედგება სერტიფიცირებული სტომატოლოგებისგან, რომლებიც მუდმივად განახლებენ ცოდნას საერთაშორისო სტანდარტებთან შესაბამისობაში.',
            'Our team of certified dentists continuously updates their knowledge in line with international standards.',
            'Наша команда сертифицированных стоматологов постоянно повышает квалификацию.'
        )); ?></p>
        <ul class="about-features">
          <?php $features = array(
            array(dc_text('უახლესი აღჭურვილობა','Latest Equipment','Новейшее оборудование'),dc_text('3D სკანირება, დიგიტალური რენტგენი','3D scanning, digital X-ray','3D сканирование, цифровой рентген')),
            array(dc_text('სტერილური გარემო','Sterile Environment','Стерильная среда'),dc_text('ISO სტანდარტების სრული დაცვა','Full ISO standards compliance','Полное соблюдение ISO')),
            array(dc_text('ინდივიდუალური მიდგომა','Individual Approach','Индивидуальный подход'),dc_text('თითოეული პაციენტი განსაკუთრებულია','Every patient is special','Каждый пациент особенный')),
            array(dc_text('მოქნილი განრიგი','Flexible Schedule','Гибкий график'),dc_text('შაბათ-კვირასაც ვმუშაობთ','Open on weekends too','Работаем в выходные')),
          ); foreach($features as $f): ?>
          <li class="about-feature-item">
            <div class="feature-icon" aria-hidden="true">✓</div>
            <div class="feature-content"><strong><?php echo esc_html($f[0]); ?></strong><span><?php echo esc_html($f[1]); ?></span></div>
          </li>
          <?php endforeach; ?>
        </ul>
        <a href="<?php echo esc_url(home_url('/about')); ?>" class="btn btn-primary"><?php echo esc_html(dc_text('გაიგე მეტი','Learn More','Узнать больше')); ?></a>
      </div>
    </div>
  </div>
</section>

<!-- DOCTORS -->
<section class="section doctors-section" id="doctors">
  <div class="container">
    <div class="section-header">
      <span class="section-tag"><?php echo esc_html(dc_text('ჩვენი გუნდი','Our Team','Наша команда')); ?></span>
      <h2 class="section-title"><?php echo esc_html(dc_text('გამოცდილი სპეციალისტები','Experienced Specialists','Опытные специалисты')); ?></h2>
    </div>
    <?php get_template_part('template-parts/doctors','grid'); ?>
  </div>
</section>

<!-- TESTIMONIALS (toggle) -->
<?php if(get_theme_mod('dg_show_testimonials',1)): ?>
<section class="section testimonials-section" id="testimonials">
  <div class="container">
    <div class="section-header">
      <span class="section-tag"><?php echo esc_html(dc_text('შეფასებები','Testimonials','Отзывы')); ?></span>
      <h2 class="section-title"><?php echo esc_html(dc_text('პაციენტები გვენდობიან','Patients Trust Us','Пациенты нам доверяют')); ?></h2>
    </div>
    <?php get_template_part('template-parts/testimonials','grid'); ?>
  </div>
</section>
<?php endif; ?>

<!-- BOOKING -->
<section class="section booking-section" id="booking">
  <div class="container">
    <div class="booking-inner">
      <div class="booking-text">
        <span class="section-tag" style="color:rgba(255,255,255,0.6)"><?php echo esc_html(dc_text('ჩაწერა','Booking','Запись')); ?></span>
        <h2 class="booking-title"><?php echo esc_html(dc_text('დაჯავშნეთ ვიზიტი დღესვე','Book Your Visit Today','Запишитесь на приём сегодня')); ?></h2>
        <p class="booking-subtitle"><?php echo esc_html(dc_text('ჩვენი გუნდი მზადაა თქვენს კითხვებზე პასუხის გასაცემად.','Our team is ready to answer all your questions.','Наша команда готова ответить на ваши вопросы.')); ?></p>
        <ul class="booking-hours">
          <li><span>✓</span> <?php echo esc_html(dc_text('ორშ–პარ: 9:00–20:00','Mon–Fri: 9:00–20:00','Пн–Пт: 9:00–20:00')); ?></li>
          <li><span>✓</span> <?php echo esc_html(dc_text('შაბ–კვი: 10:00–17:00','Sat–Sun: 10:00–17:00','Сб–Вс: 10:00–17:00')); ?></li>
          <li><span>✓</span> <?php echo esc_html(dc_text('გადაუდებელი: 24/7','Emergency: 24/7','Неотложная: 24/7')); ?></li>
        </ul>
        <div class="booking-address" style="margin-top:20px;font-size:14px;color:rgba(255,255,255,0.6)">
          📍 <?php echo esc_html(dentogroup_address()); ?>
        </div>
      </div>
      <div class="booking-form-wrapper">
        <?php get_template_part('template-parts/booking','form'); ?>
      </div>
    </div>
  </div>
</section>

<!-- MAP SECTION -->
<?php if(get_theme_mod('dg_show_map',1)): ?>
<section class="section dg-map-section" id="map" style="padding:0 0 64px">
  <div class="container">
    <div class="section-header" style="margin-bottom:24px">
      <span class="section-tag"><?php echo esc_html(dc_text('მდებარეობა','Location','Расположение')); ?></span>
      <h2 class="section-title"><?php echo esc_html(dc_text('გვიპოვნეთ','Find Us','Найдите нас')); ?></h2>
      <p style="font-size:14px;color:var(--dc-muted)"><?php echo esc_html(dentogroup_address()); ?></p>
    </div>
    <?php dentogroup_render_map(); ?>
  </div>
</section>
<?php endif; ?>

<?php get_footer(); ?>
