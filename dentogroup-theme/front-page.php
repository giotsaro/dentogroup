<?php
/**
 * Front Page Template (2026 redesign)
 * Content that only the clinic can supply (Google rating, offer, prices,
 * before/after photos) comes from Appearance → Customize → "მთავარი გვერდი".
 * Sections without that content stay hidden instead of showing placeholders.
 * @package DentoGroup
 */
get_header();

$lang        = dentogroup_get_current_language();
$phone_short = dentogroup_phone_short();
$tel         = dentogroup_phone_href();
$hero_image  = get_theme_mod( 'dg_hero_image', '' );
$rating      = dentogroup_hp_mod( 'dg_google_rating' );
$rev_count   = dentogroup_hp_mod( 'dg_google_reviews_count' );
$reviews_url = dentogroup_reviews_url();

$hours_line = dc_text(
    'ორშ–პარ 09:00–20:00 · შაბ–კვ 10:00–17:00 · გადაუდებელი — 24/7',
    'Mon–Fri 09:00–20:00 · Sat–Sun 10:00–17:00 · Emergency — 24/7',
    'Пн–Пт 09:00–20:00 · Сб–Вс 10:00–17:00 · Неотложная — 24/7'
);

// Real patient reviews (Testimonials in wp-admin). No invented fallbacks.
$reviews = get_posts( array( 'post_type' => 'dc_testimonial', 'posts_per_page' => 3, 'post_status' => 'publish' ) );

$doctors = new WP_Query( array( 'post_type' => 'dc_doctor', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'menu_order', 'order' => 'ASC' ) );

$cases = dentogroup_hp_cases();

$offer_title = dentogroup_hp_mod_l( 'dg_offer_title' );
?>

<!-- HERO -->
<section class="hp-hero" id="hero">
  <div class="container hp-hero__grid">
    <div class="hp-hero__text">
      <?php if ( $offer_title ) : ?>
      <a href="#offer" class="hp-offer-pill">
        <span class="hp-offer-pill__tag"><?php echo esc_html( dc_text( 'შეთავაზება', 'Offer', 'Акция' ) ); ?></span>
        <span><?php echo esc_html( $offer_title ); ?><?php $u = dentogroup_hp_mod_l( 'dg_offer_until' ); if ( $u ) echo ' — ' . esc_html( $u ); ?></span>
      </a>
      <?php endif; ?>

      <h1 class="hp-hero__title"><?php echo esc_html( dc_text(
          'ერთი ზარი — და გეცოდინებათ, რა გჭირდებათ, ვინ გიმკურნალებთ და რა ეღირება.',
          'One call — and you’ll know what you need, who will treat you and what it will cost.',
          'Один звонок — и вы узнаете, что вам нужно, кто будет лечить и сколько это стоит.'
      ) ); ?></h1>

      <p class="hp-hero__lead"><?php echo esc_html( dc_text(
          '15 წლის გამოცდილება, 12 სპეციალისტი და 2 400+ პაციენტი. მკურნალობის გეგმას და ფასს დაწყებამდე წერილობით მიიღებთ — სიურპრიზების გარეშე.',
          '15 years of experience, 12 specialists and 2,400+ patients. You get your treatment plan and price in writing before we start — no surprises.',
          '15 лет опыта, 12 специалистов и 2 400+ пациентов. План лечения и цену вы получите письменно до начала — без сюрпризов.'
      ) ); ?></p>

      <div class="hp-hero__actions">
        <a href="<?php echo esc_attr( $tel ); ?>" class="hp-btn hp-btn--primary hp-btn--lg">
          <?php echo dentogroup_icon_phone( 18 ); ?>
          <span><?php echo esc_html( dc_text( 'დარეკეთ: ', 'Call: ', 'Звоните: ' ) . $phone_short ); ?></span>
        </a>
        <a href="#callback" class="hp-btn hp-btn--ghost hp-btn--lg"><?php echo esc_html( dc_text( 'გადმომირეკეთ', 'Call me back', 'Перезвоните мне' ) ); ?></a>
      </div>

      <p class="hp-hero__note"><?php echo esc_html( dc_text( 'ზარს უპასუხებს ადმინისტრატორი · ', 'An administrator answers · ', 'Ответит администратор · ' ) . $hours_line ); ?></p>

      <ul class="hp-chips">
        <li>ISO 9001</li>
        <li><?php echo esc_html( dc_text( '3D სკანირება და ციფრული რენტგენი', '3D scanning and digital X-ray', '3D-сканирование и цифровой рентген' ) ); ?></li>
        <li><?php echo esc_html( dc_text( 'შაბათ-კვირასაც ვმუშაობთ', 'Open on weekends', 'Работаем в выходные' ) ); ?></li>
      </ul>
    </div>

    <div class="hp-hero__media">
      <div class="hp-hero__photo<?php echo $hero_image ? '' : ' hp-hero__photo--empty'; ?>">
        <?php if ( $hero_image ) : ?>
          <img src="<?php echo esc_url( $hero_image ); ?>" alt="<?php echo esc_attr( dc_text( 'Dento Group-ის ექიმები და კლინიკა', 'Dento Group doctors and clinic', 'Врачи и клиника Dento Group' ) ); ?>" loading="eager" fetchpriority="high">
        <?php else : ?>
          <svg viewBox="0 0 200 240" fill="none" aria-hidden="true"><path d="M60 70C60 50 75 38 100 38C125 38 140 50 140 70C140 86 132 98 124 106L116 160C116 167 109 174 100 174C91 174 84 167 84 160L76 106C68 98 60 86 60 70Z" fill="rgba(255,255,255,.55)" stroke="rgba(255,255,255,.9)" stroke-width="2"/></svg>
        <?php endif; ?>
      </div>
      <?php if ( $reviews ) : $r0 = $reviews[0]; ?>
      <figure class="hp-float-review">
        <div class="hp-float-review__head"><span class="hp-g">G</span><?php echo dentogroup_stars( get_post_meta( $r0->ID, '_dc_rating', true ) ?: 5 ); ?><span>Google</span></div>
        <blockquote>„<?php echo esc_html( wp_trim_words( wp_strip_all_tags( $r0->post_content ), 12, '…' ) ); ?>“</blockquote>
        <figcaption><?php echo esc_html( get_the_title( $r0 ) ); ?></figcaption>
      </figure>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ( $reviews ) : ?>
