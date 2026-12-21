<?php
/**
 * DentoGroup Theme Functions
 * @package DentoGroup
 * @version 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'DENTOGROUP_VERSION', '1.0.0' );
define( 'DENTOGROUP_DIR', get_template_directory() );
define( 'DENTOGROUP_URI', get_template_directory_uri() );

// ── Theme Setup ───────────────────────────────────────────────────────────────
function dentogroup_setup() {
    load_theme_textdomain( 'dentogroup', DENTOGROUP_DIR . '/languages' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_image_size( 'dentogroup-hero', 800, 600, true );
    add_image_size( 'dentogroup-service', 400, 300, true );
    add_image_size( 'dentogroup-team', 300, 400, true );
    register_nav_menus( array(
        'primary' => 'Primary Menu',
        'footer'  => 'Footer Menu',
    ) );
    add_theme_support( 'html5', array( 'search-form','comment-form','comment-list','gallery','caption','style','script' ) );
    add_theme_support( 'customize-selective-refresh-widgets' );
    add_theme_support( 'custom-logo', array( 'height'=>80,'width'=>200,'flex-width'=>true,'flex-height'=>true ) );
    add_theme_support( 'align-wide' );
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'editor-styles' );
}
add_action( 'after_setup_theme', 'dentogroup_setup' );

function dentogroup_content_width() { $GLOBALS['content_width'] = 1200; }
add_action( 'after_setup_theme', 'dentogroup_content_width', 0 );

/** Asset version = file modified time, so browsers fetch fresh CSS/JS after each deploy. */
function dentogroup_asset_ver( $rel ) {
    $path = DENTOGROUP_DIR . $rel;
    return file_exists( $path ) ? (string) filemtime( $path ) : DENTOGROUP_VERSION;
}

// ── Enqueue ───────────────────────────────────────────────────────────────────
function dentogroup_scripts() {
    wp_enqueue_style( 'dentogroup-fonts',
        'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&family=DM+Sans:wght@300;400;500&display=swap',
        array(), null );
    wp_enqueue_style( 'dentogroup-style',   get_stylesheet_uri(), array('dentogroup-fonts'), dentogroup_asset_ver( '/style.css' ) );
    wp_enqueue_style( 'dentogroup-header',  DENTOGROUP_URI . '/assets/css/header.css',     array('dentogroup-style'), dentogroup_asset_ver( '/assets/css/header.css' ) );
    wp_enqueue_style( 'dentogroup-hero',    DENTOGROUP_URI . '/assets/css/hero.css',       array('dentogroup-style'), dentogroup_asset_ver( '/assets/css/hero.css' ) );
    wp_enqueue_style( 'dentogroup-components', DENTOGROUP_URI . '/assets/css/components.css', array('dentogroup-style'), dentogroup_asset_ver( '/assets/css/components.css' ) );
    wp_enqueue_script( 'dentogroup-main',   DENTOGROUP_URI . '/assets/js/main.js',              array(), dentogroup_asset_ver( '/assets/js/main.js' ), true );
    wp_enqueue_script( 'dentogroup-lang',   DENTOGROUP_URI . '/assets/js/language-switcher.js', array('dentogroup-main'), dentogroup_asset_ver( '/assets/js/language-switcher.js' ), true );
    wp_localize_script( 'dentogroup-main', 'dentogroupData', array(
        'ajaxUrl'     => admin_url('admin-ajax.php'),
        'nonce'       => wp_create_nonce('dentogroup_nonce'),
        'currentLang' => dentogroup_get_current_language(),
        'pluginActive' => class_exists('DGB_API'),
        'apiBase'     => rest_url('dcb/v1/'),
        'strings'     => array(
            'bookingSuccess' => __('ვიზიტი წარმატებით დაჯავშნილია!','dentogroup'),
            'bookingError'   => __('შეცდომა. სცადეთ ხელახლა.','dentogroup'),
            'sending'        => __('გაგზავნა...','dentogroup'),
        ),
    ) );
}
add_action( 'wp_enqueue_scripts', 'dentogroup_scripts' );

// ── Widgets ───────────────────────────────────────────────────────────────────
function dentogroup_widgets_init() {
    register_sidebar( array( 'name'=>'Sidebar','id'=>'sidebar-1','before_widget'=>'<section id="%1$s" class="widget %2$s">','after_widget'=>'</section>','before_title'=>'<h3 class="widget-title">','after_title'=>'</h3>' ) );
    register_sidebar( array( 'name'=>'Footer','id'=>'footer-1','before_widget'=>'<div id="%1$s" class="footer-widget %2$s">','after_widget'=>'</div>','before_title'=>'<h4 class="footer-widget-title">','after_title'=>'</h4>' ) );
}
add_action( 'widgets_init', 'dentogroup_widgets_init' );

