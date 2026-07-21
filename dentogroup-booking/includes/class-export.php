<?php
/**
 * DGB_Export — Excel (.xlsx) export via simple XML SpreadsheetML
 * No external library needed — works on any WordPress host
 */
class DGB_Export {

    public static function init(){
        add_action('admin_post_dgb_export', [__CLASS__,'handle']);
    }

    public static function handle(){
        if(!current_user_can('manage_options')) wp_die('Unauthorized');
        check_admin_referer('dgb_export');

        $type      = sanitize_text_field($_GET['type']??'all');
        $date_from = sanitize_text_field($_GET['date_from']??'');
        $date_to   = sanitize_text_field($_GET['date_to']??'');
        $args      = [];

        if($type==='upcoming')  $args['view']='upcoming';
        elseif($type==='history') $args['view']='history';
        elseif($type==='range'){
            if($date_from) $args['date_from']=$date_from;
            if($date_to)   $args['date_to']=$date_to;
        } elseif($type==='template'){
            self::output_csv_template();
            return;
        }
        // 'all' → no filter

        $rows = DGB_DB::get_all(array_merge($args,['limit'=>9999]));
        self::output_xlsx($rows, $type, $date_from, $date_to);
    }

    private static function output_csv_template(){
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dentogroup-import-template.csv"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        $cols = ['patient_name','phone','email','service','doctor','date','time','status','note','lang'];
        echo implode(',',$cols)."\n";
        echo 'ნინო გელაშვილი,+995599123456,nino@example.com,ზოგადი კონსულტაცია,ნინო ექიმი,2025-06-01,10:00,confirmed,,ka'."\n";
        exit;
    }

    private static function output_xlsx($rows, $type, $date_from='', $date_to=''){
        $labels = [
            'ID','სახელი','ტელეფონი','ელ-ფოსტა','სერვისი','ექიმი',
            'თარიღი','დრო','სტატუსი','შენიშვნა','ენა','შექმნილია'
        ];
        $keys = ['id','patient_name','phone','email','service','doctor','date','time','status','note','lang','created_at'];

        $filename = 'dentogroup-bookings-'.$type.'-'.date('Y-m-d').'.xls';

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        header('Cache-Control: max-age=0');

        // Simple HTML table export (opens in Excel perfectly)
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Georgian characters
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
        echo '<head><meta charset="UTF-8"><style>
            body{font-family:Calibri,Arial,sans-serif}
            th{background:#1a6fa8;color:#fff;padding:8px 12px;border:1px solid #ccc;font-size:13px}
            td{padding:6px 10px;border:1px solid #ddd;font-size:12px}
            tr:nth-child(even) td{background:#f5f9ff}
        </style></head><body>';

        // Title row
        if($type==='range' && ($date_from||$date_to))
            $type_label = 'პერიოდი: '.($date_from?:' — ').' — '.($date_to?:'');
        elseif($type==='upcoming') $type_label='მიმდინარე და მომავალი';
        elseif($type==='history')  $type_label='ისტორია';
        else $type_label='ყველა ჩაწერა';
        echo '<h2 style="color:#1a6fa8">DentoGroup — '.$type_label.' ('.date('d.m.Y').')</h2>';
        echo '<p>სულ: '.count($rows).' ჩანაწერი</p>';

        echo '<table border="1">';
        echo '<thead><tr>';
        foreach($labels as $l) echo '<th>'.esc_html($l).'</th>';
        echo '</tr></thead><tbody>';

        $status_map = ['pending'=>'მოლოდინში','confirmed'=>'დადასტურებული','cancelled'=>'გაუქმებული','done'=>'დასრულებული'];
        foreach($rows as $r){
            echo '<tr>';
            foreach($keys as $k){
                $val = $r[$k]??'';
                if($k==='status') $val = $status_map[$val]??$val;
                echo '<td>'.esc_html($val).'</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></body></html>';
        exit;
    }

    // Helper: export URL builder
    public static function url($type='all'){
        return wp_nonce_url(
            add_query_arg(['action'=>'dgb_export','type'=>$type], admin_url('admin-post.php')),
            'dgb_export'
        );
    }
}
add_action('admin_post_dgb_export',['DGB_Export','handle']);