<!-- GOOGLE REVIEWS -->
<section class="hp-section hp-section--white" id="reviews">
  <div class="container">
    <div class="hp-head hp-head--split">
      <div>
        <h2 class="hp-h2"><?php echo esc_html( dc_text( 'რას წერენ პაციენტები Google-ზე', 'What patients say on Google', 'Что пишут пациенты в Google' ) ); ?></h2>
        <?php if ( $rating ) : ?>
        <p class="hp-rating"><strong><?php echo esc_html( $rating ); ?></strong> <?php echo dentogroup_stars( $rating ); ?>
          <?php if ( $rev_count ) : ?><span><?php echo esc_html( $rev_count . ' ' . dc_text( 'შეფასება', 'reviews', 'отзывов' ) ); ?></span><?php endif; ?></p>
        <?php endif; ?>
      </div>
      <a class="hp-link" href="<?php echo esc_url( $reviews_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( dc_text( 'ყველა შეფასება Google Maps-ზე →', 'All reviews on Google Maps →', 'Все отзывы в Google Maps →' ) ); ?></a>
    </div>
    <div class="hp-reviews">
      <?php foreach ( $reviews as $r ) :
        $stars = get_post_meta( $r->ID, '_dc_rating', true ) ?: 5;
        $role  = get_post_meta( $r->ID, '_dc_patient_role', true );
        $name  = get_the_title( $r ); ?>
      <article class="hp-review">
        <header>
          <span class="hp-avatar" aria-hidden="true"><?php echo esc_html( mb_substr( $name, 0, 1 ) ); ?></span>
          <span class="hp-review__who"><strong><?php echo esc_html( $name ); ?></strong><?php if ( $role ) : ?><small><?php echo esc_html( $role ); ?></small><?php endif; ?></span>
          <span class="hp-g" aria-label="Google">G</span>
        </header>
        <?php echo dentogroup_stars( $stars ); ?>
        <p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $r->post_content ), 40, '…' ) ); ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ( $cases ) : ?>
