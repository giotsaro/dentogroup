<?php
/**
 * 404 Error Page Template
 * @package DentoGroup
 */

get_header();
?>

<section class="section" style="text-align:center;padding:120px 0">
    <div class="container">
        <div style="font-family:var(--dc-font-heading);font-size:96px;font-weight:600;color:var(--dc-bg);line-height:1;margin-bottom:24px">404</div>
        <h1 style="font-size:2rem;margin-bottom:16px">
            <?php echo esc_html( dc_text( 'გვერდი ვერ მოიძებნა', 'Page Not Found', 'Страница не найдена' ) ); ?>
        </h1>
        <p style="font-size:16px;color:var(--dc-muted);margin-bottom:36px;max-width:400px;margin-left:auto;margin-right:auto">
            <?php echo esc_html( dc_text(
                'სამწუხაროდ, მოთხოვნილი გვერდი ვერ მოიძებნა.',
                'Unfortunately, the requested page could not be found.',
                'К сожалению, запрашиваемая страница не найдена.'
            ) ); ?>
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-primary">
                <?php echo esc_html( dc_text( '← მთავარ გვერდზე', '← Back to Home', '← На главную' ) ); ?>
            </a>
            <a href="<?php echo esc_url( home_url( '/contact' ) ); ?>" class="btn btn-outline">
                <?php echo esc_html( dc_text( 'კონტაქტი', 'Contact Us', 'Связаться с нами' ) ); ?>
            </a>
        </div>
    </div>
</section>

<?php get_footer(); ?>