// ── Language ──────────────────────────────────────────────────────────────────
function dentogroup_get_current_language() {
    static $resolved = null;
    if ( $resolved !== null ) return $resolved;

    $supported = array('ka','en','ru');
    // URL param wins — keep it in the URL (no redirect-away) so /?lang=en stays a stable,
    // crawlable link; still set the cookie so it persists across pages without the param.
    if ( isset($_GET['lang']) && in_array($_GET['lang'], $supported) ) {
        $lang = $_GET['lang'];
        if ( !headers_sent() ) {
            setcookie('dentogroup_lang', $lang, time() + (86400 * 30), '/', '', is_ssl(), true);
        }
        return $resolved = $lang;
    }
    if ( isset($_COOKIE['dentogroup_lang']) && in_array($_COOKIE['dentogroup_lang'], $supported) ) return $resolved = $_COOKIE['dentogroup_lang'];
    return $resolved = 'ka';
}

function dc_text( $ka='', $en='', $ru='' ) {
    $lang = dentogroup_get_current_language();
    switch($lang){ case 'en': return $en?:$ka; case 'ru': return $ru?:$ka; default: return $ka; }
}

function dentogroup_language_switcher() {
    $current = dentogroup_get_current_language();
    $langs   = array(
        'ka' => array( 'flag' => '🇬🇪', 'label' => 'ქართული' ),
        'en' => array( 'flag' => '🇬🇧', 'label' => 'English' ),
        'ru' => array( 'flag' => '🇷🇺', 'label' => 'Русский' ),
    );
    $cur = $langs[ $current ];
    echo '<div class="lang-switcher" role="navigation" aria-label="Language Switcher">';
    echo '<button class="lang-current" aria-haspopup="true" aria-expanded="false">';
    echo '<span class="lang-flag">' . esc_html( $cur['flag'] ) . '</span>';
    echo '<svg class="lang-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>';
    echo '</button>';
    echo '<ul class="lang-dropdown" role="menu">';
    foreach ( $langs as $code => $data ) {
        $url    = home_url( '/?lang=' . $code );
        $active = ( $code === $current ) ? ' lang-active' : '';
        echo '<li role="menuitem"><a href="' . esc_url( $url ) . '" class="lang-option' . $active . '" data-lang="' . esc_attr( $code ) . '" hreflang="' . esc_attr( $code ) . '">';
        echo '<span class="lang-flag">' . esc_html( $data['flag'] ) . '</span>';
        echo '<span>' . esc_html( $data['label'] ) . '</span>';
        echo '</a></li>';
    }
    echo '</ul>';
    echo '</div>';
}

// ── Custom Post Types ─────────────────────────────────────────────────────────
function dentogroup_register_post_types() {
    register_post_type( 'dc_service', array(
        'labels'        => array('name'=>dc_text('სერვისები','Services','Услуги'),'singular_name'=>dc_text('სერვისი','Service','Услуга'),'add_new_item'=>dc_text('ახალი სერვისი','Add Service','Добавить услугу'),'all_items'=>dc_text('ყველა სერვისი','All Services','Все услуги')),
        'public'        => true, 'has_archive'=>true, 'show_in_rest'=>true,
        'menu_icon'     => 'dashicons-heart', 'menu_position'=>5,
        'supports'      => array('title','editor','thumbnail','excerpt','custom-fields'),
        'rewrite'       => array('slug'=>'services'),
    ) );
    register_post_type( 'dc_doctor', array(
        'labels'        => array('name'=>dc_text('ექიმები','Doctors','Врачи'),'singular_name'=>dc_text('ექიმი','Doctor','Врач'),'add_new_item'=>dc_text('ახალი ექიმი','Add Doctor','Добавить врача'),'all_items'=>dc_text('ყველა ექიმი','All Doctors','Все врачи')),
        'public'        => true, 'has_archive'=>true, 'show_in_rest'=>true,
        'menu_icon'     => 'dashicons-id-alt', 'menu_position'=>6,
        'supports'      => array('title','editor','thumbnail','excerpt','custom-fields'),
        'rewrite'       => array('slug'=>'doctors'),
    ) );
    register_post_type( 'dc_testimonial', array(
        'labels'        => array('name'=>dc_text('შეფასებები','Testimonials','Отзывы'),'singular_name'=>dc_text('შეფასება','Testimonial','Отзыв'),'all_items'=>dc_text('ყველა შეფასება','All Testimonials','Все отзывы')),
        'public'        => false, 'show_ui'=>true, 'show_in_rest'=>true,
        'menu_icon'     => 'dashicons-format-quote', 'menu_position'=>7,
        'supports'      => array('title','editor','custom-fields'),
    ) );
}
add_action( 'init', 'dentogroup_register_post_types' );

