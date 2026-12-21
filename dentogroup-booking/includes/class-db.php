<?php
class DGB_DB {

    // ── ინსტალაცია ────────────────────────────────────────────────────────
    public static function install() {
        global $wpdb;
        $t  = dgb_get_table();
        $ch = $wpdb->get_charset_collate();


        // dbDelta format: "CREATE TABLE", "KEY", two spaces after PRIMARY KEY
        $sql = "CREATE TABLE {$t} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            patient_name varchar(120) NOT NULL,
            phone varchar(40) NOT NULL,
            email varchar(160) DEFAULT '',
            service varchar(160) DEFAULT '',
            doctor varchar(120) DEFAULT '',
            date date NOT NULL,
            time varchar(10) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            note text,
            lang varchar(5) DEFAULT 'ka',
            remind_sent tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY idx_date (date),
            KEY idx_status (status),
            KEY idx_dt (date,time)
        ) {$ch};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $delta_result = dbDelta( $sql );

        if ( ! empty( $wpdb->last_error ) ) {
        }

        // Rate limiting ცხრილი
        $rt   = $wpdb->prefix . 'dg_rate_limit';
        $sql2 = "CREATE TABLE {$rt} (
            ip varchar(45) NOT NULL,
            attempts tinyint(3) unsigned DEFAULT 1,
            window_end datetime NOT NULL,
            PRIMARY KEY  (ip)
        ) {$ch};";

        $delta_result2 = dbDelta( $sql2 );

        if ( ! empty( $wpdb->last_error ) ) {
        }

        // Working hours table
        $wh = $wpdb->prefix . 'dg_working_hours';
        $sql3 = "CREATE TABLE {$wh} (
            day varchar(16) NOT NULL,
            open varchar(5) NOT NULL,
            close varchar(5) NOT NULL,
            enabled tinyint(1) NOT NULL DEFAULT 0,
            PRIMARY KEY  (day)
        ) {$ch};";
        $delta_result3 = dbDelta( $sql3 );

        if ( ! empty( $wpdb->last_error ) ) {
        }

        update_option( 'dgb_version', DGB_VERSION );
    }

    public static function working_hours_defaults() {
        return [
            'monday'    => ['open'=>'09:00','close'=>'20:00','enabled'=>1],
            'tuesday'   => ['open'=>'09:00','close'=>'20:00','enabled'=>1],
            'wednesday' => ['open'=>'09:00','close'=>'20:00','enabled'=>1],
            'thursday'  => ['open'=>'09:00','close'=>'20:00','enabled'=>1],
            'friday'    => ['open'=>'09:00','close'=>'20:00','enabled'=>1],
            'saturday'  => ['open'=>'10:00','close'=>'17:00','enabled'=>1],
            'sunday'    => ['open'=>'10:00','close'=>'17:00','enabled'=>0],
        ];
    }

    public static function ensure_working_hours_table() {
        global $wpdb;
        $wh = $wpdb->prefix . 'dg_working_hours';
        // Cheap check first: dbDelta runs several queries per call
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wh ) ) === $wh ) {
            return;
        }
        $ch = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$wh} (
            day varchar(16) NOT NULL,
            open varchar(5) NOT NULL,
            close varchar(5) NOT NULL,
            enabled tinyint(1) NOT NULL DEFAULT 0,
            PRIMARY KEY  (day)
        ) {$ch};";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    public static function get_working_hours() {
        global $wpdb;
        $wh = $wpdb->prefix . 'dg_working_hours';
        self::ensure_working_hours_table();
        $rows = $wpdb->get_results( "SELECT day, open, close, enabled FROM {$wh}", ARRAY_A );
        if ( ! empty( $wpdb->last_error ) ) {
            return self::working_hours_defaults();
        }
        if ( empty( $rows ) ) {
            $defaults = self::working_hours_defaults();
            foreach ( $defaults as $day => $cfg ) {
                $wpdb->replace( $wh, [
                    'day'     => $day,
                    'open'    => $cfg['open'],
                    'close'   => $cfg['close'],
                    'enabled' => $cfg['enabled'],
                ], [ '%s', '%s', '%s', '%d' ] );
            }
            return $defaults;
        }
        $result = [];
        foreach ( $rows as $row ) {
            $result[ $row['day'] ] = [
                'open'    => $row['open'],
                'close'   => $row['close'],
                'enabled' => (int) $row['enabled'],
            ];
        }
        return $result;
    }

    public static function save_working_hours( $hours ) {
        global $wpdb;
        $wh = $wpdb->prefix . 'dg_working_hours';
        self::ensure_working_hours_table();
        foreach ( $hours as $day => $cfg ) {
            $wpdb->replace( $wh, [
                'day'     => $day,
                'open'    => sanitize_text_field( $cfg['open'] ?? '09:00' ),
                'close'   => sanitize_text_field( $cfg['close'] ?? '20:00' ),
                'enabled' => isset( $cfg['enabled'] ) ? 1 : 0,
            ], [ '%s', '%s', '%s', '%d' ] );
        }
        return true;
    }

    // ── Rate limiting: 3 per IP per 24h ───────────────────────────────────
    public static function check_rate_limit( $ip ) {
        global $wpdb;
        $rt  = $wpdb->prefix . 'dg_rate_limit';
        $now = current_time( 'mysql' );

        $wpdb->query( $wpdb->prepare( "DELETE FROM {$rt} WHERE window_end < %s", $now ) );
        if ( ! empty( $wpdb->last_error ) ) {
        }

        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$rt} WHERE ip=%s", $ip ) );
        if ( ! empty( $wpdb->last_error ) ) {
            return true; // fail-open
        }

        if ( ! $row ) {
            $inserted = $wpdb->insert( $rt, [
                'ip'         => $ip,
                'attempts'   => 1,
                'window_end' => wp_date( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
            ] );
            if ( $inserted === false ) {
            }
            return true;
        }

        if ( $row->attempts >= 3 ) {
            return false;
        }

        $updated = $wpdb->query( $wpdb->prepare(
            "UPDATE {$rt} SET attempts=attempts+1 WHERE ip=%s", $ip
        ) );
        if ( $updated === false ) {
        }

        return true;
    }

    // ── CRUD ──────────────────────────────────────────────────────────────

    public static function insert( $data ) {
        global $wpdb;
        $clean = self::sanitize( $data );

        $result = $wpdb->insert( dgb_get_table(), $clean );

        if ( $result === false ) {
            return false;
        }

        $id = $wpdb->insert_id;
        return $id ?: false;
    }

    public static function update( $id, $data ) {
        global $wpdb;
        // Partial update: only touch the fields that were sent, so an edit
        // never resets e.g. the patient's language or status.
        $clean = array_intersect_key( self::sanitize( (array) $data ), (array) $data );
        if ( empty( $clean ) ) {
            return 0;
        }
        $clean['updated_at'] = current_time( 'mysql' );


        $result = $wpdb->update( dgb_get_table(), $clean, [ 'id' => (int) $id ] );

        if ( $result === false ) {
            return false;
        }

        return $result;
    }

    public static function update_status( $id, $status ) {
        global $wpdb;
        $allowed = [ 'pending', 'confirmed', 'cancelled', 'done' ];

        if ( ! in_array( $status, $allowed ) ) {
            return false;
        }

        $old    = self::get( $id );
        $result = $wpdb->update(
            dgb_get_table(),
            [ 'status' => $status, 'updated_at' => current_time( 'mysql' ) ],
            [ 'id' => (int) $id ]
        );

        if ( $result === false ) {
            return false;
        }

        if ( $status === 'confirmed' && $old && $old->status !== 'confirmed' ) {
            do_action( 'dgb_booking_confirmed', array_merge( (array) $old, [ 'id' => (int) $id, 'status' => 'confirmed' ] ) );
        }

        return true;
    }

    public static function delete( $id ) {
        global $wpdb;


        $result = $wpdb->delete( dgb_get_table(), [ 'id' => (int) $id ] );

        if ( $result === false ) {
            return false;
        }

        return $result;
    }

    public static function get( $id ) {
        global $wpdb;

        $row = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM " . dgb_get_table() . " WHERE id=%d", (int) $id )
        );

        if ( ! empty( $wpdb->last_error ) ) {
        }

        if ( $row === null && empty( $wpdb->last_error ) ) {
        }

        return $row;
    }

    public static function get_all( $args = [] ) {
        global $wpdb;
        $t = dgb_get_table(); $w = []; $v = [];
        $today = current_time( 'Y-m-d' );

        if ( isset( $args['view'] ) ) {
            if ( $args['view'] === 'upcoming' ) { $w[] = 'date >= %s'; $v[] = $today; }
            elseif ( $args['view'] === 'history' ) { $w[] = 'date < %s'; $v[] = $today; }
        }
        if ( ! empty( $args['date'] ) )   { $w[] = 'date=%s';   $v[] = $args['date']; }
        if ( ! empty( $args['status'] ) ) { $w[] = 'status=%s'; $v[] = $args['status']; }
        if ( ! empty( $args['search'] ) ) {
            $s = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $w[] = '(patient_name LIKE %s OR phone LIKE %s OR service LIKE %s)';
            $v[] = $s; $v[] = $s; $v[] = $s;
        }
        if ( ! empty( $args['date_from'] ) ) { $w[] = 'date>=%s'; $v[] = $args['date_from']; }
        if ( ! empty( $args['date_to'] ) )   { $w[] = 'date<=%s'; $v[] = $args['date_to']; }

        $where   = $w ? 'WHERE ' . implode( ' AND ', $w ) : '';
        $order   = 'ORDER BY date ASC, time ASC';
        $limit   = ! empty( $args['limit'] ) ? 'LIMIT ' . (int) $args['limit'] : 'LIMIT 500';
        $sql     = "SELECT * FROM {$t} {$where} {$order} {$limit}";
        if ( $v ) $sql = $wpdb->prepare( $sql, $v );

        $results = $wpdb->get_results( $sql, ARRAY_A );

        if ( ! empty( $wpdb->last_error ) ) {
            return [];
        }

        return $results;
    }

    public static function count( $args = [] ) {
        global $wpdb;
        $t = dgb_get_table(); $w = []; $v = [];
        $today = current_time( 'Y-m-d' );

        if ( ! empty( $args['view'] ) ) {
            if ( $args['view'] === 'upcoming' ) { $w[] = 'date>=%s'; $v[] = $today; }
            elseif ( $args['view'] === 'history' ) { $w[] = 'date<%s'; $v[] = $today; }
        }
        if ( ! empty( $args['status'] ) ) { $w[] = 'status=%s'; $v[] = $args['status']; }
        if ( ! empty( $args['date'] ) )   { $w[] = 'date=%s';   $v[] = $args['date']; }

        $where = $w ? 'WHERE ' . implode( ' AND ', $w ) : '';
        $sql   = "SELECT COUNT(*) FROM {$t} {$where}";
        if ( $v ) $sql = $wpdb->prepare( $sql, $v );

        $count = $wpdb->get_var( $sql );

        if ( ! empty( $wpdb->last_error ) ) {
            return 0;
        }

        return (int) $count;
    }

    public static function get_reminder_due() {
        global $wpdb;
        $t    = dgb_get_table();
        $now  = current_time( 'Y-m-d H:i:s' );
        // Both bounds in the site's timezone (date() would give UTC).
        $soon = wp_date( 'Y-m-d H:i:s', time() + 65 * MINUTE_IN_SECONDS );

        $sql     = $wpdb->prepare(
            "SELECT * FROM {$t} WHERE status='confirmed' AND remind_sent=0
             AND CONCAT(date,' ',time) > %s AND CONCAT(date,' ',time) <= %s",
            $now, $soon
        );
        $results = $wpdb->get_results( $sql, ARRAY_A );

        if ( ! empty( $wpdb->last_error ) ) {
            return [];
        }

        if ( ! empty( $results ) ) {
        }

        return $results;
    }

    public static function mark_reminded( $id ) {
        global $wpdb;
        $result = $wpdb->update( dgb_get_table(), [ 'remind_sent' => 1 ], [ 'id' => (int) $id ] );

        if ( $result === false ) {
        }
    }

    public static function cancel_expired_pending() {
        global $wpdb;
        $t     = dgb_get_table();
        $today = current_time( 'Y-m-d' );

        $result = $wpdb->query( $wpdb->prepare(
            "UPDATE {$t} SET status='cancelled', updated_at=%s WHERE status='pending' AND date < %s",
            current_time( 'mysql' ),
            $today
        ) );

        return $result !== false;
    }

    private static function sanitize( $data ) {
        $statuses = [ 'pending', 'confirmed', 'cancelled', 'done' ];
        return [
            'patient_name' => sanitize_text_field( $data['patient_name'] ?? '' ),
            'phone'        => sanitize_text_field( $data['phone'] ?? '' ),
            'email'        => sanitize_email( $data['email'] ?? '' ),
            'service'      => sanitize_text_field( $data['service'] ?? '' ),
            'doctor'       => sanitize_text_field( $data['doctor'] ?? '' ),
            'date'         => sanitize_text_field( $data['date'] ?? '' ),
            'time'         => sanitize_text_field( $data['time'] ?? '' ),
            'status'       => in_array( $data['status'] ?? '', $statuses ) ? $data['status'] : 'pending',
            'note'         => sanitize_textarea_field( $data['note'] ?? '' ),
            'lang'         => in_array( $data['lang'] ?? '', [ 'ka', 'en', 'ru' ] ) ? $data['lang'] : 'ka',
        ];
    }
}