<!-- BEFORE / AFTER -->
<section class="hp-section" id="results">
  <div class="container">
    <div class="hp-head">
      <h2 class="hp-h2"><?php echo esc_html( dc_text( 'ჩვენი პაციენტების ნამდვილი შედეგები', 'Real results of our patients', 'Реальные результаты наших пациентов' ) ); ?></h2>
      <p class="hp-sub"><?php echo esc_html( dc_text( 'ფოტოები გადაღებულია ჩვენს კლინიკაში და გამოქვეყნებულია პაციენტის თანხმობით.', 'Photos were taken in our clinic and are published with the patients’ consent.', 'Фото сделаны в нашей клинике и опубликованы с согласия пациентов.' ) ); ?></p>
    </div>
    <div class="hp-cases">
      <?php foreach ( $cases as $c ) : ?>
      <article class="hp-case">
        <div class="hp-case__pair">
          <figure><img src="<?php echo esc_url( $c['before'] ); ?>" alt="" loading="lazy"><figcaption><?php echo esc_html( dc_text( 'მანამდე', 'Before', 'До' ) ); ?></figcaption></figure>
          <figure><img src="<?php echo esc_url( $c['after'] ); ?>" alt="" loading="lazy"><figcaption><?php echo esc_html( dc_text( 'შემდეგ', 'After', 'После' ) ); ?></figcaption></figure>
        </div>
        <?php if ( $c['title'] || $c['meta'] ) : ?>
        <div class="hp-case__body">
          <?php if ( $c['title'] ) : ?><h3><?php echo esc_html( $c['title'] ); ?></h3><?php endif; ?>
          <?php if ( $c['meta'] ) : ?><p><?php echo esc_html( $c['meta'] ); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="hp-strip">
      <p><?php echo esc_html( dc_text( 'გაინტერესებთ, თქვენს შემთხვევაში რა არის შესაძლებელი?', 'Wondering what is possible in your case?', 'Интересно, что возможно в вашем случае?' ) ); ?></p>
      <a href="<?php echo esc_attr( $tel ); ?>" class="hp-btn hp-btn--primary"><?php echo esc_html( dc_text( 'დარეკეთ და ჰკითხეთ ექიმს', 'Call and ask a doctor', 'Позвоните и спросите врача' ) ); ?></a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ( $offer_title ) :
  $price = dentogroup_hp_mod( 'dg_offer_price' );
  $old   = dentogroup_hp_mod( 'dg_offer_old_price' );
  $note  = dentogroup_hp_mod_l( 'dg_offer_note' );
  $until = dentogroup_hp_mod_l( 'dg_offer_until' ); ?>
<!-- OFFER -->
<section class="hp-offer" id="offer">
  <div class="container hp-offer__grid">
    <div>
      <p class="hp-offer__kicker"><?php echo esc_html( dc_text( 'ახალი პაციენტებისთვის', 'For new patients', 'Для новых пациентов' ) . ( $until ? ' · ' . $until : '' ) ); ?></p>
      <h2 class="hp-offer__title"><?php echo esc_html( $offer_title ); ?></h2>
      <?php if ( $price ) : ?>
      <p class="hp-offer__price"><strong><?php echo esc_html( $price ); ?> ₾</strong><?php if ( $old ) : ?> <s><?php echo esc_html( $old ); ?> ₾</s><?php endif; ?></p>
      <?php endif; ?>
      <?php if ( $note ) : ?><p class="hp-offer__note"><?php echo esc_html( $note ); ?></p><?php endif; ?>
    </div>
    <div class="hp-offer__cta">
      <a href="<?php echo esc_attr( $tel ); ?>" class="hp-btn hp-btn--light hp-btn--lg"><?php echo dentogroup_icon_phone( 18 ); ?><span><?php echo esc_html( dc_text( 'დაჯავშნეთ ზარით', 'Book by phone', 'Записаться по телефону' ) ); ?></span></a>
      <small><?php echo esc_html( dentogroup_phone() ); ?></small>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ( $doctors->have_posts() ) : ?>