// ── Meta Boxes ────────────────────────────────────────────────────────────────
function dentogroup_add_meta_boxes() {
    add_meta_box('dg_service_i18n', 'სერვისის სათაური (3 ენა)', 'dentogroup_service_i18n_box', 'dc_service', 'normal', 'high');
    add_meta_box('dg_doctor_info',  'ექიმის ინფო',              'dentogroup_doctor_meta_box',  'dc_doctor',  'normal', 'high');
}
add_action('add_meta_boxes','dentogroup_add_meta_boxes');

function dentogroup_service_i18n_box($post) {
    wp_nonce_field('dg_service_i18n','dg_service_i18n_nonce');
    $ka = get_post_meta($post->ID,'_service_title_ka',true);
    $en = get_post_meta($post->ID,'_service_title_en',true);
    $ru = get_post_meta($post->ID,'_service_title_ru',true);
    echo '<p style="color:#666;font-size:12px;margin-bottom:12px">სათაური ენების მიხედვით (ცარიელი = Post Title გამოიყენება)</p>';
    echo '<table class="form-table"><tr><th>🇬🇪 ქართული</th><td><input type="text" name="service_title_ka" value="'.esc_attr($ka).'" class="large-text" placeholder="ქართული სათაური..."></td></tr>';
    echo '<tr><th>🇬🇧 English</th><td><input type="text" name="service_title_en" value="'.esc_attr($en).'" class="large-text" placeholder="English title..."></td></tr>';
    echo '<tr><th>🇷🇺 Русский</th><td><input type="text" name="service_title_ru" value="'.esc_attr($ru).'" class="large-text" placeholder="Заголовок на русском..."></td></tr></table>';
}

function dentogroup_doctor_meta_box($post) {
    wp_nonce_field('dg_doctor_meta','dg_doctor_nonce');
    $fields = array('_dc_specialty_ka'=>'სპეციალობა (KA)','_dc_specialty_en'=>'Specialty (EN)','_dc_specialty_ru'=>'Специальность (RU)','_dc_experience'=>'გამოცდილება (წელი)','_dc_phone'=>'ტელეფონი');
    echo '<table class="form-table">';
    foreach($fields as $key=>$label){
        $val = get_post_meta($post->ID,$key,true);
        $type = ($key==='_dc_experience')?'number':'text';
        echo '<tr><th>'.esc_html($label).'</th><td><input type="'.$type.'" name="'.esc_attr(ltrim($key,'_')).'" value="'.esc_attr($val).'" class="regular-text"></td></tr>';
    }
    echo '</table>';
}

function dentogroup_save_meta_boxes($post_id) {
    if(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)return;
    if(!current_user_can('edit_post',$post_id))return;
    // Service i18n
    if(isset($_POST['dg_service_i18n_nonce'])&&wp_verify_nonce($_POST['dg_service_i18n_nonce'],'dg_service_i18n')){
        foreach(array('service_title_ka','service_title_en','service_title_ru') as $f){
            update_post_meta($post_id,'_'.$f,sanitize_text_field($_POST[$f]??''));
        }
    }
    // Doctor meta
    if(isset($_POST['dg_doctor_nonce'])&&wp_verify_nonce($_POST['dg_doctor_nonce'],'dg_doctor_meta')){
        foreach(array('dc_specialty_ka','dc_specialty_en','dc_specialty_ru','dc_experience','dc_phone') as $f){
            update_post_meta($post_id,'_'.$f,sanitize_text_field($_POST[$f]??''));
        }
    }
}
add_action('save_post','dentogroup_save_meta_boxes');

// Helper: get service title in current language
function dentogroup_service_title($post_id=null){
    if(!$post_id) $post_id=get_the_ID();
    $lang = dentogroup_get_current_language();
    $title = get_post_meta($post_id,'_service_title_'.$lang,true);
    if(!$title) $title = get_post_meta($post_id,'_service_title_ka',true);
    if(!$title) $title = get_the_title($post_id);
    return $title;
}

