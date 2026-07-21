<?php
/**
 * The main template file
 * Used as a fallback when no other template matches.
 * @package DentoGroup
 */

get_header();
?>

<div class="container section">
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
                        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                        <p><?php the_excerpt(); ?></p>
                        <a href="<?php the_permalink(); ?>" class="btn btn-outline" style="margin-top:12px">
                            <?php echo esc_html( dc_text( 'გაიგე მეტი', 'Read More', 'Читать далее' ) ); ?>
                        </a>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <div class="pagination" style="margin-top:40px;text-align:center">
            <?php the_posts_pagination(); ?>
        </div>
    <?php else : ?>
        <p><?php echo esc_html( dc_text( 'კონტენტი ვერ მოიძებნა.', 'No content found.', 'Контент не найден.' ) ); ?></p>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