<!-- DOCTORS -->
<section class="hp-section hp-section--white" id="doctors">
  <div class="container">
    <div class="hp-head hp-head--split">
      <h2 class="hp-h2"><?php echo esc_html( dc_text( 'ექიმები, რომლებიც დაგხვდებიან', 'The doctors who will see you', 'Врачи, которые вас примут' ) ); ?></h2>
      <a class="hp-link" href="<?php echo esc_url( get_post_type_archive_link( 'dc_doctor' ) ?: home_url( '/doctors' ) ); ?>"><?php echo esc_html( dc_text( '12 სპეციალისტი · ყველა ექიმი →', '12 specialists · all doctors →', '12 специалистов · все врачи →' ) ); ?></a>
    </div>
    <div class="hp-doctors">
      <?php while ( $doctors->have_posts() ) : $doctors->the_post();
        $spec = get_post_meta( get_the_ID(), '_dc_specialty_' . $lang, true ) ?: get_post_meta( get_the_ID(), '_dc_specialty_ka', true );
        $exp  = get_post_meta( get_the_ID(), '_dc_experience', true ); ?>
      <a class="hp-doctor" href="<?php the_permalink(); ?>">
        <span class="hp-doctor__photo">
          <?php if ( has_post_thumbnail() ) : the_post_thumbnail( 'dentogroup-team', array( 'loading' => 'lazy', 'alt' => get_the_title() ) );
          else : ?><span class="hp-doctor__initial" aria-hidden="true"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span><?php endif; ?>
        </span>
        <strong><?php the_title(); ?></strong>
        <?php if ( $spec || $exp ) : ?>
        <small><?php echo esc_html( trim( $spec . ( $spec && $exp ? ' · ' : '' ) . ( $exp ? $exp . ' ' . dc_text( 'წლის გამოცდილება', 'years of experience', 'лет опыта' ) : '' ) ) ); ?></small>
        <?php endif; ?>
      </a>
      <?php endwhile; wp_reset_postdata(); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- SERVICES & PRICES + PROCESS -->
<section class="hp-section hp-section--white hp-section--line" id="services">
  <div class="container hp-two">
    <div>
      <h2 class="hp-h2"><?php echo esc_html( dc_text( 'სერვისები და ფასები', 'Services and prices', 'Услуги и цены' ) ); ?></h2>
      <ul class="hp-prices">
        <?php foreach ( dentogroup_hp_services() as $key => $s ) :
          $p = dentogroup_hp_mod( 'dg_price_' . $key ); ?>
        <li><span><?php echo esc_html( $s[ $lang ] ?? $s['ka'] ); ?></span>
          <?php if ( $p ) : ?><b><?php echo esc_html( $p ); ?></b>
          <?php else : ?><a href="<?php echo esc_attr( $tel ); ?>"><?php echo esc_html( dc_text( 'ფასი — ზარით', 'Price by phone', 'Цена по телефону' ) ); ?></a><?php endif; ?>
        </li>
        <?php endforeach; ?>
        <li><span><?php echo esc_html( dc_text( 'გადაუდებელი დახმარება 24/7', 'Emergency care 24/7', 'Неотложная помощь 24/7' ) ); ?></span>
          <a href="<?php echo esc_attr( $tel ); ?>" class="hp-link"><?php echo esc_html( dc_text( 'დარეკეთ ახლავე', 'Call now', 'Звоните сейчас' ) ); ?></a></li>
      </ul>
    </div>
    <div>
      <h2 class="hp-h2"><?php echo esc_html( dc_text( 'როგორ მიმდინარეობს', 'How it works', 'Как это проходит' ) ); ?></h2>
      <ol class="hp-steps">
        <li><strong><?php echo esc_html( dc_text( 'დარეკეთ', 'Call us', 'Позвоните' ) ); ?></strong>
          <span><?php echo esc_html( dc_text( 'ადმინისტრატორი მოგისმენთ და შესაფერის ექიმთან ჩაგწერთ.', 'An administrator listens and books you with the right doctor.', 'Администратор выслушает и запишет к нужному врачу.' ) ); ?></span></li>
        <li><strong><?php echo esc_html( dc_text( 'კონსულტაცია და 3D სკანი', 'Consultation and 3D scan', 'Консультация и 3D-скан' ) ); ?></strong>
          <span><?php echo esc_html( dc_text( 'ექიმი გაგსინჯავთ და ციფრული დიაგნოსტიკით ზუსტ სურათს დაინახავს.', 'The doctor examines you and gets a precise picture with digital diagnostics.', 'Врач осмотрит вас и получит точную картину с помощью цифровой диагностики.' ) ); ?></span></li>
        <li><strong><?php echo esc_html( dc_text( 'გეგმა და ფასი წერილობით', 'Plan and price in writing', 'План и цена письменно' ) ); ?></strong>
          <span><?php echo esc_html( dc_text( 'მიიღებთ მკურნალობის გეგმას და ღირებულებას. გადაწყვეტილებას თქვენ იღებთ — ზეწოლის გარეშე.', 'You get the treatment plan and cost. You decide — no pressure.', 'Вы получите план лечения и стоимость. Решение за вами — без давления.' ) ); ?></span></li>
      </ol>
      <div class="hp-faq">
        <h3><?php echo esc_html( dc_text( 'ხშირი კითხვები', 'Frequent questions', 'Частые вопросы' ) ); ?></h3>
        <p><b><?php echo esc_html( dc_text( 'მტკივნეულია?', 'Does it hurt?', 'Это больно?' ) ); ?></b> <?php echo esc_html( dc_text( 'პროცედურები ტარდება ადგილობრივი ანესთეზიით, ამიტომ ტკივილს არ იგრძნობთ.', 'Procedures are done under local anaesthesia, so you won’t feel pain.', 'Процедуры проводятся под местной анестезией, поэтому боли вы не почувствуете.' ) ); ?></p>
        <p><b><?php echo esc_html( dc_text( 'რა ეღირება?', 'How much will it cost?', 'Сколько это будет стоить?' ) ); ?></b> <?php echo esc_html( dc_text( 'ზუსტ ფასს კონსულტაციის შემდეგ, მკურნალობის დაწყებამდე წერილობით მიიღებთ.', 'You get the exact price in writing after the consultation, before treatment starts.', 'Точную цену вы получите письменно после консультации, до начала лечения.' ) ); ?></p>
        <p><b><?php echo esc_html( dc_text( 'ბავშვებს იღებთ?', 'Do you treat children?', 'Принимаете детей?' ) ); ?></b> <?php echo esc_html( dc_text( 'დიახ, გვყავს ბავშვთა სტომატოლოგი.', 'Yes, we have a pediatric dentist.', 'Да, у нас есть детский стоматолог.' ) ); ?></p>
      </div>
    </div>
  </div>
