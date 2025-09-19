<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller']    = 'page';
$route['404_override']          = '';
$route['translate_uri_dashes']  = FALSE;

// /* ===== RELEASED ENDPOINT ===== */
// /* === Master === */
// /// Wilayah
// $route['provinces'] = 'master/wilayah/provinces';
// $route['regencies'] = 'master/wilayah/regencies';
// $route['districts'] = 'master/wilayah/districts';
// $route['villages']  = 'master/wilayah/villages';
// // END Wilayah

// // Paket Franchise
// $route['franchise/package']         = 'master/franchise/package';
// $route['franchise/package/detail']  = 'master/franchise/package_detail';
// // END Paket Franchise
// /* === END Master === */

// /* === AUTH === */
// // External
// $route['register']                  = 'api_auth/user/register';
$route['login']                     = 'api_auth/user/login';
// $route['change_pass']               = 'api_auth/user/change_pass';
$route['logout']                    = 'api_auth/user/logout';
$route['profile']                   = 'api_auth/user/profile';  //_GET 
// $route['pass/forgot/req']           = 'api_auth/user/forgot_pass_req';
// $route['pass/forgot/submit']        = 'api_auth/user/forgot_pass_submit';
// $route['pass/forgot/validation']    = 'api_auth/user/forgot_pass_validation';
// $route['regen_token']               = 'api_auth/user/regenerateToken';
// // END External

// // Internal
// $route['login/internal']    = 'api_auth/user/login_internal';
// // END Internal
// /* === END AUTH === */

// $route['master/item/on_off_item']          = 'api_master/master/on_off_item';    //_POST

//=====================================REPORT======================================================//
$route['report/omset_cash_reg']            = 'api_report/report/omset_cash_reg'; //_GET ?outlet=

$route['report/payable']                   = 'api_report/report/payable'; //_GET ?outlet=
$route['report/adjust_out']                = 'api_report/report/adjust_out'; //_GET ?outlet=&firstdate=&lastdate
$route['report/adjust_in']                 = 'api_report/report/adjust_in'; //_GET ?outlet=&firstdate=&lastdate
$route['report/incoming']                  = 'api_report/report/incoming'; //_GET ?outlet=&firstdate=&lastdate
$route['report/expense']                   = 'api_report/report/expense'; //_GET ?outlet=&firstdate=&lastdate

$route['report/item_sales']                = 'api_report/report/item_sales'; //_GET ?outlet=&month=&year=&case
$route['report/item_fast_moving']          = 'api_report/report/item_fast_moving'; //_GET
$route['report/item_slow_moving']          = 'api_report/report/item_slow_moving'; //_GET

$route['report/attedance_employee']         = 'api_report/report/attedance_employee'; //_GET ?role=&outlet=&firstdate=&lastdate
$route['report/transaction_outlet_refund']  = 'api_report/report/transaction_outlet_refund'; //_GET ?outlet=&firstdate=&lastdate

$route['report/export_excel']              = 'api_report/report/export_excel'; //_GET ?case=&outlet=&firstdate=&lastdate


$route['report/dashboard_finance']         = 'api_report/report/dashboard_finance'; //_GET ?outlet=&case=&month=&year=
$route['report/dashboard_sekretaris']      = 'api_report/report/dashboard_sekretaris'; //_GET ?outlet=&month=&year=
//=================================================================================================//

//=====================================EMPLOYEE========================================================//
$route['employee/change_role']             = 'api_employee/employee/change_role'; //_POST
$route['employee/change_foto_profil']      = 'api_employee/employee/change_foto_profil'; //_POST
//=================================================================================================//

//======================================LOOKUP========================================================//
$route['lookup/stock_cek/warehouse']       = 'api_stock_cek/stock_cek_warehouse/stockCek'; //_GET ?date='Y-m-d'&outlet=id&product=id      //dipakai sendiri
$route['lookup/stock_cek/outlet']          = 'api_stock_cek/stock_cek_outlet/stockCek'; //_GET ?date='Y-m-d'&outlet=id&product=id      //dipakai sendiri
$route['lookup/stock_cek_all_item/outlet'] = 'api_stock_cek/stock_cek_outlet/stockCekAllItem'; //_GET ?date='Y-m-d'&outlet=id&product=id      //dipakai sendiri

$route['testing']   = '_api_testing/url_testing/testing'; //_GET ?date='Y-m-d'&outlet=id&product=id      //dipakai sendiri
$route['testing_dua']   = '_api_testing/url_testing/testing_dua'; //_GET ?date='Y-m-d'&outlet=id&product=id      //dipakai sendiri

