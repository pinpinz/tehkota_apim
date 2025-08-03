<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Stock_cek_outlet extends REST_Controller
{
  public function __construct($config = 'rest')
  {
    parent::__construct($config);
    $this->load->model('m_model');
    $this->load->library('Authorization_Token');
       
         $decodedToken =  $this->authorization_token->validateToken();
         if ($decodedToken['status'] != true){
            $data = [
                "status" => false,
                "message" => $decodedToken,
            ];
            $this->response($data, REST_Controller::HTTP_UNAUTHORIZED);
         }else if ($decodedToken['status'] == true){

              $bearer_token = $this->input->get_request_header('Authorization');
              $token = substr($bearer_token,(strpos($bearer_token, ' ', 0)+1),strlen($bearer_token));
              $query = "SELECT * FROM user_login WHERE token='$token'";
              $rs =  $this->m_model->execSQL($query)->row();

              $query2 = "call sp_kill_all_sleep_connections";
              $rs2 =  $this->m_model->execSQL($query2);
            if (empty($rs)) {
                $data = [
                  "status" => false,
                  "message" => 'Token Failed Your is Logout, Please Login Again...',
                ];
                $this->response($data, REST_Controller::HTTP_UNAUTHORIZED); 
            }
         }      
  }



  function fquerynya($method,$is_sall_only_promo,$date,$outlet,$product,$product_category_id,$search,$shipment) {     
    if ( isset($date) && isset($outlet) ) {  

      $lastDate = $date;
      $cmbWarehouse = $outlet;
      $cmbitemID = $product;
      $cmbitemcategoryID = $product_category_id;
          

      $queryA = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as
                  select ItemCode, ItemName, WarehouseCode, ifnull(sum(Beginning+Debit-Credit),0) as Balance
                      FROM (
                         
                      select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (

                            /*-------------------------------------------------------------------------------------------*/
                            /*---SALDO AWAL------------------------------------------------------------------------------*/
                            /*-------------------------------------------------------------------------------------------*/

                            /*-- Stock Terakhir di closing --*/
                            /* sementara isinya rule SO add,edit,refund done*/
                              select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                   sum(ops.Balance) as Beginning, 0 as Debit, 0 as Credit
                                  
                              from
                                outlet_product_stock_onlycaseso ops
                                join product p on ops.ItemCode=p.id
                                join product_category pc on p.product_category=pc.id and pc.non_stock=0
                                join outlet o on o.id=ops.Outlet

                              where 
                                 ops.Balance_last_in <= now()
                                 AND o.id = '$cmbWarehouse'
                                 AND ('$cmbitemID' = '' OR p.id = '$cmbitemID')
                              group by p.id, o.id                                        
                          
                          /**************************CLEAR SEMUA DITARUH DI TABLE outlet_product_stock_onlycaseso*************************************/
                            
                            /*---------------------------------------------------------------------------------------*/ 
                            /*---MUTASI TRANSAKSI  tanpa SO----------------------------------------------------------*/ 
                            /*---------------------------------------------------------------------------------------*/
                               
                            /*====================================================================================*/
                             /*........TANPA UNION TABLE SO YA............*/
                            /*====================================================================================*/       

                          /**************************CLEAR SEMUA DITARUH DI TABLE outlet_product_stock_onlycaseso**************************************/  
                                  
                      ) as x 
                      Group by x.ItemCode, x.WarehouseCode
                    ) as y
                    Group by y.ItemCode, y.WarehouseCode";

     //sudah tidak ada lagi method ALL atau SO semua pakai logic stok di taruh table jangan di query (TITIK)//
          
      $this->m_model->execSQL($queryA);
                    
      
      $query2 = "SELECT  
                   p.id, p.product_barcode, p.file_media_barcode, p.product_category_parent, p.product_category, p.product_unit, p.product_type,
                   p.name, p.diskripsi, p.published, p.is_sall_to_outlet, 
                   (IFNULL(vpcpa.up_price,0) + p.price) AS price,

                   CASE
                       WHEN '$shipment' = '' OR '$shipment' IS NULL OR '$shipment' = 'take_away' 
                           THEN IFNULL(vpcpa.up_sell_price,0) + p.sell_price
                       ELSE IFNULL(vpcpa.up_sell_price_online,0) + p.sell_price_online
                   END AS sell_price,  

                   (IFNULL(vpcpa.up_sell_price_online,0) + p.sell_price_online) AS sell_price_online,

                   p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk, p.qty_conv_makanan,
                   p.created_user_id, p.created_date, p.edited_user_id, p.edited_date, 
                   t.ItemCode, t.ItemName, 
                   CASE
                       WHEN p.product_type IN ('biang teh','etc') THEN 1000000
                       ELSE IFNULL(t.Balance,0)
                   END AS Balance,
                   pc.product_category_name, pc.non_stock, 
                   concat('".root_image()."', pm.image_media) as image_media, 
                   concat('".root_image()."', pm.image_media_outlet) as image_media_outlet, 
                   pm.image_media_file_type 
                     FROM product p 
                     LEFT JOIN product_category pc on p.product_category = pc.id
                     LEFT JOIN product_media pm on pm.product_id = p.id 
                     LEFT JOIN Temp t on t.ItemCode = p.id                    
                     left join outlet o on t.WarehouseCode=o.id
                     left join reg_districts rd on o.id_district=rd.id
                     left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)

                     WHERE p.published = 1 
                       AND p.is_sall_to_outlet = 1
                       AND ('$is_sall_only_promo' = '' OR p.is_sall_only_promo_outlet = '$is_sall_only_promo')
                       AND ('$search' = '' OR p.name LIKE CONCAT('%','$search','%'))
                       AND ('$cmbitemID' = '' OR p.id = '$cmbitemID')
                       AND ('$cmbitemcategoryID' = '' OR pc.id = '$cmbitemcategoryID')";                      
      
    
      
          $result = $this->m_model->execSQL($query2)->result_array();
         
          $sql5 = "DROP TABLE Temp";
          $this->m_model->execSQL($sql5);
   
    }
  
      return ($result);
  }


  function cekCampaign($campaign_id,$outlet_id) {     
      // $query = "SELECT * FROM campaign 
      //            where id='$campaign_id'";
      $query = "SELECT c.*, (
                              select count(*)
                                from tenant_transaction_order tto
                                 join cash_reg cr on tto.cash_register_id=cr.id
                                 where tto.campaign_id = '$campaign_id' and cr.outlet_id = '$outlet_id' and tto.is_refound = 0) as count_campaign_use_voucher,
                                
                                (select count(*) as count
                                  from 
                                   (
                                     select count(*) as count
                                       from tenant_transaction_item tti
                                       join cash_reg cr on tti.cash_register_id=cr.id
                                       where tti.campaign_id = '$campaign_id' and cr.outlet_id ='$outlet_id' and tti.is_refound = 0
                                       group by tti.id) as a) as count_campaign_use     
               FROM campaign c
               where c.id='$campaign_id'";                                 
      $result = $this->m_model->execSQL($query)->row();
      return ($result);
  }


  function stockCek_SO_post(){ // ini dipakai Hit API didalam API Add Transaksi
      $flag = 0;
      $method = 'SO'; //sebelumnya ALL
      $is_sall_only_promo = ''; //di bypass
      $search = '';
      $shipment = '';
      $product  = '';
      $product_category_id = '';
      $date   = date('Y-m-d H:i:s');
      $field_data = json_decode(file_get_contents('php://input'), true);
      $payment_amount = $field_data['payment_amount'];

      $outlet = $field_data['outlet_id'];

      $stok = $this->fquerynya($method,$is_sall_only_promo,$date,$outlet,$product,$product_category_id,$search,$shipment);

    //===============================cek campaign========================================//  
      $campaign = $this->cekCampaign($field_data['campaign_id'],$outlet);
      
      if (!empty($campaign)) {
        if ($campaign->end_date >= $date and $campaign->is_active == 1 and ($campaign->count_campaign_use_voucher + 1) <= $campaign->limit_trans){
          if ($campaign->grand_total_min <= $payment_amount){  
            $campaign1_name = ''; //$campaign->campaign_name.' berlaku';
            $campaign1_valid = true;  
          }else{
            $campaign1_name = $campaign->campaign_name.' Syarat Minumum Belanja Harus Rp. '.number_format($campaign->grand_total_min,0,",",".").', Total Belanja Anda Rp. '.number_format($payment_amount,0,",",".");
            $campaign1_valid = false;
          } 
        }else if ($campaign->end_date >= $date and $campaign->is_active == 1 and ($campaign->count_campaign_use_voucher + 1) > $campaign->limit_trans){
           $campaign1_name = $campaign->campaign_name.' limit quota anda habis';
           $campaign1_valid = false;  
        }else{
           $campaign1_name = $campaign->campaign_name.' sudah tidak berlaku'; 
           $campaign1_valid = false;
        }
        
      }else{
        $campaign1_valid = true;
      } 

      if (!empty($field_data['detail'])){ 
        foreach ($field_data['detail'] as $list0) {
            $campaign = $this->cekCampaign($list0['campaign_id'],$outlet);

            if (!empty($campaign)) {
              if ($campaign->end_date >= $date and $campaign->is_active == 1 and ($campaign->count_campaign_use + 1) <= $campaign->limit_trans){
                if ($campaign->grand_total_min <= $payment_amount){  
                  $campaign2_name = ''; //$campaign->campaign_name.' berlaku';
                  $campaign2_valid = true;  
                }else{
                  $campaign2_name = $campaign->campaign_name.' Syarat Minumum Belanja Harus Rp. '.number_format($campaign->grand_total_min,0,",",".").', Total Belanja Anda Rp. '.number_format($payment_amount,0,",",".");
                  $campaign2_valid = false;
                  break;
                }  
              }else if ($campaign->end_date >= $date and $campaign->is_active == 1 and ($campaign->count_campaign_use + 1) > $campaign->limit_trans){
                 $campaign2_name = $campaign->campaign_name.' limit quota anda habis';
                 $campaign2_valid = false; 
                 break; 
              }else{
                 $campaign2_name = $campaign->campaign_name.' sudah tidak berlaku';
                 $campaign2_valid = false;
                 break;
              }
              
            }else{
              $campaign2_valid = true;
            } 
        }  
      }  
    //===============================cek campaign========================================//

    if (!empty($field_data['detail'])){ 
      foreach ($field_data['detail'] as $list) {
        $product                = $list['product_id'];
        $product_category_id    = $list['product_category_id'];
             
        //==logic jika ketemu product_id yang sama maka qty di sum==//
          foreach ($field_data['detail'] as $key => $value) {
            if ($value["product_id"] == $list["product_id"]) {
              $index = $key;
            }
          }
        
          if (isset($index)) {
            $qty[$index]['qty'] += $list["qty"];
          }
        //=========================================================//   
           
          if (!empty($stok)) {
            foreach ($stok as $lstok) {
                if ($qty[$index]['qty'] > $lstok['Balance'] and $product == $lstok['ItemCode']){
                   $flag = 1;
                   $response[] =  [
                      'message'    => 'Stok di outlet '.$outlet.' tidak mencukupi pada product '.$lstok['ItemName'].' ; Sisa Stok : '.number_format($lstok['Balance'],0,",","."),
                      'product_id' => $lstok['ItemCode'],
                      'product_name' => $lstok['ItemName'],
                      'Balance'    => $lstok['Balance'],
                    ];  
                }else if ($qty[$index]['qty'] <= $lstok['Balance'] and $product == $lstok['ItemCode']){
                  //ini untuk bantuan update stok ke table onlycaseso
                   $response[] =  [
                      'message'    => '', //'Stok di outlet '.$outlet.' mencukupi pada product '.$lstok['ItemName'].' ; Sisa Stok : '.number_format($lstok['Balance'],0,",","."),
                      'product_id' => $lstok['ItemCode'],
                      'product_name' => $lstok['ItemName'],
                      'Balance'    => $lstok['Balance'],
                    ];  
                }   
            }
          }else{
                   $flag = 1;
                   $response = ['message' => 'Stok di outlet '.$outlet.' tidak ada'];  
          } 
      }

            if ($flag == 0 and $campaign1_valid == true and $campaign2_valid == true){
                $result = [
                  'status'  => true,
                  'message' => 'Stok Cukup',
                  'data'    => $response,
                ];
  
            }else if ($flag == 1 or $campaign1_valid == false or $campaign2_valid == false){
                $result = [
                  'status'  => false,
                  'message' => 'Failed',
                  'message_campaign' => $campaign1_name.', '.$campaign2_name,
                  'data'    => $response,
                ]; 
            } 
        
        $this->response($result, REST_Controller::HTTP_OK);
    } 

  }

