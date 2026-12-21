<?php
/**
 * Homepage (2026 redesign): assets, Customizer settings and helpers.
 * @package DentoGroup
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// ── Assets (front page only) ────────────────────────────────────────────────
function dentogroup_hp_assets() {
    if ( ! is_front_page() ) return;
    wp_enqueue_style( 'dentogroup-hp-font',
        'https://fonts.googleapis.com/css2?family=Noto+Sans+Georgian:wght@400;500;600;700;800&family=Noto+Sans:wght@400;500;600;700;800&display=swap',
        array(), null );
    wp_enqueue_style( 'dentogroup-home', DENTOGROUP_URI . '/assets/css/home.css',
        array( 'dentogroup-style', 'dentogroup-header', 'dentogroup-hero', 'dentogroup-components', 'dentogroup-hp-font' ),
        filemtime( DENTOGROUP_DIR . '/assets/css/home.css' ) );
    wp_enqueue_script( 'dentogroup-home', DENTOGROUP_URI . '/assets/js/home.js', array(),
        filemtime( DENTOGROUP_DIR . '/assets/js/home.js' ), true );
    wp_localize_script( 'dentogroup-home', 'dgHome', array(
        'bookUrl' => rest_url( 'dcb/v1/public/book' ),
        'nonce'   => wp_create_nonce( 'dentogroup_booking_nonce' ),
        'hours'   => dentogroup_get_working_hours(),
        'lang'    => dentogroup_get_current_language(),
        'i18n'    => array(
            'openToday' => dc_text( 'ღიაა დღეს', 'Open today', 'Сегодня открыто' ),
            'closed'    => dc_text( 'დღეს დაკეტილია', 'Closed today', 'Сегодня закрыто' ),
            'required'  => dc_text( 'შეიყვანეთ სახელი და ტელეფონი', 'Please enter your name and phone', 'Введите имя и телефон' ),
            'sending'   => dc_text( 'იგზავნება...', 'Sending...', 'Отправка...' ),
            'success'   => dc_text( 'მადლობა! მალე გადმოგირეკავთ.', 'Thank you! We will call you back shortly.', 'Спасибо! Мы скоро перезвоним.' ),
            'error'     => dc_text( 'ვერ გაიგზავნა. დაგვირეკეთ: ', 'Could not send. Please call us: ', 'Не удалось отправить. Позвоните нам: ' ) . dentogroup_phone(),
            'callback'  => dc_text( 'გადმორეკვის მოთხოვნა (მთავარი გვერდი)', 'Callback request (homepage)', 'Запрос обратного звонка (главная)' ),
        ),
    ) );
}
add_action( 'wp_enqueue_scripts', 'dentogroup_hp_assets', 20 );

function dentogroup_hp_body_class( $classes ) {
    if ( is_front_page() ) $classes[] = 'dg-hp';
    return $classes;
}
add_filter( 'body_class', 'dentogroup_hp_body_class' );

// ── Helpers ─────────────────────────────────────────────────────────────────
function dentogroup_hp_mod( $key, $default = '' ) {
    return trim( (string) get_theme_mod( $key, $default ) );
}

/** Per-language theme mod: tries key_{lang}, falls back to key_ka. */
function dentogroup_hp_mod_l( $key ) {
    $lang = dentogroup_get_current_language();
    $v = dentogroup_hp_mod( $key . '_' . $lang );
    return $v !== '' ? $v : dentogroup_hp_mod( $key . '_ka' );
}

function dentogroup_phone_href() {
    return 'tel:' . preg_replace( '/[^0-9+]/', '', dentogroup_phone() );
}

/** Phone without the +995 country code, e.g. "599 20 33 55". */
function dentogroup_phone_short() {
    return trim( preg_replace( '/^\+?995\s*/', '', dentogroup_phone() ) );
}

function dentogroup_whatsapp_href() {
    $n = preg_replace( '/[^0-9]/', '', dentogroup_hp_mod( 'dg_whatsapp' ) ?: dentogroup_phone() );
    return 'https://wa.me/' . $n;
}

function dentogroup_reviews_url() {
    return dentogroup_hp_mod( 'dg_google_reviews_url' ) ?: get_theme_mod( 'dg_map_place_url', 'https://maps.app.goo.gl/pF8eMAeUhUKx6ntN7' );
}

function dentogroup_stars( $n = 5 ) {
    $n = max( 0, min( 5, (int) round( (float) $n ) ) );
    return '<span class="hp-stars" aria-label="' . esc_attr( $n . '/5' ) . '">' . str_repeat( '★', $n ) . '</span>';
}

function dentogroup_icon_phone( $size = 18 ) {
    return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
}

