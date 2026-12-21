<!DOCTYPE html>
<html <?php language_attributes(); ?> lang="<?php echo esc_attr( dentogroup_get_current_language() ); ?>">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1a6fa8">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<!-- Skip to content for accessibility -->
<a class="skip-link screen-reader-text" href="#main-content">
    <?php echo esc_html( dc_text( 'კონტენტზე გადასვლა', 'Skip to content', 'Перейти к содержимому' ) ); ?>
</a>

<!-- ==================== HEADER ==================== -->
<header id="site-header" class="site-header" role="banner">
    <div class="header-inner container">

        <!-- Logo -->
        <div class="header-logo">
            <?php if ( has_custom_logo() ) : ?>
                <?php the_custom_logo(); ?>
            <?php else : ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo-text" rel="home" aria-label="<?php bloginfo( 'name' ); ?>">
                    <span class="logo-main">Dento</span><span class="logo-accent">Group</span>
                </a>
            <?php endif; ?>
            <?php if ( is_front_page() ) : ?>
                <span class="hp-logo-sub"><?php echo esc_html( dentogroup_address() ); ?></span>
            <?php endif; ?>
        </div>

        <!-- Primary Navigation -->
        <nav id="primary-nav" class="primary-nav" role="navigation" aria-label="<?php esc_attr_e( 'Primary Menu', 'dentacare' ); ?>">
            <?php
            wp_nav_menu( array(
                'theme_location' => 'primary',
                'menu_class'     => 'nav-menu',
                'menu_id'        => 'primary-menu',
                'container'      => false,
                'fallback_cb'    => 'dentogroup_fallback_menu',
            ) );
            ?>
        </nav>

        <!-- Header Right: Language Switcher + CTA + Hamburger -->
        <div class="header-right">
            <?php if ( is_front_page() ) :
                $hp_rating = dentogroup_hp_mod( 'dg_google_rating' );
                $hp_count  = dentogroup_hp_mod( 'dg_google_reviews_count' ); ?>
                <?php if ( $hp_rating ) : ?>
                <a class="hp-head-rating" href="<?php echo esc_url( dentogroup_reviews_url() ); ?>" target="_blank" rel="noopener">
                    <?php echo dentogroup_stars( $hp_rating ); ?> <b><?php echo esc_html( $hp_rating ); ?></b>
                    <?php if ( $hp_count ) : ?><span><?php echo esc_html( $hp_count . ' ' . dc_text( 'შეფასება Google-ზე', 'Google reviews', 'отзывов в Google' ) ); ?></span><?php endif; ?>
                </a>
                <?php endif; ?>
                <span class="hp-head-open" data-hp-open hidden></span>
                <a href="<?php echo esc_attr( dentogroup_phone_href() ); ?>" class="hp-btn hp-btn--primary hp-head-call">
                    <?php echo dentogroup_icon_phone( 16 ); ?><span><?php echo esc_html( dentogroup_phone_short() ); ?></span>
                </a>
            <?php endif; ?>

            <!-- Language Switcher -->
            <?php dentogroup_language_switcher(); ?>

            <!-- Phone (desktop) -->
            <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', dentogroup_phone() ) ); ?>"
               class="header-phone" aria-label="<?php esc_attr_e( 'Call us', 'dentacare' ); ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
                </svg>
                <?php echo esc_html( dentogroup_phone() ); ?>
            </a>

            <!-- CTA Button -->
            <a href="#booking" class="btn btn-primary header-cta" aria-label="<?php esc_attr_e( 'Book appointment', 'dentacare' ); ?>">
                <?php echo esc_html( dc_text( 'ჩაწერა', 'Book Now', 'Записаться' ) ); ?>
            </a>

            <!-- Mobile hamburger -->
            <button class="hamburger" id="hamburger-btn" aria-expanded="false" aria-controls="mobile-menu" aria-label="<?php esc_attr_e( 'Open menu', 'dentacare' ); ?>">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobile-menu" class="mobile-menu" role="dialog" aria-label="<?php esc_attr_e( 'Mobile navigation', 'dentacare' ); ?>" aria-hidden="true">
        <div class="mobile-menu-inner">
            <?php
            wp_nav_menu( array(
                'theme_location' => 'primary',
                'menu_class'     => 'mobile-nav-menu',
                'container'      => false,
                'fallback_cb'    => 'dentogroup_fallback_menu',
            ) );
            ?>
            <div class="mobile-actions">
                
                <a href="#booking" class="btn btn-primary" style="width:100%;text-align:center;justify-content:center">
                    <?php echo esc_html( dc_text( 'ვიზიტის ჩაწერა', 'Book Appointment', 'Записаться на приём' ) ); ?>
                </a>
                <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', dentogroup_phone() ) ); ?>" class="mobile-phone-link">
                    <?php echo esc_html( dentogroup_phone() ); ?>
                </a>
            </div>
        </div>
    </div>
</header>

<!-- Main Content -->
<main id="main-content" class="site-main" role="main">


