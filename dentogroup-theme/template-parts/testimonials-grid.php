<?php
/**
 * Template Part: Testimonials Grid
 * @package DentoGroup
 */

$testimonials_query = new WP_Query( array(
    'post_type'      => 'dc_testimonial',
    'posts_per_page' => 3,
    'post_status'    => 'publish',
    'orderby'        => 'rand',
) );

echo '<div class="testimonials-grid grid-3">';

if ( $testimonials_query->have_posts() ) :
    while ( $testimonials_query->have_posts() ) :
        $testimonials_query->the_post();
        $rating = get_post_meta( get_the_ID(), '_dc_rating', true ) ?: 5;
        $role   = get_post_meta( get_the_ID(), '_dc_patient_role', true );
        $stars  = str_repeat( '★', (int) $rating );
        ?>
        <blockquote class="card testimonial-card">
            <div class="stars" aria-label="<?php echo esc_attr( $rating . ' stars' ); ?>"><?php echo esc_html( $stars ); ?></div>
            <p class="testimonial-text"><?php echo wp_kses_post( get_the_content() ); ?></p>
            <footer class="testimonial-author">
                <div class="author-avatar" aria-hidden="true">
                    <?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?>
                </div>
                <div class="author-info">
                    <cite class="author-name"><?php the_title(); ?></cite>
                    <?php if ( $role ) : ?>
                    <span class="author-role"><?php echo esc_html( $role ); ?></span>
                    <?php endif; ?>
                </div>
            </footer>
        </blockquote>
    <?php endwhile;
    wp_reset_postdata();
else :
    // Default testimonials
    $defaults = array(
        array(
            'text' => dc_text(
                'საოცარი კლინიკა! პირველი ვიზიტიდან ძალიან კომფორტულად ვიგრძენი თავი. ექიმები პროფესიონალები და მეგობრული ხალხია.',
                'Amazing clinic! From the very first visit I felt incredibly comfortable. The doctors are professional and friendly.',
                'Замечательная клиника! С первого визита я чувствовал себя очень комфортно. Врачи профессиональные и дружелюбные.'
            ),
            'author' => dc_text( 'ნინო მახარაძე', 'Nino Makharadze', 'Нино Махарадзе' ),
            'role'   => dc_text( 'პაციენტი · 3 წელი', 'Patient · 3 years', 'Пациент · 3 года' ),
            'init'   => 'ნ',
        ),
        array(
            'text' => dc_text(
                'ვინირების დასმა ზუსტად ისე გამოვიდა, როგორც ვოცნებობდი. DentoGroup-ს ყველას ვურჩევ!',
                'The veneers turned out exactly as I had dreamed. I recommend DentoGroup to everyone!',
                'Виниры получились именно такими, о каких я мечтал. Рекомендую DentoGroup всем!'
            ),
            'author' => dc_text( 'გიორგი კვარაცხელია', 'Giorgi Kvaratskhelia', 'Гиорги Кварацхелиа' ),
            'role'   => dc_text( 'პაციენტი · 1 წელი', 'Patient · 1 year', 'Пациент · 1 год' ),
            'init'   => 'გ',
        ),
        array(
            'text' => dc_text(
                'შვილი პირველად ექიმთან მეშინოდა, მაგრამ DentoGroup-ში ისე კარგად მოეპყრნენ — ახლა ვიზიტს არ ეშინია!',
                'My child was scared of the dentist at first, but DentoGroup treated them so well — now they\'re not afraid of visits!',
                'Мой ребёнок сначала боялся врача, но в DentoGroup так хорошо с ним обращались — теперь он не боится визитов!'
            ),
            'author' => dc_text( 'სალომე ბერიძე', 'Salome Beridze', 'Саломе Беридзе' ),
            'role'   => dc_text( 'პაციენტი · 2 წელი', 'Patient · 2 years', 'Пациент · 2 года' ),
            'init'   => 'ს',
        ),
    );
    $colors = array( '#1a6fa8', '#2aab7e', '#9b59b6' );
    foreach ( $defaults as $i => $t ) :
        ?>
        <blockquote class="card testimonial-card">
            <div class="stars" aria-label="5 stars">★★★★★</div>
            <p class="testimonial-text"><?php echo esc_html( $t['text'] ); ?></p>
            <footer class="testimonial-author">
                <div class="author-avatar" style="background:<?php echo esc_attr( $colors[ $i ] ); ?>" aria-hidden="true">
                    <?php echo esc_html( $t['init'] ); ?>
                </div>
                <div class="author-info">
                    <cite class="author-name"><?php echo esc_html( $t['author'] ); ?></cite>
                    <span class="author-role"><?php echo esc_html( $t['role'] ); ?></span>
                </div>
            </footer>
        </blockquote>
    <?php endforeach;
endif;

echo '</div>';
?>
