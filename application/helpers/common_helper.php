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
        return 'https://internal.tehkota.co.id/';
    }
}

if (!function_exists('start_time_po')) {
    function start_time_po()
    {
        return '07:00';
    }
}

if (!function_exists('end_time_po')) {
    function end_time_po()
    {
        return '15:00';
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
//==============HERI=========================//