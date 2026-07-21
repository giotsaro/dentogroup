<?php
/**
 * Single Post Template
 * @package DentoGroup
 */

get_header();
?>

<div class="container section">
    <?php while ( have_posts() ) : the_post(); ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?> style="max-width:760px;margin:0 auto">
            <header class="entry-header" style="margin-bottom:32px">
                <h1 class="entry-title"><?php the_title(); ?></h1>
                <div class="entry-meta" style="font-size:13px;color:var(--dc-muted);margin-top:8px">
                    <?php echo esc_html( get_the_date() ); ?>
                    <?php if ( has_category() ) : ?>
                        · <?php the_category( ', ' ); ?>
                    <?php endif; ?>
                </div>
            </header>
            <?php if ( has_post_thumbnail() ) : ?>
                <div class="entry-thumbnail" style="margin-bottom:32px;border-radius:var(--dc-radius);overflow:hidden">
                    <?php the_post_thumbnail( 'dentacare-hero', array( 'loading' => 'eager' ) ); ?>
                </div>
            <?php endif; ?>
            <div class="entry-content" style="font-size:16px;line-height:1.8;color:var(--dc-text)">
                <?php the_content(); ?>
            </div>
            <footer class="entry-footer" style="margin-top:40px;padding-top:20px;border-top:0.5px solid var(--dc-border)">
                <a href="<?php echo esc_url( home_url( '/blog' ) ); ?>" class="btn btn-outline">
                    ← <?php echo esc_html( dc_text( 'ბლოგში დაბრუნება', 'Back to Blog', 'Назад к блогу' ) ); ?>
                </a>
            </footer>
        </article>
    <?php endwhile; ?>
</div>

<?php get_footer(); ?>