$route['lookup/stock_cek/warehouse/po/current']    = 'api_stock_cek/stock_cek_warehouse/stockCek_Current'; //_POST
$route['lookup/stock_cek/outlet/so/current']       = 'api_stock_cek/stock_cek_outlet/stockCek_Current'; //_POST

$route['lookup/stock_cek/warehouse/po']    = 'api_stock_cek/stock_cek_warehouse/stockCek_PO'; //_POST
$route['lookup/stock_cek/outlet/so']       = 'api_stock_cek/stock_cek_outlet/stockCek_SO'; //_POST

$route['lookup/cashier']                   = 'api_lookup/lookup/cashier';  //_GET ?outlet=
$route['lookup/cash_reg']                  = 'api_lookup/lookup/cash_reg';  //_GET ?outlet=
$route['lookup/campaign']                  = 'api_lookup/lookup/campaign';  //_GET ?case=&case_discount=&outlet=
$route['lookup/campaign_detail']           = 'api_lookup/lookup/campaign_detail';  //_GET ?case=&case_discount=&outlet=&campaign=
$route['lookup/tax']                       = 'api_lookup/lookup/tax';  //_GET
$route['lookup/database']                  = 'api_lookup/lookup/database';  //_GET
$route['lookup/outlet']                    = 'api_lookup/lookup/outlet';  //_GET ?user_id=
$route['lookup/warehouse']                 = 'api_lookup/lookup/warehouse';  //_GET ?outlet=
$route['lookup/payment_tehkota']           = 'api_lookup/lookup/payment_tehkota'; //_GET
$route['lookup/payment_mitra']             = 'api_lookup/lookup/payment_mitra'; //_GET ?outlet=
$route['lookup/user_role']                 = 'api_lookup/lookup/user_role';    //_GET
$route['lookup/user_employee']             = 'api_lookup/lookup/user_employee';    //_GET  ?user=&parent_user=
$route['lookup/item']                      = 'api_lookup/lookup/item';    //_GET  ?product_category_id
$route['lookup/item_category']             = 'api_lookup/lookup/item_category';    //_GET  

$route['lookup/driver_category']                    = 'api_lookup/lookup/driver_category';    //_GET ?outlet=  

$route['lookup_item_dashboard/item']                      = 'api_lookup/lookup_item_dashboard/item';    //_GET  ?product_category_id
$route['lookup_item_dashboard/item_category']             = 'api_lookup/lookup_item_dashboard/item_category';    //_GET

$route['lookup/log']                    = 'api_lookup/lookup/log';    //_GET ?user&start_date=   
//=================================================================================================//

//===================================PURCHASE ODER===================================================//
$route['purchase/browse']                  = 'api_lookup/lookup/browse'; //_GET ?case=po&user=&start_date=&end_date=&payment_method=&payment_status=
$route['purchase/find']                    = 'api_lookup/lookup/find'; //_GET  ?case=po&id=
$route['purchase/confirm_item_sended']     = 'api_outlet_purchase/purchase/confirm_item_sended'; //_POST
$route['purchase/check_po_term']           = 'api_outlet_purchase/purchase/check_po_term'; //_GET
$route['purchase/add']                     = 'api_outlet_purchase/purchase/add';    //_POST
$route['purchase/edit']                    = 'api_outlet_purchase/purchase/edit';   //_POST
//=================================================================================================//

//===================================TRANSACTION OUTLET================================================//
$route['transaction/browse']               = 'api_lookup/lookup/browse'; //_GET  ?case=so&outlet=
$route['transaction/find']                 = 'api_lookup/lookup/find'; //_GET   ?case=so&id=
$route['transaction/add']                  = 'api_outlet_transaction/transaction/add';    //_POST
$route['transaction/edit']                 = 'api_outlet_transaction/transaction/edit';   //_POST
$route['transaction/refound']              = 'api_outlet_transaction/transaction/refound';   //_POST
//=================================================================================================//

//===========================UPLOAD PROF OF PAYMENT & PAYMENT METHOD MITRA=================================//
$route['upload/prof_of_payment/po']        = 'api_upload/prof_of_payment/po'; //_POST
$route['upload/payment_method_mitra/pm']   = 'api_upload/prof_of_payment/pm'; //_POST
//=================================================================================================//

//=====================================CASH REG=====================================================//
$route['cash_reg/open']    				   = 'api_cash_reg/cash_reg/open'; //_POST
$route['cash_reg/close']     			   = 'api_cash_reg/cash_reg/close'; //_POST
//=================================================================================================//

