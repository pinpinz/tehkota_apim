<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Url_testing extends REST_Controller
{
  public function __construct($config = 'rest')
  {
    parent::__construct($config);
    $this->load->model('m_model');
    $this->load->library('Authorization_Token');
       
         // $decodedToken =  $this->authorization_token->validateToken();
         // if ($decodedToken['status'] != true){
         //    $data = [
         //        "status" => false,
         //        "message" => $decodedToken,
         //    ];
         //    $this->response($data, REST_Controller::HTTP_UNAUTHORIZED);
         // }else if ($decodedToken['status'] == true){

         //      $bearer_token = $this->input->get_request_header('Authorization');
         //      $token = substr($bearer_token,(strpos($bearer_token, ' ', 0)+1),strlen($bearer_token));
         //      $query = "SELECT * FROM user_login WHERE token='$token'";
         //      $rs =  $this->m_model->execSQL($query)->row();

         //      $query2 = "call sp_kill_all_sleep_connections";
         //      $rs2 =  $this->m_model->execSQL($query2);
         //    if (empty($rs)) {
         //        $data = [
         //          "status" => false,
         //          "message" => 'Token Failed Your is Logout, Please Login Again...',
         //        ];
         //        $this->response($data, REST_Controller::HTTP_UNAUTHORIZED); 
         //    }
         // }      
  }

 
  // function testing_get(){
  //       // $outlet  = '13,14';
  //       // $shipment = '';
  //       // $user_cashier_id  = '';
  //       // $product = '';
  //       // $product_category = '';
  //       // $firstDate = '2025-08-10 00:00:00';
  //       // $lastDate = '2025-08-10 23:59:59';

  //       $case  = $this->input->get('case');
  //       $outlet  = $this->input->get('outlet');
  //       $shipment = $this->input->get('shipment');
  //       $user_cashier_id  = $this->input->get('user_cashier_id');
  //       $product = $this->input->get('product');
  //       $product_category = $this->input->get('product_category');
  //       $firstDate = $this->input->get('firstdate').' 00:00:00';
  //       $lastDate = $this->input->get('lastdate').' 23:59:59';
                                   
  //                           $sql1 ="select
  //                                     o.id as outlet_id, o.outlet_address, tto.id as so_id, tto.payment_amount_plus_tax, tti.quantity, tti.total_price, 
  //                                     tto.discount_amount, tto.tax_amount_online, tto.fee_courier_online,
  //                                     tto.shipment, tto.is_refound,
  //                                     CASE
  //                                       WHEN tto.shipment = 'take_away' THEN 
  //                                         ((IFNULL(vpcpa.up_sell_price,0) + p.sell_price) - tti.price) * tti.quantity
  //                                       WHEN tto.shipment != 'take_away' THEN 
  //                                         ((IFNULL(vpcpa.up_sell_price_online,0) + p.sell_price_online) - tti.price) * tti.quantity
  //                                       ELSE 0
  //                                     END total_discount_item
                                        
  //                                    FROM tenant_transaction_order tto
  //                                      left JOIN tenant_transaction_item tti on tto.id = tti.id 
  //                                      join cash_reg cr on tto.cash_register_id=cr.id
  //                                      JOIN outlet o on cr.outlet_id=o.id
  //                                      join product p on tti.product_id=p.id
  //                                      join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
  //                                      join reg_districts rd on o.id_district=rd.id
  //                                      left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                                     
  //                                    where 
  //                                    (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id') 
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment') "; 
                            

		// 					$sql2 ="select o.id as outlet_id, o.outlet_address, id.DocType as doctype,

  //                               case 
  //                                when p.product_type = 'cup' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
  //                                when p.product_type = 'bubuk' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
  //                                when p.product_type = 'biang' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
  //                                when p.product_type = 'makanan' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
  //                                when p.product_type = 'etc' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty)  
  //                               end as total_loss_all_item_do   
                                
  //                               from titemadjustment id
  //                                 join titemadjustmentdtl idd on id.ID=idd.DocID
  //                                 join product p on idd.ItemID=p.id
  //                                 join outlet o on id.WarehouseID=o.id
  //                                 join reg_districts rd on o.id_district=rd.id
  //                                 left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
  //                                where id.Doctype ='DO' and o.id in (".$outlet.") and id.Void = 0 and
  //                                 (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND id.date >= '$firstDate' 
  //                                         AND id.date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND id.date <= NOW()
  //                                     )
  //                                 )
  //                                 group by p.id, o.id, id.ID";

  //                           $sql3 ="select o.id as outlet_id, o.outlet_address, id.DocType as doctype,

  //                               case 
  //                                when p.product_type = 'cup' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
  //                                when p.product_type = 'bubuk' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
  //                                when p.product_type = 'biang' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
  //                                when p.product_type = 'makanan' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
  //                                when p.product_type = 'etc' then
  //                                 sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty)  
  //                               end as total_loss_all_item_di    
                                
  //                               from titemadjustment id
  //                                 join titemadjustmentdtl idd on id.ID=idd.DocID
  //                                 join product p on idd.ItemID=p.id
  //                                 join outlet o on id.WarehouseID=o.id
  //                                 join reg_districts rd on o.id_district=rd.id
  //                                 left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
  //                                where id.Doctype ='DI' and o.id in (".$outlet.") and id.Void = 0 and
  //                                 (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND id.date >= '$firstDate' 
  //                                         AND id.date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND id.date <= NOW()
  //                                     )
  //                                 )
  //                                 group by p.id, o.id, id.ID";      

  //                           $rows1 = $this->m_model->execSQL($sql1)->result_array();
  //                           $rows2 = $this->m_model->execSQL($sql2)->result_array();
  //                           $rows3 = $this->m_model->execSQL($sql3)->result_array();

  //                           $grouped = [];
  //                           $processed_transactions = [];
  //                           $processed_transactions_refund = [];
  //                           $processed_transactions_online = [];
  //                           $processed_transactions_offline = [];

  //                           foreach ($rows1 as $row) {
  //                               $id = $row['outlet_id'];

  //                               if (!isset($grouped[$id])) {
  //                                   $grouped[$id] = [
  //                                       "voutlet_id"                                     => $row['outlet_id'], 
  //                                       "voutlet_address"                                => $row['outlet_address'],
  //                                       "vtotal_payment_amount"                          => 0,
  //                                       "vtotal_qty"                                     => 0,
  //                                       "vtotal_transaction"                             => 0,
  //                                       "vtotal_transaction_refund"                      => 0,
  //                                       "vtotal_discount"                                => 0,
  //                                       "vtotal_payment_amount_include_discount"         => 0,
  //                                       "vtotal_payment_amount_online_include_discount"  => 0,
  //                                       "vtotal_payment_amount_offline_include_discount" => 0,
  //                                       "vfee_online_order"                              => 0,
  //                                       "vtotal_discount_item"                           => 0,
  //                                       "vtotal_loss_all_item_do"                        => 0,
  //                                       "vtotal_loss_all_item_di"                        => 0,                  
  //                                   ];
  //                               }

  //                                 // Hitung qty & price hanya untuk non refund
  //                               if ($row['is_refound'] == 0) {  
  //                                 $grouped[$id]['vtotal_qty'] += $row['quantity'];
  //                                 $grouped[$id]['vtotal_discount_item'] += $row['total_discount_item'];
  //                               }

  //                                 // Hitung transaksi distinct non refund
  //                               if ($row['is_refound'] == 0) {
  //                                 if (!isset($processed_transactions[$id])) {
  //                                     $processed_transactions[$id] = [];
  //                                 }
  //                                 if (!in_array($row['so_id'], $processed_transactions[$id])) {
  //                                     $grouped[$id]['vdiscount_amount'] += $row['discount_amount'];
  //                                     $grouped[$id]['vtotal_payment_amount_include_discount'] += $row['payment_amount_plus_tax'];
  //                                     $grouped[$id]['vtotal_transaction']++;
  //                                     $grouped[$id]['vtax_amount_online'] += $row['tax_amount_online'];
  //                                     $grouped[$id]['vfee_courier_online'] += $row['fee_courier_online'];
  //                                     $processed_transactions[$id][] = $row['so_id'];
  //                                 }
  //                               }

  //                                // Hitung transaksi distinct refund
  //                               if ($row['is_refound'] == 1) {
  //                                 if (!isset($processed_transactions_refund[$id])) {
  //                                     $processed_transactions_refund[$id] = [];
  //                                 }
  //                                 if (!in_array($row['so_id'], $processed_transactions_refund[$id])) {
  //                                     $grouped[$id]['vtotal_transaction_refund'] += $row['payment_amount_plus_tax'];
  //                                     $processed_transactions_refund[$id][] = $row['so_id'];
  //                                 }
  //                               } 
                                
  //                               if ($row['is_refound'] == 0) {
  //                                 if ($row['shipment'] != 'take_away') {
  //                                   if (!isset($processed_transactions_online[$id])) {
  //                                       $processed_transactions_online[$id] = [];
  //                                   }
  //                                   if (!in_array($row['so_id'], $processed_transactions_online[$id])) {
  //                                       $grouped[$id]['vtotal_payment_amount_online_include_discount'] += $row['payment_amount_plus_tax'];
  //                                       $processed_transactions_online[$id][] = $row['so_id'];
  //                                   }
  //                                 }  

  //                                 if ($row['shipment'] == 'take_away') {
  //                                   if (!isset($processed_transactions_offline[$id])) {
  //                                       $processed_transactions_offline[$id] = [];
  //                                   }
  //                                   if (!in_array($row['so_id'], $processed_transactions_offline[$id])) {
  //                                       $grouped[$id]['vtotal_payment_amount_offline_include_discount'] += $row['payment_amount_plus_tax'];
  //                                       $processed_transactions_offline[$id][] = $row['so_id'];
  //                                   }
  //                                 } 
  //                               } 

  //                           }

		// 					// Gabungkan data JSON 2 ke $grouped
		// 					foreach ($rows2 as $row) {
		// 					    $id = $row['outlet_id'];

		// 					    if (!isset($grouped[$id])) {
		// 					        $grouped[$id] = [
		// 					            "voutlet_id"                                     => $row['outlet_id'], 
		// 					            "voutlet_address"                                => $row['outlet_address'],
		// 					            "vtotal_payment_amount"                          => 0,
		// 					            "vtotal_qty"                                     => 0,
		// 					            "vtotal_transaction"                             => 0,
		// 					            "vtotal_transaction_refund"                      => 0,
		// 					            "vtotal_discount"                                => 0,
		// 					            "vtotal_payment_amount_include_discount"         => 0,
		// 					            "vtotal_payment_amount_online_include_discount"  => 0,
		// 					            "vtotal_payment_amount_offline_include_discount" => 0,
		// 					            "vfee_online_order"                              => 0,
		// 					            "vtotal_discount_item"                           => 0,
		// 					            "vtotal_loss_all_item_do"                        => 0,
		// 					            "vtotal_loss_all_item_di"                        => 0,
		// 					        ];
		// 					    }

		// 					    // Tambahkan nilai total_loss_all_item_di
		// 					    $grouped[$id]['vtotal_loss_all_item_do'] += (float)$row['total_loss_all_item_do'];
		// 					}

		// 					// Gabungkan data JSON 3 ke $grouped
		// 					foreach ($rows3 as $row) {
		// 					    $id = $row['outlet_id'];

		// 					    if (!isset($grouped[$id])) {
		// 					        $grouped[$id] = [
		// 					            "voutlet_id"                                     => $row['outlet_id'], 
		// 					            "voutlet_address"                                => $row['outlet_address'],
		// 					            "vtotal_payment_amount"                          => 0,
		// 					            "vtotal_qty"                                     => 0,
		// 					            "vtotal_transaction"                             => 0,
		// 					            "vtotal_transaction_refund"                      => 0,
		// 					            "vtotal_discount"                                => 0,
		// 					            "vtotal_payment_amount_include_discount"         => 0,
		// 					            "vtotal_payment_amount_online_include_discount"  => 0,
		// 					            "vtotal_payment_amount_offline_include_discount" => 0,
		// 					            "vfee_online_order"                              => 0,
		// 					            "vtotal_discount_item"                           => 0,
		// 					            "vtotal_loss_all_item_do"                        => 0,
		// 					            "vtotal_loss_all_item_di"                        => 0,
		// 					        ];
		// 					    }

		// 					    // Tambahkan nilai total_loss_all_item_di
		// 					    $grouped[$id]['vtotal_loss_all_item_di'] += (float)$row['total_loss_all_item_di'];
		// 					}							

  //                         foreach ($grouped as $list) {
  //                           if (strpos($outlet,",") == true) { 
  //                                $rs1[] = [
  //                                   "outlet_id"                                     => $list['voutlet_id'],
  //                                   "outlet_address"                                => $list['voutlet_address'],
  //                                   "total_payment_amount"   => $list['vtotal_payment_amount_include_discount'] + $list['vdiscount_amount'] + $list['vtotal_discount_item'],
  //                                   "total_qty"                                     => $list['vtotal_qty'],
  //                                   "total_transaction"                             => $list['vtotal_transaction'],
  //                                   "total_transaction_refund"                      => $list['vtotal_transaction_refund'],
  //                                   "total_discount"                                => $list['vdiscount_amount'] + $list['vtotal_discount_item'],
  //                                   "total_payment_amount_include_discount"         => $list['vtotal_payment_amount_include_discount'],
  //                                   "total_payment_amount_online_include_discount"  => $list['vtotal_payment_amount_online_include_discount'],
  //                                   "total_payment_amount_offline_include_discount" => $list['vtotal_payment_amount_offline_include_discount'],
  //                                   "fee_online_order"                              => $list['vtax_amount_online'] + $list['vfee_courier_online'],
  //                                   "total_discount_item"                           => $list['vtotal_discount_item'],
  //                                   "total_loss_all_item_do"                        => $list['vtotal_loss_all_item_do'],
  //                                   "total_loss_all_item_di"                        => $list['vtotal_loss_all_item_di'],  
  //                                 ];
  //                           }else{
  //                               $rs1 = [
  //                                   "outlet_id"                                     => $list['voutlet_id'],
  //                                   "outlet_address"                                => $list['voutlet_address'],
  //                                   "total_payment_amount"   => $list['vtotal_payment_amount_include_discount'] + $list['vdiscount_amount'] + $list['vtotal_discount_item'],
  //                                   "total_qty"                                     => $list['vtotal_qty'],
  //                                   "total_transaction"                             => $list['vtotal_transaction'],
  //                                   "total_transaction_refund"                      => $list['vtotal_transaction_refund'],
  //                                   "total_discount"                                => $list['vdiscount_amount'] + $list['vtotal_discount_item'],
  //                                   "total_payment_amount_include_discount"         => $list['vtotal_payment_amount_include_discount'],
  //                                   "total_payment_amount_online_include_discount"  => $list['vtotal_payment_amount_online_include_discount'],
  //                                   "total_payment_amount_offline_include_discount" => $list['vtotal_payment_amount_offline_include_discount'],
  //                                   "fee_online_order"                              => $list['vtax_amount_online'] + $list['vfee_courier_online'],
  //                                   "total_discount_item"                           => $list['vtotal_discount_item'],
  //                                   "total_loss_all_item_do"                        => $list['vtotal_loss_all_item_do'],
  //                                   "total_loss_all_item_di"                        => $list['vtotal_loss_all_item_di'],     
  //                                 ];
  //                           }        
  //                         } 

  //     echo json_encode($rs1);
  // }

  // function testing_dua_get(){
  //       $outlet  = '13,14';
  //       $shipment = '';
  //       $user_cashier_id  = '';
  //       $product = '';
  //       $product_category = '';
  //       $firstDate = '2025-08-11 00:00:00';
  //       $lastDate = '2025-08-11 23:59:59';
          
  //             $query = "/*-- pendapatan detail --*/ 
                      
  //                    SELECT outlet_id, outlet_address, (sum(total_payment_amount) + sum(total_discount) + sum(total_discount_item)) as total_payment_amount, sum(total_qty) as total_qty, sum(total_transaction) as total_transaction, sum(total_transaction_refund) as total_transaction_refund, (sum(total_discount) + sum(total_discount_item)) as total_discount, sum(total_payment_amount) as total_payment_amount_include_discount, sum(total_payment_amount_online) as total_payment_amount_online_include_discount, sum(total_payment_amount_offline) as total_payment_amount_offline_include_discount, sum(fee_online_order) as fee_online_order, sum(total_discount_item) as total_discount_item, 'N/A' as total_loss_all_item_do, 'N/A' as total_loss_all_item_di   

  //                       FROM (
  //                                 select
  //                                   o.id as outlet_id, o.outlet_address, sum(tto.payment_amount_plus_tax) as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                 group by o.id, o.outlet_address

  //                             UNION ALL
                                   
  //                                  select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, sum(tti.quantity) as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di 
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    JOIN tenant_transaction_item_clonning tti on tto.id = tti.id 
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                    join product p on tti.product_id=p.id
  //                                    join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id') 
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment') 
  //                                  group by o.id, o.outlet_address

  //                             UNION ALL
                                   
  //                                  select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, count(tto.id) as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                  group by o.id, o.outlet_address

  //                             UNION ALL
                                   
  //                                  select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, sum(tto.payment_amount_plus_tax) as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 1 AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                 group by o.id, o.outlet_address

  //                             UNION ALL
                                   
  //                                  select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, sum(tto.discount_amount) as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id') 
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')          
  //                                  group by o.id, o.outlet_address

  //                            UNION ALL
                                   
  //                                  select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, sum(tax_amount_online + fee_courier_online) as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id') 
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                  group by o.id, o.outlet_address

  //                           UNION ALL
                                  
  //                                 /*online*/
  //                               select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, sum(tto.payment_amount_plus_tax) as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    tto.shipment != 'take_away' AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                 group by o.id, o.outlet_address

  //                           UNION ALL
                                  
  //                                 /*offline*/
  //                               select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, sum(tto.payment_amount_plus_tax) as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    tto.shipment = 'take_away' AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                 group by o.id, o.outlet_address 

  //                           UNION ALL
                                  
  //                                 /*online*/
  //                               select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, sum(tto.discount_amount) as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    tto.shipment != 'take_away' AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                 group by o.id, o.outlet_address

  //                           UNION ALL
                                  
  //                                 /*offline*/
  //                               select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, sum(tto.discount_amount) as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
  //                                   FROM tenant_transaction_order_clonning tto
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    tto.shipment = 'take_away' AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                 group by o.id, o.outlet_address

  //                           UNION ALL
                                  
  //                               select
  //                                   o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 
                                    
  //                                   case
  //                                    when tto.shipment = 'take_away' then
  //                                      sum(((ifnull(vpcpa.up_sell_price,0) + p.sell_price) - tti.price) * tti.quantity)
  //                                    when tto.shipment != 'take_away' then
  //                                      sum(((ifnull(vpcpa.up_sell_price_online,0) + p.sell_price_online) - tti.price) * tti.quantity)
  //                                   end as  total_discount_item,      
                                    
  //                                   0 as total_loss_all_item_do, 0 as total_loss_all_item_di
                                    

  //                                   FROM tenant_transaction_order_clonning tto
  //                                    JOIN tenant_transaction_item_clonning tti on tto.id = tti.id 
  //                                    join cash_reg cr on tto.cash_register_id=cr.id
  //                                    JOIN outlet o on cr.outlet_id=o.id
  //                                    join product p on tti.product_id=p.id
  //                                    join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
  //                                   join reg_districts rd on o.id_district=rd.id
  //                                   left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                                    
  //                                   where 
  //                                  (
  //                                     ('$firstDate' != '' AND '$lastDate' != '' 
  //                                         AND tto.transaction_date >= '$firstDate' 
  //                                         AND tto.transaction_date <= '$lastDate'
  //                                     )
  //                                     OR 
  //                                     ('$firstDate' = '' AND '$lastDate' = '' 
  //                                         AND tto.transaction_date <= NOW()
  //                                     )
  //                                    )
  //                                  AND  
  //                                    tto.is_refound = 0 AND
  //                                    tti.discount_percent > 0 AND
  //                                    o.id in (".$outlet.") AND
  //                                    ('$user_cashier_id' IS NULL OR '$user_cashier_id' = '' OR cr.open_by = '$user_cashier_id')
  //                                    AND
  //                                    ('$shipment' IS NULL OR '$shipment' = '' OR tto.shipment = '$shipment')
  //                                 group by o.id, o.outlet_address, tti.discount_percent  

  //                    ) as z
  //                   group by z.outlet_id, z.outlet_address";

  //                   $rs1 = $this->m_model->execSQL($query)->result_array();

  //                   echo json_encode($rs1);
  // }

}
