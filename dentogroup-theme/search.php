<?php
/**
 * Search Results Template
 * @package DentoGroup
 */

get_header();
?>

<div class="container section">
    <div style="margin-bottom:40px">
        <span class="section-tag"><?php echo esc_html( dc_text( 'ძებნა', 'Search', 'Поиск' ) ); ?></span>
        <h1 class="section-title">
            <?php
            printf(
                esc_html( dc_text( 'შედეგები: "%s"', 'Results for: "%s"', 'Результаты для: "%s"' ) ),
                '<em>' . esc_html( get_search_query() ) . '</em>'
            );
            ?>
        </h1>
    </div>

    <?php if ( have_posts() ) : ?>
        <div class="archive-grid">
            <?php while ( have_posts() ) : the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'card' ); ?>>
                    <?php if ( has_post_thumbnail() ) : ?>
                        <a href="<?php the_permalink(); ?>">
                            <?php the_post_thumbnail( 'dentacare-service', array( 'loading' => 'lazy' ) ); ?>
                        </a>
                    <?php endif; ?>
                    <div style="padding:20px">
                        <h2 style="font-size:17px;margin-bottom:8px;font-family:var(--dc-font-body)">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                        <p><?php the_excerpt(); ?></p>
                        <a href="<?php the_permalink(); ?>" class="service-link" style="margin-top:8px;display:inline-block">
                            <?php echo esc_html( dc_text( 'გაიგე მეტი →', 'Read More →', 'Читать далее →' ) ); ?>
                        </a>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <?php the_posts_pagination(); ?>
    <?php else : ?>
        <div style="text-align:center;padding:60px 0">
            <p style="font-size:16px;color:var(--dc-muted)">
                <?php echo esc_html( dc_text( 'შედეგი ვერ მოიძებნა.', 'No results found.', 'Результаты не найдены.' ) ); ?>
            </p>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-outline" style="margin-top:20px">
                <?php echo esc_html( dc_text( '← მთავარი', '← Home', '← Главная' ) ); ?>
            </a>
        </div>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
