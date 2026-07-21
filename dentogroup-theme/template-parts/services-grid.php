<?php
/**
 * Template Part: Services Grid
 * @package DentoGroup
 */

$lang = dentogroup_get_current_language();

$services_query = new WP_Query( array(
    'post_type'      => 'dc_service',
    'posts_per_page' => 6,
    'post_status'    => 'publish',
    'orderby'        => 'menu_order',
    'order'          => 'ASC',
) );

if ( $services_query->have_posts() ) :
    echo '<div class="services-grid grid-3">';
    while ( $services_query->have_posts() ) :
        $services_query->the_post();
        $icon     = get_post_meta( get_the_ID(), '_dc_icon', true ) ?: '🦷';
        $price_key = '_dc_price_' . $lang;
        $price    = get_post_meta( get_the_ID(), $price_key, true );
        ?>
        <article class="card service-card" aria-labelledby="service-<?php the_ID(); ?>">
            <div class="service-icon-wrap" aria-hidden="true">
                <span class="service-emoji"><?php echo esc_html( $icon ); ?></span>
            </div>
            <h3 id="service-<?php the_ID(); ?>" class="service-name"><?php the_title(); ?></h3>
            <p class="service-desc"><?php echo esc_html( dentogroup_excerpt( 18 ) ); ?></p>
            <?php if ( $price ) : ?>
            <p class="service-price"><?php echo esc_html( $price ); ?></p>
            <?php endif; ?>
            <a href="<?php the_permalink(); ?>" class="service-link" aria-label="<?php echo esc_attr( dc_text( 'გაიგე მეტი: ', 'Learn more: ', 'Подробнее: ' ) . get_the_title() ); ?>">
                <?php echo esc_html( dc_text( 'გაიგე მეტი →', 'Learn More →', 'Подробнее →' ) ); ?>
            </a>
        </article>
    <?php
    endwhile;
    echo '</div>';
    wp_reset_postdata();

else :
    // Fallback default services
    $default_services = array(
        array(
            'icon' => '🦷',
            'name' => dc_text( 'ზოგადი სტომატოლოგია', 'General Dentistry', 'Общая стоматология' ),
            'desc' => dc_text(
                'პრევენციული მოვლა, პლომბები, ექსტრაქცია — ყველა ბაზისური სერვისი.',
                'Preventive care, fillings, extractions — all basic services in one place.',
                'Профилактика, пломбы, удаление — все базовые услуги в одном месте.'
            ),
        ),
        array(
            'icon' => '✨',
            'name' => dc_text( 'კოსმეტიკური სტომატოლოგია', 'Cosmetic Dentistry', 'Косметическая стоматология' ),
            'desc' => dc_text(
                'ვინირები, გათეთრება, ღიმილის კორექცია — სრულყოფილი გარეგნობისთვის.',
                'Veneers, whitening, smile correction — for a perfect appearance.',
                'Виниры, отбеливание, коррекция улыбки — для идеальной внешности.'
            ),
        ),
        array(
            'icon' => '🔧',
            'name' => dc_text( 'ორთოდონტია', 'Orthodontics', 'Ортодонтия' ),
            'desc' => dc_text(
                'ფარული ბრეკეტები, Invisalign — კბილების კორექცია ყველა ასაკში.',
                'Invisible braces, Invisalign — tooth correction at any age.',
                'Невидимые брекеты, Invisalign — коррекция зубов в любом возрасте.'
            ),
        ),
        array(
            'icon' => '🏥',
            'name' => dc_text( 'იმპლანტოლოგია', 'Implantology', 'Имплантология' ),
            'desc' => dc_text(
                'კბილის იმპლანტები უახლესი ტექნოლოგიებით სიცოცხლის ხანგრძლივობით.',
                'Dental implants using the latest technology, for a lifetime.',
                'Зубные импланты с использованием новейших технологий на всю жизнь.'
            ),
        ),
        array(
            'icon' => '👶',
            'name' => dc_text( 'ბავშვთა სტომატოლოგია', 'Pediatric Dentistry', 'Детская стоматология' ),
            'desc' => dc_text(
                'კომფორტული, მეგობრული გარემო ბავშვებისთვის — პირველი ვიზიტიდან.',
                'Comfortable, friendly environment for children — from the very first visit.',
                'Комфортная, дружелюбная обстановка для детей — с первого визита.'
            ),
        ),
        array(
            'icon' => '🚨',
            'name' => dc_text( 'გადაუდებელი დახმარება', 'Emergency Care', 'Неотложная помощь' ),
            'desc' => dc_text(
                '24/7 სტომატოლოგიური დახმარება — ნებისმიერ დროს.',
                '24/7 dental emergency care — any time you need it.',
                'Экстренная стоматологическая помощь 24/7 — в любое время.'
            ),
        ),
    );

    echo '<div class="services-grid grid-3">';
    foreach ( $default_services as $i => $service ) :
        $colors = array( 'blue', 'mint', 'soft', 'soft', 'blue', 'mint' );
        $color  = $colors[ $i ] ?? 'blue';
        ?>
        <article class="card service-card service-card--<?php echo esc_attr( $color ); ?>">
            <div class="service-icon-wrap" aria-hidden="true">
                <span class="service-emoji"><?php echo esc_html( $service['icon'] ); ?></span>
            </div>
            <h3 class="service-name"><?php echo esc_html( $service['name'] ); ?></h3>
            <p class="service-desc"><?php echo esc_html( $service['desc'] ); ?></p>
            <a href="<?php echo esc_url( home_url( '/services' ) ); ?>" class="service-link">
                <?php echo esc_html( dc_text( 'გაიგე მეტი →', 'Learn More →', 'Подробнее →' ) ); ?>
            </a>
        </article>
    <?php endforeach;
    echo '</div>';
endif;
?>
