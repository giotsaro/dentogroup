<?php
/**
 * Archive Template (Services, Doctors, Blog categories)
 * @package DentoGroup
 */

get_header();
?>

<section class="section" style="background:var(--dc-bg);padding:60px 0 40px">
    <div class="container">
        <span class="section-tag">
            <?php
            if ( is_post_type_archive( 'dc_service' ) ) echo esc_html( dc_text( 'სერვისები', 'Services', 'Услуги' ) );
            elseif ( is_post_type_archive( 'dc_doctor' ) ) echo esc_html( dc_text( 'ექიმები', 'Doctors', 'Врачи' ) );
            else echo esc_html( dc_text( 'არქივი', 'Archive', 'Архив' ) );
            ?>
        </span>
        <h1 class="section-title">
            <?php
            if ( is_post_type_archive( 'dc_service' ) ) {
                echo esc_html( dc_text( 'ჩვენი სერვისები', 'Our Services', 'Наши услуги' ) );
            } elseif ( is_post_type_archive( 'dc_doctor' ) ) {
                echo esc_html( dc_text( 'ჩვენი ექიმები', 'Our Doctors', 'Наши врачи' ) );
            } else {
                the_archive_title();
            }
            ?>
        </h1>
    </div>
</section>

<div class="container section" style="padding-top:48px">
    <?php if ( is_post_type_archive( 'dc_service' ) ) : ?>
        <?php get_template_part( 'template-parts/services', 'grid' ); ?>

    <?php elseif ( is_post_type_archive( 'dc_doctor' ) ) : ?>
        <?php get_template_part( 'template-parts/doctors', 'grid' ); ?>

    <?php elseif ( have_posts() ) : ?>
        <div class="archive-grid">
            <?php while ( have_posts() ) : the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'card' ); ?>>
                    <?php if ( has_post_thumbnail() ) : ?>
                        <a href="<?php the_permalink(); ?>">
                            <?php the_post_thumbnail( 'dentacare-service', array( 'loading' => 'lazy' ) ); ?>
                        </a>
                    <?php endif; ?>
                    <div style="padding:20px">
                        <div style="font-size:12px;color:var(--dc-muted);margin-bottom:6px"><?php echo esc_html( get_the_date() ); ?></div>
                        <h2 style="font-size:17px;font-family:var(--dc-font-body);margin-bottom:8px">
                            <a href="<?php the_permalink(); ?>" style="color:var(--dc-text);text-decoration:none"><?php the_title(); ?></a>
                        </h2>
                        <p><?php echo wp_kses_post( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
                        <a href="<?php the_permalink(); ?>" class="service-link" style="margin-top:12px;display:inline-block">
                            <?php echo esc_html( dc_text( 'გაიგე მეტი →', 'Read More →', 'Читать далее →' ) ); ?>
                        </a>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <div style="text-align:center;margin-top:40px">
            <?php the_posts_pagination(); ?>
        </div>
    <?php else : ?>
        <p><?php echo esc_html( dc_text( 'კონტენტი ვერ მოიძებნა.', 'No content found.', 'Контент не найден.' ) ); ?></p>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