// ── Customizer ────────────────────────────────────────────────────────────────
function dentogroup_customize_register($wp_customize){
    // Panel
    $wp_customize->add_panel('dg_panel',array('title'=>'DentoGroup Settings','priority'=>10));

    // ── Hero Section ─────────────────────────────────────────────
    $wp_customize->add_section('dg_hero',array('title'=>'Hero სექცია','panel'=>'dg_panel','priority'=>10));
    $wp_customize->add_setting('dg_hero_image',array('default'=>'','sanitize_callback'=>'esc_url_raw'));
    $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize,'dg_hero_image',array(
        'label'=>'Hero ფოტო','description'=>'რეკომენდებული: 800×600px','section'=>'dg_hero')));
    $wp_customize->add_setting('dg_hero_badge',array('default'=>'','sanitize_callback'=>'sanitize_text_field'));
    $wp_customize->add_control('dg_hero_badge',array('label'=>'Badge ტექსტი','section'=>'dg_hero','type'=>'text'));
    $wp_customize->add_setting('dg_hero_title_ka',array('default'=>'თქვენი ღიმილი — ჩვენი სიამაყე','sanitize_callback'=>'sanitize_text_field'));
    $wp_customize->add_control('dg_hero_title_ka',array('label'=>'სათაური (KA)','section'=>'dg_hero','type'=>'text'));
    $wp_customize->add_setting('dg_hero_title_en',array('default'=>'Your Smile — Our Pride','sanitize_callback'=>'sanitize_text_field'));
    $wp_customize->add_control('dg_hero_title_en',array('label'=>'სათაური (EN)','section'=>'dg_hero','type'=>'text'));
    $wp_customize->add_setting('dg_hero_title_ru',array('default'=>'Ваша улыбка — Наша гордость','sanitize_callback'=>'sanitize_text_field'));
    $wp_customize->add_control('dg_hero_title_ru',array('label'=>'სათაური (RU)','section'=>'dg_hero','type'=>'text'));

    // ── About Section ─────────────────────────────────────────────
    $wp_customize->add_section('dg_about',array('title'=>'About სექცია','panel'=>'dg_panel','priority'=>20));
    $wp_customize->add_setting('dg_about_image',array('default'=>'','sanitize_callback'=>'esc_url_raw'));
    $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize,'dg_about_image',array(
        'label'=>'About ფოტო','description'=>'რეკომენდებული: 600×700px','section'=>'dg_about')));

    // ── Contact ───────────────────────────────────────────────────
    $wp_customize->add_section('dg_contact',array('title'=>'საკონტაქტო ინფო','panel'=>'dg_panel','priority'=>30));
    $defaults = array(
        'dg_address' => 'V.Bochorishvili 24, Tbilisi',
        'dg_phone'   => '+995 599 20 33 55',
        'dg_email'   => 'info@dentogroup.ge',
    );
    $labels = array('dg_address'=>'მისამართი','dg_phone'=>'ტელეფონი','dg_email'=>'ელ-ფოსტა');
    foreach($defaults as $key=>$def){
        $wp_customize->add_setting($key,array('default'=>$def,'sanitize_callback'=>'sanitize_text_field'));
        $wp_customize->add_control($key,array('label'=>$labels[$key],'section'=>'dg_contact','type'=>'text'));
    }

    // ── Testimonials toggle ───────────────────────────────────────
    $wp_customize->add_section('dg_testimonials_sec',array('title'=>'შეფასებები','panel'=>'dg_panel','priority'=>40));
    $wp_customize->add_setting('dg_show_testimonials',array('default'=>1,'sanitize_callback'=>'absint'));
    $wp_customize->add_control('dg_show_testimonials',array('label'=>'შეფასებების სექცია ჩართულია','section'=>'dg_testimonials_sec','type'=>'checkbox'));

    // ── Colors ───────────────────────────────────────────────────
    $wp_customize->add_section('dg_colors',array('title'=>'ფერები','panel'=>'dg_panel','priority'=>50));
    $wp_customize->add_setting('dg_primary_color',array('default'=>'#1a6fa8','sanitize_callback'=>'sanitize_hex_color'));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize,'dg_primary_color',array('label'=>'Primary Color','section'=>'dg_colors')));
    $wp_customize->add_setting('dg_accent_color',array('default'=>'#2aab7e','sanitize_callback'=>'sanitize_hex_color'));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize,'dg_accent_color',array('label'=>'Accent Color','section'=>'dg_colors')));
}
add_action('customize_register','dentogroup_customize_register');

function dentogroup_customizer_css(){
    $p=get_theme_mod('dg_primary_color','#1a6fa8');
    $a=get_theme_mod('dg_accent_color','#2aab7e');
    echo '<style>:root{--dc-primary:'.sanitize_hex_color($p).';--dc-accent:'.sanitize_hex_color($a).';}</style>';
}
add_action('wp_head','dentogroup_customizer_css');

// ── SEO hreflang ─────────────────────────────────────────────────────────────
function dentogroup_add_hreflang(){
    foreach(array('ka','en','ru') as $lang){
        echo '<link rel="alternate" hreflang="'.esc_attr($lang).'" href="'.esc_url(home_url('/?lang='.$lang)).'" />'."\n";
    }
}
add_action('wp_head','dentogroup_add_hreflang');

// ── Helper functions ──────────────────────────────────────────────────────────
function dentogroup_phone()   { return get_theme_mod('dg_phone','+995 599 20 33 55'); }
function dentogroup_email()   { return get_theme_mod('dg_email','info@dentogroup.ge'); }
function dentogroup_address() { return get_theme_mod('dg_address','V.Bochorishvili 24, Tbilisi'); }