</section>

<!-- CONTACT (id="booking" keeps old #booking links working) -->
<section class="hp-section hp-contact" id="booking">
  <div class="container hp-two">
    <div>
      <h2 class="hp-h2 hp-h2--xl"><?php echo esc_html( dc_text( 'დარეკეთ — ზარი 2 წუთი გრძელდება, ვიზიტი დღესვე შეიძლება.', 'Call us — it takes 2 minutes, and you may be seen today.', 'Позвоните — звонок займёт 2 минуты, визит возможен уже сегодня.' ) ); ?></h2>
      <a href="<?php echo esc_attr( $tel ); ?>" class="hp-btn hp-btn--primary hp-btn--lg"><?php echo dentogroup_icon_phone( 18 ); ?><span><?php echo esc_html( $phone_short ); ?></span></a>
      <p class="hp-contact__info"><?php echo esc_html( dentogroup_address() ); ?><br><?php echo esc_html( $hours_line ); ?></p>

      <form class="hp-callback" id="callback" novalidate>
        <p class="hp-callback__title"><?php echo esc_html( dc_text( 'ვერ რეკავთ ახლა? დაგირეკავთ ჩვენ', 'Can’t call now? We’ll call you', 'Не можете позвонить? Мы перезвоним' ) ); ?></p>
        <div class="hp-callback__row">
          <label><span><?php echo esc_html( dc_text( 'სახელი', 'Name', 'Имя' ) ); ?></span><input type="text" name="name" autocomplete="name" required></label>
          <label><span><?php echo esc_html( dc_text( 'ტელეფონი', 'Phone', 'Телефон' ) ); ?></span><input type="tel" name="phone" autocomplete="tel" inputmode="tel" required></label>
        </div>
        <button type="submit" class="hp-btn hp-btn--dark hp-btn--block"><?php echo esc_html( dc_text( 'გადმომირეკეთ 10 წუთში', 'Call me back in 10 minutes', 'Перезвоните через 10 минут' ) ); ?></button>
        <p class="hp-callback__status" role="status" aria-live="polite" hidden></p>
      </form>
    </div>
    <div class="hp-contact__map">
      <?php if ( get_theme_mod( 'dg_show_map', 1 ) ) : dentogroup_render_map(); endif; ?>
    </div>
  </div>
</section>

<!-- Mobile sticky call bar -->
<div class="hp-callbar" role="complementary" aria-label="<?php echo esc_attr( dc_text( 'სწრაფი კავშირი', 'Quick contact', 'Быстрая связь' ) ); ?>">
  <a href="<?php echo esc_attr( $tel ); ?>" class="hp-btn hp-btn--primary"><?php echo dentogroup_icon_phone( 16 ); ?><span><?php echo esc_html( dc_text( 'დარეკვა ახლავე', 'Call now', 'Позвонить' ) ); ?></span></a>
  <a href="<?php echo esc_url( dentogroup_whatsapp_href() ); ?>" class="hp-btn hp-btn--ghost" target="_blank" rel="noopener">WhatsApp</a>
</div>

<?php get_footer(); ?>