// ── Customizer ──────────────────────────────────────────────────────────────
function dentogroup_hp_customize( $wp_customize ) {
    $wp_customize->add_panel( 'dg_hp', array( 'title' => 'მთავარი გვერდი (ახალი დიზაინი)', 'priority' => 25 ) );

    $text = function ( $section, $key, $label, $default = '', $type = 'text' ) use ( $wp_customize ) {
        $wp_customize->add_setting( $key, array( 'default' => $default, 'sanitize_callback' => $type === 'url' ? 'esc_url_raw' : 'sanitize_text_field' ) );
        $wp_customize->add_control( $key, array( 'label' => $label, 'section' => $section, 'type' => $type ) );
    };
    $image = function ( $section, $key, $label ) use ( $wp_customize ) {
        $wp_customize->add_setting( $key, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
        $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $key, array( 'label' => $label, 'section' => $section ) ) );
    };

    // Google rating & contact extras
    $wp_customize->add_section( 'dg_hp_google', array( 'title' => 'Google რეიტინგი და WhatsApp', 'panel' => 'dg_hp' ) );
    $text( 'dg_hp_google', 'dg_google_rating', 'Google რეიტინგი (მაგ. 4.9)' );
    $text( 'dg_hp_google', 'dg_google_reviews_count', 'შეფასებების რაოდენობა (მაგ. 120)' );
    $text( 'dg_hp_google', 'dg_google_reviews_url', 'ბმული Google Maps-ის შეფასებებზე', '', 'url' );
    $text( 'dg_hp_google', 'dg_whatsapp', 'WhatsApp ნომერი (ცარიელი = მთავარი ტელეფონი)' );

    // Offer
    $wp_customize->add_section( 'dg_hp_offer', array( 'title' => 'შეთავაზება', 'panel' => 'dg_hp',
        'description' => 'სექცია გამოჩნდება მხოლოდ მაშინ, როცა სათაური შევსებულია.' ) );
    foreach ( array( 'ka' => 'ქართ.', 'en' => 'EN', 'ru' => 'RU' ) as $l => $n ) {
        $text( 'dg_hp_offer', 'dg_offer_title_' . $l, "სათაური ($n) — მაგ. პირველი კონსულტაცია + პანორამული რენტგენი" );
        $text( 'dg_hp_offer', 'dg_offer_note_' . $l, "ქვეტექსტი ($n)" );
        $text( 'dg_hp_offer', 'dg_offer_until_' . $l, "ვადა ($n) — მაგ. 31 იანვრამდე" );
    }
    $text( 'dg_hp_offer', 'dg_offer_price', 'ფასი, ₾ (მაგ. 49)' );
    $text( 'dg_hp_offer', 'dg_offer_old_price', 'ძველი ფასი, ₾ (არასავალდებულო)' );

    // Prices
    $wp_customize->add_section( 'dg_hp_prices', array( 'title' => 'სერვისების ფასები', 'panel' => 'dg_hp',
        'description' => 'მაგ. "50 ₾-დან". ცარიელი ველის ნაცვლად გამოჩნდება „ფასი — ზარით“.' ) );
    foreach ( dentogroup_hp_services() as $key => $s ) {
        $text( 'dg_hp_prices', 'dg_price_' . $key, $s['ka'] );
    }

    // Before / after cases
    $wp_customize->add_section( 'dg_hp_cases', array( 'title' => 'შედეგები (ადრე / შემდეგ)', 'panel' => 'dg_hp',
        'description' => 'სექცია გამოჩნდება, როცა ერთ შემთხვევას მაინც ორივე ფოტო აქვს. ფოტოები მხოლოდ პაციენტის თანხმობით.' ) );
    for ( $i = 1; $i <= 3; $i++ ) {
        $image( 'dg_hp_cases', "dg_case_{$i}_before", "შემთხვევა $i — ადრე" );
        $image( 'dg_hp_cases', "dg_case_{$i}_after", "შემთხვევა $i — შემდეგ" );
        $text( 'dg_hp_cases', "dg_case_{$i}_title_ka", "შემთხვევა $i — სათაური (მაგ. ვინირები)" );
        $text( 'dg_hp_cases', "dg_case_{$i}_title_en", "შემთხვევა $i — სათაური (EN)" );
        $text( 'dg_hp_cases', "dg_case_{$i}_title_ru", "შემთხვევა $i — სათაური (RU)" );
        $text( 'dg_hp_cases', "dg_case_{$i}_meta_ka", "შემთხვევა $i — დეტალები (მაგ. 2 ვიზიტი · ექიმი ...)" );
        $text( 'dg_hp_cases', "dg_case_{$i}_meta_en", "შემთხვევა $i — დეტალები (EN)" );
        $text( 'dg_hp_cases', "dg_case_{$i}_meta_ru", "შემთხვევა $i — დეტალები (RU)" );
    }
}
add_action( 'customize_register', 'dentogroup_hp_customize', 30 );

/** Services shown in the "Services & prices" list. */
function dentogroup_hp_services() {
    return array(
        'general' => array( 'ka' => 'ზოგადი სტომატოლოგია (ბჟენი, არხები)', 'en' => 'General dentistry (fillings, root canals)', 'ru' => 'Общая стоматология (пломбы, каналы)' ),
        'veneers' => array( 'ka' => 'ვინირები და გათეთრება', 'en' => 'Veneers and whitening', 'ru' => 'Виниры и отбеливание' ),
        'ortho'   => array( 'ka' => 'ორთოდონტია (ბრეკეტები, Invisalign)', 'en' => 'Orthodontics (braces, Invisalign)', 'ru' => 'Ортодонтия (брекеты, Invisalign)' ),
        'implant' => array( 'ka' => 'იმპლანტოლოგია', 'en' => 'Implantology', 'ru' => 'Имплантология' ),
        'kids'    => array( 'ka' => 'ბავშვთა სტომატოლოგია', 'en' => 'Pediatric dentistry', 'ru' => 'Детская стоматология' ),
    );
}

/** Before/after cases that have both photos. */
function dentogroup_hp_cases() {
    $cases = array();
    for ( $i = 1; $i <= 3; $i++ ) {
        $b = dentogroup_hp_mod( "dg_case_{$i}_before" );
        $a = dentogroup_hp_mod( "dg_case_{$i}_after" );
        if ( ! $b || ! $a ) continue;
        $cases[] = array(
            'before' => $b,
            'after'  => $a,
            'title'  => dentogroup_hp_mod_l( "dg_case_{$i}_title" ),
            'meta'   => dentogroup_hp_mod_l( "dg_case_{$i}_meta" ),
        );
    }
    return $cases;
}