function dentogroup_excerpt($limit=20){
    $e=explode(' ',get_the_excerpt());
    if(count($e)>=$limit){array_splice($e,$limit);return implode(' ',$e).'...';}
    return implode(' ',$e);
}
add_filter('excerpt_length',fn()=>20,999);

// ── TGM Plugin Activation (Booking Plugin requirement) ────────────────────────
function dentogroup_required_plugins(){
    $plugins = array(
        array(
            'name'     => 'DentoGroup Booking Manager',
            'slug'     => 'dentogroup-booking',
            'source'   => DENTOGROUP_DIR.'/plugins/dentogroup-booking.zip',
            'required' => true,
        ),
    );
    tgmpa( $plugins, array(
        'id'           => 'dentogroup',
        'default_path' => '',
        'menu'         => 'tgmpa-install-plugins',
        'has_notices'  => true,
        'dismissable'  => false,
        'dismiss_msg'  => '',
        'is_automatic' => false,
        'message'      => '<strong>DentoGroup Booking</strong> plugin-ი სავალდებულოა ჩაწერის ფუნქციონალისთვის.',
    ));
}
add_action('tgmpa_register','dentogroup_required_plugins');

// ── Fallback menu ─────────────────────────────────────────────────────────────
function dentogroup_fallback_menu(){
    $lang = dentogroup_get_current_language();
    $h    = home_url('/');
    $items = array(
        'ka' => array(
            $h            => 'მთავარი',
            $h.'#services'=> 'სერვისები',
            $h.'#doctors' => 'ექიმები',
            $h.'#about'   => 'ჩვენს შესახებ',
            $h.'#booking' => 'კონტაქტი',
        ),
        'en' => array(
            $h            => 'Home',
            $h.'#services'=> 'Services',
            $h.'#doctors' => 'Doctors',
            $h.'#about'   => 'About Us',
            $h.'#booking' => 'Contact',
        ),
        'ru' => array(
            $h            => 'Главная',
            $h.'#services'=> 'Услуги',
            $h.'#doctors' => 'Врачи',
            $h.'#about'   => 'О нас',
            $h.'#booking' => 'Контакты',
        ),
    );
    $menu = $items[$lang] ?? $items['ka'];
    echo '<ul class="nav-menu">';
    foreach($menu as $url=>$label){
        $active = ( $url === $h && ( is_front_page() || is_home() ) ) ? ' current-menu-item' : '';
        echo '<li class="menu-item'.$active.'"><a href="'.esc_url($url).'">'.esc_html($label).'</a></li>';
    }
    echo '</ul>';
}

function dentogroup_social_links() {
    return array(
        'facebook'  => get_theme_mod('dg_facebook',  '#'),
        'instagram' => get_theme_mod('dg_instagram', '#'),
        'youtube'   => get_theme_mod('dg_youtube',   '#'),
    );
}

// ── SEO — Schema.org + Meta tags ─────────────────────────────────────────────
function dentogroup_seo_head() {
    // Only add if no SEO plugin is active (RankMath, Yoast, etc.)
    if ( defined('RANK_MATH_VERSION') || defined('WPSEO_VERSION') || defined('AIOSEO_VERSION') ) return;

    $name    = get_bloginfo('name');
    $desc    = get_bloginfo('description');
    $logo    = get_theme_mod('custom_logo') ? wp_get_attachment_image_url(get_theme_mod('custom_logo'),'full') : '';
    $phone   = dentogroup_phone();
    $email   = dentogroup_email();
    $address = dentogroup_address();
    $url     = home_url('/');
    $lang    = dentogroup_get_current_language();

    // Open Graph
    echo '<meta property="og:type" content="website">'."\n";
    echo '<meta property="og:site_name" content="'.esc_attr($name).'">'."\n";
    echo '<meta property="og:locale" content="'.esc_attr($lang === 'en' ? 'en_US' : ($lang === 'ru' ? 'ru_RU' : 'ka_GE')).'">'."\n";
    echo '<meta property="og:url" content="'.esc_url(get_permalink() ?: $url).'">'."\n";
    if(is_singular()){
        echo '<meta property="og:title" content="'.esc_attr(get_the_title()).'">'."\n";
        if(has_post_thumbnail()){
            echo '<meta property="og:image" content="'.esc_url(get_the_post_thumbnail_url(null,'large')).'">'."\n";
        }
    } else {
        echo '<meta property="og:title" content="'.esc_attr($name).'">'."\n";
        echo '<meta property="og:description" content="'.esc_attr($desc).'">'."\n";
        if($logo) echo '<meta property="og:image" content="'.esc_url($logo).'">'."\n";
    }

    // Twitter Card
    echo '<meta name="twitter:card" content="summary_large_image">'."\n";
    echo '<meta name="twitter:title" content="'.esc_attr(is_singular()?get_the_title():$name).'">'."\n";

    // Schema.org — Dental Clinic (LocalBusiness)
    $schema = array(
        '@context'        => 'https://schema.org',
        '@type'           => 'Dentist',
        'name'            => $name,
        'url'             => $url,
        'telephone'       => $phone,
        'email'           => $email,
        'description'     => $desc,
        'address'         => array(
            '@type'           => 'PostalAddress',
            'streetAddress'   => $address,
            'addressLocality' => 'Tbilisi',
            'addressCountry'  => 'GE',
        ),
        'geo' => array(
            '@type'     => 'GeoCoordinates',
            'latitude'  => get_theme_mod('dg_map_lat', '41.7213839'),
            'longitude' => get_theme_mod('dg_map_lng', '44.7806208'),
        ),
        'hasMap' => get_theme_mod('dg_map_place_url','https://maps.app.goo.gl/pF8eMAeUhUKx6ntN7'),
        'openingHoursSpecification' => dentogroup_schema_hours(),
        'priceRange'      => '$$',
        'currenciesAccepted' => 'GEL',
        'paymentAccepted' => 'Cash, Credit Card',
        'sameAs'          => array_values( array_filter( dentogroup_social_links(), fn($v) => $v && $v !== '#' ) ),
    );
    if($logo) $schema['logo'] = $logo;
    echo '<script type="application/ld+json">'.wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT).'</script>'."\n";
}
add_action('wp_head','dentogroup_seo_head', 5);

