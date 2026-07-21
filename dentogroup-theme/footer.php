</main><!-- /#main-content -->

<!-- ==================== FOOTER ==================== -->
<footer id="site-footer" class="site-footer" role="contentinfo">

    <!-- Footer Top -->
    <div class="footer-top">
        <div class="container">
            <div class="footer-grid">

                <!-- Brand Column -->
                <div class="footer-brand-col">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="footer-logo" rel="home">
                        <span class="logo-main">Dento</span><span class="logo-accent">Group</span>
                    </a>
                    <p class="footer-desc">
                        <?php echo esc_html( dc_text(
                            'სტომატოლოგიური კლინიკა, სადაც ყველა პაციენტი განსაკუთრებულია. 15 წლის გამოცდილება, ათასობით კმაყოფილი ღიმილი.',
                            'A dental clinic where every patient is special. 15 years of experience, thousands of satisfied smiles.',
                            'Стоматологическая клиника, где каждый пациент особенный. 15 лет опыта, тысячи довольных улыбок.'
                        ) ); ?>
                    </p>

                    <!-- Social Links -->
                    <div class="footer-social" aria-label="Social media links">
                        <?php $social = dentogroup_social_links(); ?>
                        <?php if ( $social['facebook'] && $social['facebook'] !== '#' ) : ?>
                        <a href="<?php echo esc_url( $social['facebook'] ); ?>" class="social-link" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                            </svg>
                        </a>
                        <?php endif; ?>
                        <?php if ( $social['instagram'] && $social['instagram'] !== '#' ) : ?>
                        <a href="<?php echo esc_url( $social['instagram'] ); ?>" class="social-link" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>
                            </svg>
                        </a>
                        <?php endif; ?>
                    </div>

                    <!-- ISO Badge -->
                    <div class="iso-badge">
                        <span class="badge badge-primary">✓ ISO 9001</span>
                    </div>
                </div>

                <!-- Services Column -->
                <div class="footer-col">
                    <h4 class="footer-col-title"><?php echo esc_html( dc_text( 'სერვისები', 'Services', 'Услуги' ) ); ?></h4>
                    <ul class="footer-links">
                        <?php
                        $services = get_posts( array(
                            'post_type'      => 'dc_service',
                            'posts_per_page' => 6,
                            'post_status'    => 'publish',
                        ) );
                        if ( $services ) :
                            foreach ( $services as $service ) : ?>
                                <li><a href="<?php echo esc_url( get_permalink( $service->ID ) ); ?>">
                                    <?php echo esc_html( $service->post_title ); ?>
                                </a></li>
                            <?php endforeach;
                        else :
                            $default_services = array(
                                dc_text( 'ზოგადი სტომატოლოგია', 'General Dentistry', 'Общая стоматология' ),
                                dc_text( 'კოსმეტიკური', 'Cosmetic Dentistry', 'Косметическая стоматология' ),
                                dc_text( 'ორთოდონტია', 'Orthodontics', 'Ортодонтия' ),
                                dc_text( 'იმპლანტოლოგია', 'Implantology', 'Имплантология' ),
                                dc_text( 'ბავშვთა', 'Pediatric', 'Детская стоматология' ),
                                dc_text( 'გადაუდებელი', 'Emergency', 'Неотложная помощь' ),
                            );
                            foreach ( $default_services as $service ) :
                                echo '<li><a href="' . esc_url( home_url( '/services' ) ) . '">' . esc_html( $service ) . '</a></li>';
                            endforeach;
                        endif;
                        wp_reset_postdata();
                        ?>
                    </ul>
                </div>

                <!-- Company Column -->
                <div class="footer-col">
                    <h4 class="footer-col-title"><?php echo esc_html( dc_text( 'კომპანია', 'Company', 'Компания' ) ); ?></h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo esc_url( home_url( '/about' ) ); ?>"><?php echo esc_html( dc_text( 'ჩვენს შესახებ', 'About Us', 'О нас' ) ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/doctors' ) ); ?>"><?php echo esc_html( dc_text( 'ექიმები', 'Our Doctors', 'Наши врачи' ) ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/blog' ) ); ?>"><?php echo esc_html( dc_text( 'ბლოგი', 'Blog', 'Блог' ) ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/gallery' ) ); ?>"><?php echo esc_html( dc_text( 'გალერეა', 'Gallery', 'Галерея' ) ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/careers' ) ); ?>"><?php echo esc_html( dc_text( 'კარიერა', 'Careers', 'Карьера' ) ); ?></a></li>
                        <li><a href="<?php echo esc_url( home_url( '/contact' ) ); ?>"><?php echo esc_html( dc_text( 'კონტაქტი', 'Contact', 'Контакт' ) ); ?></a></li>
                    </ul>
                </div>

                <!-- Contact Column -->
                <div class="footer-col">
                    <h4 class="footer-col-title"><?php echo esc_html( dc_text( 'კონტაქტი', 'Contact', 'Контакт' ) ); ?></h4>
                    <ul class="footer-contact-list">
                        <li>
                            <span class="contact-icon" aria-hidden="true">📍</span>
                            <span><?php echo esc_html( dentogroup_address() ); ?></span>
                        </li>
                        <li>
                            <span class="contact-icon" aria-hidden="true">📞</span>
                            <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', dentogroup_phone() ) ); ?>">
                                <?php echo esc_html( dentogroup_phone() ); ?>
                            </a>
                        </li>
                        <li>
                            <span class="contact-icon" aria-hidden="true">✉</span>
                            <a href="mailto:<?php echo esc_attr( dentogroup_email() ); ?>">
                                <?php echo esc_html( dentogroup_email() ); ?>
                            </a>
                        </li>
                    </ul>

                    <!-- Working Hours -->
                    <div class="working-hours">
                        <h5><?php echo esc_html( dc_text( 'სამუშაო საათები', 'Working Hours', 'Рабочие часы' ) ); ?></h5>
                        <ul>
                            <li><?php echo esc_html( dc_text( 'ორშ–პარ: 9:00–20:00', 'Mon–Fri: 9:00–20:00', 'Пн–Пт: 9:00–20:00' ) ); ?></li>
                            <li><?php echo esc_html( dc_text( 'შაბ–კვი: 10:00–17:00', 'Sat–Sun: 10:00–17:00', 'Сб–Вс: 10:00–17:00' ) ); ?></li>
                            <li class="emergency"><?php echo esc_html( dc_text( 'გადაუდებელი: 24/7', 'Emergency: 24/7', 'Неотложная: 24/7' ) ); ?></li>
                        </ul>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <div class="container">
            <div class="footer-bottom-inner">
                <p class="copyright">
                    &copy; <?php echo date( 'Y' ); ?> DentoGroup.
                    <?php echo esc_html( dc_text( 'ყველა უფლება დაცულია.', 'All rights reserved.', 'Все права защищены.' ) ); ?>
                </p>
                <nav class="footer-legal-nav" aria-label="Legal navigation">
                    <a href="<?php echo esc_url( home_url( '/privacy-policy' ) ); ?>">
                        <?php echo esc_html( dc_text( 'კონფიდენციალობა', 'Privacy Policy', 'Конфиденциальность' ) ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/terms' ) ); ?>">
                        <?php echo esc_html( dc_text( 'პირობები', 'Terms of Service', 'Условия использования' ) ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/sitemap.xml' ) ); ?>">Sitemap</a>
                </nav>
            </div>
        </div>
    </div>

</footer>

<!-- Back to top button -->
<button id="back-to-top" class="back-to-top" aria-label="<?php esc_attr_e( 'Back to top', 'dentacare' ); ?>" hidden>
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <polyline points="18 15 12 9 6 15"/>
    </svg>
</button>

<?php wp_footer(); ?>
</body>
</html>
