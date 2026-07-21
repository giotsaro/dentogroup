<?php
/**
 * Page Template
 * @package DentoGroup
 */

get_header();
?>

<div class="container section">
    <?php while ( have_posts() ) : the_post(); ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
            <header class="entry-header" style="margin-bottom:40px;text-align:center">
                <h1 class="section-title"><?php the_title(); ?></h1>
                <?php if ( has_post_thumbnail() ) : ?>
                    <div style="margin-top:24px;border-radius:var(--dc-radius);overflow:hidden;max-height:400px">
                        <?php the_post_thumbnail( 'dentacare-hero', array( 'loading' => 'eager' ) ); ?>
                    </div>
                <?php endif; ?>
            </header>
            <div class="entry-content" style="max-width:760px;margin:0 auto;font-size:16px;line-height:1.85;color:var(--dc-text)">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</div>

<?php get_footer(); ?>