function stockCek_Current_post(){
      $flag = 0;
      $method = 'SO'; //sebelumnya ALL
      $is_sall_only_promo = ''; //di bypass
      $search = '';
      $shipment = '';
      $product  = '';
      $product_category_id = '';
      $date   = date('Y-m-d H:i:s');
      $field_data = json_decode(file_get_contents('php://input'), true);
       
      $outlet = $field_data['outlet_id'];

      $stok = $this->fquerynya($method,$is_sall_only_promo,$date,$outlet,$product,$product_category_id,$search,$shipment);

    if (!empty($field_data['detail'])){ 
      foreach ($field_data['detail'] as $list) {
        $product                = $list['product_id'];
        $product_category_id    = $list['product_category_id'];

          if (!empty($stok)) {
            foreach ($stok as $lstok) {   
              if ($product == $lstok['ItemCode']){
                  $flag = 1;          
                  $Balance[] =  [
                        'product_id' => $product,
                        'current_stock' => $lstok['Balance'],
                        'product_type' => $lstok['product_type'],
                       ];
                  $response =  'Stok di outlet '.$outlet.' tersedia';
              }      
            }
          }else{
                  $flag = 0;
                  $Balance  = [];
                  $response =  'Stok di outlet '.$outlet.' tidak ada';   
          }   
      }

            if ($flag == 0){
                $result = [
                  'status'  => false,
                  'message' => $response,
                  'data'    => $Balance,
                ];
  
            }else if ($flag == 1){
                $result = [
                  'status'  => true,
                  'message' => $response,
                  'data'    => $Balance,
                ]; 
            } 
        $this->response($result, REST_Controller::HTTP_OK);     
    } 

  }

  function stockCek_get(){
      $method = 'SO';
      $is_sall_only_promo = 0;
      $date   = date('Y-m-d H:i:s');
      $rs= $this->fquerynya($method,$is_sall_only_promo,$date,$_GET['outlet'],$_GET['product'],$_GET['product_category_id'],$_GET['search'],$_GET['shipment']);

      if (!empty($rs)){
          $result = [
            'status'  => true,
            'message' => 'Success',
            'data'    => $rs,
          ];
        $this->response($result, REST_Controller::HTTP_OK);
      }else{
          $result = [
            'status'  => false,
            'message' => 'Inputkan [outlet,product,product_category_id] dengan benar.... kosongi parameter product bila ingin munculkan semua produk',
            'data'    => [],
          ];   
        $this->response($result, REST_Controller::HTTP_OK);
      }  

  }


}