//=====================================EMPLOYEE ATTEDANCE=====================================================//
$route['attedance/arrival']    				   = 'api_attedance/attedance/arrival'; //_POST
$route['attedance/departure']     			   = 'api_attedance/attedance/departure'; //_POST
//=================================================================================================//

//===================================CRUD MASTER================================================//
$route['payment_method_mitra/browse']               = 'api_lookup/lookup/browse'; //_GET  ?case=pm&outlet=&owner=
$route['payment_method_mitra/find']                 = 'api_lookup/lookup/find'; //_GET   ?case=pm&id=
$route['payment_method_mitra/add']                  = 'api_payment_method_mitra/payment_method_mitra/add';    //_POST
$route['payment_method_mitra/edit']                 = 'api_payment_method_mitra/payment_method_mitra/edit';   //_POST
//=================================================================================================//

//===================================TRANSFER STOCK================================================//
$route['transfer_stock/browse']                  = 'api_lookup/lookup/browse'; //_GET ?case=&outlet=
$route['transfer_stock/find']                    = 'api_lookup/lookup/find'; //_GET  ?case=&id=
$route['transfer_stock/add']                     = 'api_transfer_item/transfer_item/add_transfer_out';  //_POST 
//=================================================================================================//

//===================================ADJUST STOCK================================================//
$route['adjust_stock_out/browse']                  = 'api_lookup/lookup/browse'; //_GET ?case=&outlet=
$route['adjust_stock_out/find']                    = 'api_lookup/lookup/find'; //_GET  ?case=&id=
$route['adjust_stock_out/add']                     = 'api_adjust_stock/adjust_stock_out/add_adjust_stock_out';  //_POST 
//=================================================================================================//

// /* === Mitra  === */
// // Profile
// $route['mitra/account_management/profile']                      = 'api_mitra/profile';
// $route['mitra/account_management/profile/complete']             = 'api_mitra/profile/complete';
// $route['mitra/account_management/profile/change']               = 'api_mitra/profile/change';
// $route['mitra/account_management/profile/user']                 = 'api_mitra/profile/user';
// $route['mitra/account_management/tracking/profile']             = 'api_mitra/profile/tracking';
// $route['mitra/account_management/tracking/profile/revision']    = 'api_mitra/profile/revision';
// // END Profile

// // Purchase
// $route['mitra/purchase/franchise']              = 'api_mitra/purchase/franchise';
// $route['mitra/purchase/franchise/wait_payment'] = 'api_mitra/purchase/franchiseWaitPayment';
// // END Purchase
// /* === END Mitra  === */

// /* === Internal === */
// $route['mitra/submission']      = 'api_internal/mitra/submission';
// $route['mitra/submission/ack']  = 'api_internal/mitra/submission_ack';

// $route['internal/franchise/pronvices/new']   = 'api_internal/franchise/provinces_new';
// $route['internal/franchise/regencies/new']  = 'api_internal/franchise/regencies_new';
// $route['internal/franchise/districts/new']  = 'api_internal/franchise/districts_new';
// /* === END Internal === */
// /* ===== END RELEASED ENDPOINT ===== */






// /* ===== TESTING ===== */
// $route['test']                  = 'api_test/test_api/test';
// $route['test/(:any)']           = 'api_test/test/$1';
// $route['test/(:num)']           = 'api_test/test/$1';
// // $route['test/(:num)']['PUT']    = 'api_test/test/$1';
// // $route['test/(:num)']['DELETE'] = 'api_test/test/$1';
// /* ===== END TESTING ===== */

// /* ===== AUTH ===== */
// $route['register']      = 'api_auth/user/register';
// $route['login']         = 'api_auth/user/login';
// $route['forgot_pass']   = 'api_auth/user/forgot_pass';
// $route['change_pass']   = 'api_auth/user/change_pass';
// $route['logout']        = 'api_auth/user/logout';


// $route['reGenToken']    = 'api_auth/Token/reGenToken';
// /* ===== END AUTH ===== */

// /* ===== PRODUCT ===== */
// $route['product']                   = 'api_logistik/Logistik';
// $route['product/(:any)']            = 'api_logistik/Logistik/$1';
// $route['product/(:num)']['PUT']     = 'api_logistik/Logistik/$1';
// $route['product/(:num)']['DELETE']  = 'api_logistik/Logistik/$1';
// /* ===== END PRODUCT ===== */

// $route['test']              = 'helper/Send_mail';
// $route['send_email']        = 'helper/Send_mail/send_mail';
// $route['debug/send_email']  = '_debug/Debug/send_mail';