function dentogroup_schema_hours() {
    $days_map = array(
        'monday'=>'Mo','tuesday'=>'Tu','wednesday'=>'We',
        'thursday'=>'Th','friday'=>'Fr','saturday'=>'Sa','sunday'=>'Su',
    );
    $wh = get_option('dg_working_hours', array());
    if(!$wh) $wh = array(
        'monday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1),
        'tuesday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1),
        'wednesday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1),
        'thursday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1),
        'friday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1),
        'saturday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1),
        'sunday'=>array('open'=>'10:00','close'=>'20:00','enabled'=>1),
    );
    $specs = array();
    foreach($wh as $day => $info){
        if(empty($info['enabled'])) continue;
        $specs[] = array(
            '@type'     => 'OpeningHoursSpecification',
            'dayOfWeek' => 'https://schema.org/'.$days_map[$day],
            'opens'     => $info['open'],
            'closes'    => $info['close'],
        );
    }
    return $specs;
}

// Canonical URL
function dentogroup_canonical() {
    if ( defined('RANK_MATH_VERSION') || defined('WPSEO_VERSION') ) return;
    $url  = get_permalink() ?: home_url('/');
    $lang = dentogroup_get_current_language();
    if ( $lang !== 'ka' ) $url = add_query_arg( 'lang', $lang, $url );
    echo '<link rel="canonical" href="'.esc_url($url).'">'."\n";
}
add_action('wp_head','dentogroup_canonical', 4);

