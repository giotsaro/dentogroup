<?php
/**
 * DGB_Cron — Scheduled reminders (wp-cron every 30 min)
 */
class DGB_Cron {

    const HOOK = 'dgb_reminder_cron';

    public static function init(){
        // The custom interval must exist before it is used to schedule.
        add_filter('cron_schedules',[__CLASS__,'add_schedule']);
        add_action(self::HOOK, [__CLASS__,'run']);
        if(!wp_next_scheduled(self::HOOK)){
            wp_schedule_event(time(),'dgb_30min',self::HOOK);
        }
        // Daily ICS cleanup
        if(!wp_next_scheduled('dgb_cleanup_ics')){
            wp_schedule_event(time(),'daily','dgb_cleanup_ics');
        }

        // Daily pending booking cleanup (past-date pending bookings become cancelled)
        if(!wp_next_scheduled('dgb_pending_cleanup')){
            wp_schedule_event(time(),'daily','dgb_pending_cleanup');
        }
        add_action('dgb_pending_cleanup',[__CLASS__,'cleanup_pending']);

        // Hook on booking confirmed
        add_action('dgb_booking_confirmed',[__CLASS__,'on_confirmed']);
    }

    public static function add_schedule($s){
        $s['dgb_30min']=['interval'=>1800,'display'=>'Every 30 Minutes'];
        return $s;
    }

    public static function deactivate(){
        wp_clear_scheduled_hook(self::HOOK);
        wp_clear_scheduled_hook('dgb_cleanup_ics');
        wp_clear_scheduled_hook('dgb_pending_cleanup');
    }

    // On confirmation → send email + WhatsApp (API mode)
    public static function on_confirmed($booking){
        if(!is_array($booking)) $booking=(array)$booking;
        DGB_Email::send_confirmation($booking);
        DGB_Notify::on_confirmed($booking);
    }

    // Every 30 min — check who needs a reminder
    public static function run(){
        $due = DGB_DB::get_reminder_due();
        foreach($due as $b){
            DGB_Email::send_reminder($b);
            DGB_Notify::send_reminder($b);
            DGB_DB::mark_reminded($b['id']);
        }
    }

    // Daily cleanup for pending bookings whose date has already passed
    public static function cleanup_pending(){
        DGB_DB::cancel_expired_pending();
    }
}
