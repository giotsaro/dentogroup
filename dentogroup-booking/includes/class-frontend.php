<?php
/**
 * DGB_Frontend — Shortcodes for public booking form
 */
class DGB_Frontend {
    public static function init(){
        add_shortcode('dc_booking_form', [__CLASS__,'booking_form']);
        add_action('wp_enqueue_scripts',[__CLASS__,'enqueue']);
    }

    public static function enqueue(){
        if(!is_singular()) return;
        global $post;
        if(!has_shortcode($post->post_content,'dc_booking_form')) return;
        wp_enqueue_style('dgb-front', DGB_URI.'assets/css/frontend.css',[],DGB_VERSION);
        wp_enqueue_script('dgb-front', DGB_URI.'assets/js/frontend.js',[],DGB_VERSION,true);
        wp_localize_script('dgb-front','dgbFront',[
            'apiBase' => rest_url('dcb/v1/'),
            'nonce'   => wp_create_nonce('wp_rest'),
        ]);
    }

    public static function booking_form($atts){
        ob_start();
        // Re-use the theme template if available, else minimal form
        $tpl = get_template_directory().'/template-parts/booking-form.php';
        if(file_exists($tpl)){
            include $tpl;
        } else {
            echo '<p>Please activate the DentoGroup theme to use this shortcode.</p>';
        }
        return ob_get_clean();
    }
}