// ── Customizer: Working Hours + Map ──────────────────────────────────────────
add_action('customize_register','dentogroup_customize_extra', 20);
function dentogroup_customize_extra($wp_customize){

    // ── Working Hours section ─────────────────────────────────────────────
    $wp_customize->add_section('dg_hours',array(
        'title'    => '⏰ სამუშაო საათები',
        'panel'    => 'dg_panel',
        'priority' => 35,
    ));

    $days = array(
        'monday'=>'ორშაბათი','tuesday'=>'სამშაბათი','wednesday'=>'ოთხშაბათი',
        'thursday'=>'ხუთშაბათი','friday'=>'პარასკევი','saturday'=>'შაბათი','sunday'=>'კვირა',
    );
    $defaults = array(
        'monday'   =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'tuesday'  =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'wednesday'=>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'thursday' =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'friday'   =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'saturday' =>array('open'=>'10:00','close'=>'17:00','enabled'=>1),
        'sunday'   =>array('open'=>'10:00','close'=>'17:00','enabled'=>0),
    );
    foreach($days as $key => $label){
        $d = $defaults[$key];
        $wp_customize->add_setting('dg_wh_'.$key.'_enabled',array('default'=>$d['enabled'],'sanitize_callback'=>'absint'));
        $wp_customize->add_control('dg_wh_'.$key.'_enabled',array('label'=>$label.' — ღია','section'=>'dg_hours','type'=>'checkbox'));
        $wp_customize->add_setting('dg_wh_'.$key.'_open',array('default'=>$d['open'],'sanitize_callback'=>'sanitize_text_field'));
        $wp_customize->add_control('dg_wh_'.$key.'_open',array('label'=>$label.' გახსნა','section'=>'dg_hours','type'=>'text'));
        $wp_customize->add_setting('dg_wh_'.$key.'_close',array('default'=>$d['close'],'sanitize_callback'=>'sanitize_text_field'));
        $wp_customize->add_control('dg_wh_'.$key.'_close',array('label'=>$label.' დახურვა','section'=>'dg_hours','type'=>'text'));
    }

    // ── Map section ───────────────────────────────────────────────────────
    $wp_customize->add_section('dg_map',array(
        'title'    => '🗺 რუკა',
        'panel'    => 'dg_panel',
        'priority' => 36,
    ));
    $wp_customize->add_setting('dg_map_lat',array('default'=>'41.7213839','sanitize_callback'=>'sanitize_text_field'));
    $wp_customize->add_control('dg_map_lat',array('label'=>'Latitude (განედი)','description'=>'მაგ: 41.7213839','section'=>'dg_map','type'=>'text'));
    $wp_customize->add_setting('dg_map_lng',array('default'=>'44.7806208','sanitize_callback'=>'sanitize_text_field'));
    $wp_customize->add_control('dg_map_lng',array('label'=>'Longitude (გრძედი)','description'=>'მაგ: 44.7806208','section'=>'dg_map','type'=>'text'));
    $wp_customize->add_setting('dg_map_zoom',array('default'=>'15','sanitize_callback'=>'absint'));
    $wp_customize->add_control('dg_map_zoom',array('label'=>'Zoom (1-20)','section'=>'dg_map','type'=>'number','input_attrs'=>array('min'=>1,'max'=>20)));
    $wp_customize->add_setting('dg_map_embed_url',array('default'=>'','sanitize_callback'=>'esc_url_raw'));
    $wp_customize->add_control('dg_map_embed_url',array(
        'label'       => 'Google Maps Embed URL',
        'description' => 'Google Maps → Share → Embed → src= ბმული',
        'section'     => 'dg_map',
        'type'        => 'text',
    ));
    $wp_customize->add_setting('dg_map_place_url',array('default'=>'https://maps.app.goo.gl/pF8eMAeUhUKx6ntN7','sanitize_callback'=>'esc_url_raw'));
    $wp_customize->add_control('dg_map_place_url',array(
        'label'       => 'Google Maps ბიზნეს ბმული',
        'description' => 'maps.app.goo.gl/... ბმული — ამ ბმულს გამოიყენებს "მისამართი" კლიკი',
        'section'     => 'dg_map',
        'type'        => 'text',
    ));
    $wp_customize->add_setting('dg_show_map',array('default'=>1,'sanitize_callback'=>'absint'));
    $wp_customize->add_control('dg_show_map',array('label'=>'რუკა გამოჩნდეს კონტაქტის სექციაში','section'=>'dg_map','type'=>'checkbox'));
}

// Helper: get working hours from customizer
function dentogroup_get_working_hours(){
    $days = array('monday','tuesday','wednesday','thursday','friday','saturday','sunday');
    $defaults = array(
        'monday'   =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'tuesday'  =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'wednesday'=>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'thursday' =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'friday'   =>array('open'=>'09:00','close'=>'20:00','enabled'=>1),
        'saturday' =>array('open'=>'10:00','close'=>'17:00','enabled'=>1),
        'sunday'   =>array('open'=>'10:00','close'=>'17:00','enabled'=>0),
    );
    $result = array();
    foreach($days as $day){
        $result[$day] = array(
            'enabled' => (int) get_theme_mod('dg_wh_'.$day.'_enabled', $defaults[$day]['enabled']),
            'open'    => get_theme_mod('dg_wh_'.$day.'_open',  $defaults[$day]['open']),
            'close'   => get_theme_mod('dg_wh_'.$day.'_close', $defaults[$day]['close']),
        );
    }
    return $result;
}

// Helper: render map embed
function dentogroup_render_map(){
    if(!get_theme_mod('dg_show_map',1)) return;
    $embed_url = get_theme_mod('dg_map_embed_url','');
    $lat  = get_theme_mod('dg_map_lat','41.7213839');
    $lng  = get_theme_mod('dg_map_lng','44.7806208');
    $zoom = get_theme_mod('dg_map_zoom','15');
    $name = urlencode(get_bloginfo('name').' '.dentogroup_address());
    // If place URL is set, use coordinates for embed (place URLs can't be embedded directly)
    $place_url = get_theme_mod('dg_map_place_url','');
    if($embed_url){
        $src = $embed_url;
    } else {
        // Embed using exact coordinates for accuracy
        $src = "https://maps.google.com/maps?q={$lat},{$lng}&z={$zoom}&output=embed&hl=".dentogroup_get_current_language();
    }
    echo '<div class="dg-map-wrap">';
    echo '<iframe src="'.esc_url($src).'" width="100%" height="420" style="border:0;border-radius:12px" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="'.esc_attr(dentogroup_address()).'"></iframe>';
    echo '</div>';
}

