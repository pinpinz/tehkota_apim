<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

if (!function_exists('projectname')) {
    function projectname()
    {
        return 'Backend Mobile Teh Kota';
    }
}

if (!function_exists('root_image')) {
    function root_image()
    {
        return 'https://batch2internal.tehkota.co.id/';
    }
}

if (!function_exists('start_time_po')) {
    function start_time_po()
    {
        return '00:00';
    }
}

if (!function_exists('end_time_po')) {
    function end_time_po()
    {
        return '23:59';
    }
}

// Generate random pass with pass spec req
if (!function_exists('generate_pass')) {
    function generate_pass()
    {
        $length             = 10;
        $characters         = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $specials           = '!@#$%^&*()';
        $charactersLength   = strlen($characters);
        $randomString       = '';

        while (!preg_match('/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])((?=.*\W)|(?=.*_))^[^ ]+$/', $randomString)) {
            $randomString = '';

            for ($i = 0; $i < $length - 1; $i++) {
                $randomString .= $characters[rand(0, $charactersLength - 1)];
            }
            $randomString .= $specials[rand(0, strlen($specials) - 1)];
        }

        return str_shuffle($randomString);
    }
}
// END Generate random pass with pass spec req


// Generate URL Safe Unique Code 
if (!function_exists('generate_unique_code')) {
    function generate_unique_code()
    {
        $length             = 10;
        $characters         = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $specials           = '$-_.+!*(),';
        $charactersLength   = strlen($characters);
        $randomString       = '';

        while (!preg_match('/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])((?=.*\W)|(?=.*_))^[^ ]+$/', $randomString)) {
            $randomString = '';

            for ($i = 0; $i < $length - 1; $i++) {
                $randomString .= $characters[rand(0, $charactersLength - 1)];
            }
            $randomString .= $specials[rand(0, strlen($specials) - 1)];
        }

        return str_shuffle($randomString);
    }
}
// END Generate URL Safe Unique Code 


//==============HERI=========================//
//rubah format tanggal sesuai dengan database
if ( ! function_exists('ubahformatTgl')) {
 function ubahformatTgl($tanggal) {
   $pisah= explode('/',$tanggal);
   $urutan= array($pisah[2],$pisah[1],$pisah[0]);
   $satukan= implode('-',$urutan);
   return $satukan;
 }
}


/**
 * Escape string dengan aman (otomatis pakai CI escape)
 * Contoh: safeStr("O'Reilly") → "'O\'Reilly'"
 */
if (!function_exists('safeStr')) {
    function safeStr($str) {
        $CI =& get_instance();
        // kalau null, jadikan string kosong
        if ($str === null) {
            $str = '';
        }
        return $CI->db->escape($str); 
    }
}

/**
 * Escape angka (otomatis jadi integer)
 * Contoh: safeInt("12abc") → 12
 */
if (!function_exists('safeInt')) {
    function safeInt($num) {
        return (int) $num; 
    }
}

/**
 * Escape float/desimal
 * Contoh: safeFloat("99,99") → 99.99
 */
if (!function_exists('safeFloat')) {
    function safeFloat($num) {
        return (float) $num;
    }
}

//=========================================================================================================//
/**
 * Ambil dan escape Bearer Token dari request header
 */
if (!function_exists('getBearerToken')) {
    function getBearerToken() {
        $CI =& get_instance();

        $bearer = $CI->input->get_request_header('Authorization');
        if (!$bearer) {
            return null;
        }

        // ambil string setelah "Bearer "
        $token = substr($bearer, (strpos($bearer, ' ', 0) + 1), strlen($bearer));
        return trim($token); // gunakan fungsi escape string dari helper
    }
}

/**
 * Validasi token langsung ke database
 * Return: row object jika valid, null jika tidak
 */
if (!function_exists('checkToken')) {
    function checkToken() {
        $CI =& get_instance();

        $token = getBearerToken();
        if (empty($token)) {
            return null;
        }

        // query cek token dengan binding
        $sql = "SELECT * FROM user_login WHERE token = ?";
        $rs = $CI->db->query($sql, [$token])->row();

        // kill sleep connections (opsional)
        $sql2 = "CALL sp_kill_all_sleep_connections";
        $CI->db->query($sql2);

        return $rs;
    }
}
//=========================================================================================================//

if (!function_exists('get_interpolated_query')) {
    function get_interpolated_query($db, $sql, $bindings = [])
    {
        foreach ($bindings as $val) {
            $val = $db->escape($val); // otomatis kasih quote + escape sesuai driver
            $sql = preg_replace('/\?/', $val, $sql, 1);
        }
        return $sql;
    }
}
// cara panggil fungsinya
// $final_sql = get_interpolated_query($this->db, $sql, $bindings);
//==============HERI=========================//