// ── AJAX Booking Handler (Fallback when plugin not active) ───────────────────
function dentogroup_booking_ajax_handler() {
    // Check if JSON input
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        // Fallback to POST data
        $data = $_POST;
    }

    // Verify nonce
    if ( ! isset( $data['nonce'] ) || ! wp_verify_nonce( $data['nonce'], 'dentogroup_booking_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
    }

    // Sanitize inputs
    $patient_name = sanitize_text_field( $data['patient_name'] ?? $data['name'] ?? '' );
    $phone        = sanitize_text_field( $data['phone'] ?? '' );
    $email        = sanitize_email( $data['email'] ?? '' );
    $service      = sanitize_text_field( $data['service'] ?? '' );
    $date         = sanitize_text_field( $data['date'] ?? '' );
    $time         = sanitize_text_field( $data['time'] ?? '' );
    $note         = sanitize_textarea_field( $data['note'] ?? '' );
    $lang         = sanitize_text_field( $data['lang'] ?? 'ka' );

    // Validate required fields
    if ( empty( $patient_name ) || empty( $phone ) ) {
        wp_send_json_error( array( 'message' => dc_text( 'სახელი და ტელეფონი სავალდებულოა.', 'Name and phone are required.', 'Имя и телефон обязательны.' ) ) );
    }

    // Check if plugin is active and save to database
    if ( function_exists( 'dgb_get_table' ) ) {
        $booking_data = array(
            'patient_name' => $patient_name,
            'phone'        => $phone,
            'email'        => $email,
            'service'      => $service,
            'date'         => $date,
            'time'         => $time,
            'note'         => $note,
            'lang'         => $lang,
            'status'       => 'pending',
        );
        $id = DGB_DB::insert( $booking_data );
        if ( ! $id ) {
            wp_send_json_error( array( 'message' => 'Failed to save booking.' ) );
        }
        // Notify admin via plugin
        DGB_Email::send_admin_new( (array) DGB_DB::get( $id ) );
    } else {
        // Fallback to email only
        // Prepare email content
        $subject = dc_text( 'ახალი ვიზიტის ჯავშანი - DentoGroup', 'New Appointment Booking - DentoGroup', 'Новая запись на прием - DentoGroup' );
        $message = dc_text( 'ახალი ვიზიტის ჯავშანი:', 'New appointment booking:', 'Новая запись на прием:' ) . "\n\n";
        $message .= dc_text( 'სახელი:', 'Name:', 'Имя:' ) . " {$patient_name}\n";
        $message .= dc_text( 'ტელეფონი:', 'Phone:', 'Телефон:' ) . " {$phone}\n";
        if ( $email ) $message .= dc_text( 'ელ-ფოსტა:', 'Email:', 'Эл. почта:' ) . " {$email}\n";
        if ( $service ) $message .= dc_text( 'სერვისი:', 'Service:', 'Услуга:' ) . " {$service}\n";
        if ( $date ) $message .= dc_text( 'თარიღი:', 'Date:', 'Дата:' ) . " {$date}\n";
        if ( $time ) $message .= dc_text( 'დრო:', 'Time:', 'Время:' ) . " {$time}\n";
        if ( $note ) $message .= dc_text( 'შენიშვნა:', 'Note:', 'Примечание:' ) . " {$note}\n";
        $message .= "\n" . dc_text( 'ენა:', 'Language:', 'Язык:' ) . " {$lang}\n";

        // Send email to admin
        $admin_email = get_option( 'admin_email' );
        $headers = array( 'Content-Type: text/plain; charset=UTF-8' );
        $sent = wp_mail( $admin_email, $subject, $message, $headers );

        if ( ! $sent ) {
            wp_send_json_error( array( 'message' => dc_text( 'შეცდომა ელ-ფოსტის გაგზავნაში. სცადეთ ხელახლა.', 'Error sending email. Please try again.', 'Ошибка отправки email. Попробуйте снова.' ) ) );
        }
    }

    wp_send_json_success( array( 'message' => dc_text( 'ვიზიტი წარმატებით დაჯავშნილია! მალე დაგიკავშირდებით.', 'Appointment booked successfully! We will contact you soon.', 'Запись принята успешно! Мы свяжемся с вами в ближайшее время.' ) ) );
}
add_action( 'wp_ajax_dentogroup_booking', 'dentogroup_booking_ajax_handler' );
add_action( 'wp_ajax_nopriv_dentogroup_booking', 'dentogroup_booking_ajax_handler' );

// ── Homepage redesign (2026) ──────────────────────────────────────────────────
require_once DENTOGROUP_DIR . '/inc/homepage.php';
