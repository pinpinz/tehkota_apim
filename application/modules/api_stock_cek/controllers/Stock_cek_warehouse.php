<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Stock_cek_warehouse extends REST_Controller
{
  public function __construct($config = 'rest')
  {
    parent::__construct($config);
    $this->load->database();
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
            if (empty(checkToken())) {
                $data = [
                  "status" => false,
                  "message" => 'Token Failed Your is Logout, Please Login Again...',
                ];
                $this->response($data, REST_Controller::HTTP_UNAUTHORIZED);  
            }
         }      
  }



  function fquerynya($method,$is_sall_only_promo,$is_additional,$date,$warehouse,$product,$product_category_id,$outlet,$search) {     
    if ( isset($warehouse) ) {  
      
      $is_sall_only_promo    = isset($is_sall_only_promo) ? $is_sall_only_promo : '';
      $is_additional         = isset($is_additional) ? $is_additional : '';

      $search                = isset($search) ? $search : '';
      
      $cmbWarehouse          = isset($warehouse) ? $warehouse : '';
      $cmbitemID             = isset($product) ? $product : '';
      $cmbitemcategoryID     = isset($product_category_id) ? $product_category_id : '';
      
      $outlet                = isset($outlet) ? $outlet : '';

      $query = "SELECT  
                  p.id, ifnull(p.parent_id,0) as parent_id, p.product_barcode, p.file_media_barcode, p.product_category_parent, p.product_category, p.product_unit, p.product_type,
                  p.name, p.diskripsi, p.published, p.is_sall_to_outlet, 
                  (ifnull(vpcpa.up_price,0) + p.price) as price, (ifnull(vpcpa.up_sell_price,0) + p.sell_price) as sell_price, 
                  (ifnull(vpcpa.up_sell_price_online,0) + p.sell_price_online) as sell_price_online, p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk,
                  p.created_user_id, p.created_date, p.edited_user_id, p.edited_date,
                   p.id as ItemCode, p.name as ItemName, 
                   CASE
                    WHEN 
                     p.is_additional = 1 THEN 1000000  
                    ELSE
                      ifnull(t.Balance,0)
                   END as Balance, 
                   pc.product_category_name, pc.non_stock, p.is_additional, p.is_sall_only_promo_ro, concat('".root_image()."', pm.image_media) as image_media, pm.image_media_file_type
                    FROM product p 
                    LEFT JOIN product_category pc on p.product_category = pc.id
                    LEFT JOIN product_media pm on pm.product_id = p.id 
                    
                    LEFT JOIN warehouse_product_stock t on t.ItemCode = p.id and t.Warehouse = ?
                    
                    left join outlet o on o.id = ?
                    left join reg_districts rd on o.id_district=rd.id
                    left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)

                    WHERE p.published = 1 and
                      CASE
                              WHEN ? != 0 or ? != null  THEN (ifnull(p.is_additional,0) = 0 or p.is_additional = ?) 
                              ELSE 
                              ifnull(p.is_additional,0) = 0
                      END
                        AND
                      CASE
                              WHEN ? != 0 or ? != null  THEN (ifnull(p.is_sall_only_promo_ro,0) = 0 or p.is_sall_only_promo_ro = ?)
                              ELSE 
                              ifnull(p.is_sall_only_promo_ro,0) = 0 
                      END
                        AND
                      CASE
                              WHEN ? != '' or ? != null  THEN p.name like CONCAT('%', ?, '%') ELSE p.name=p.name 
                      END
                        AND
                      CASE
                              WHEN ? != '' THEN p.id = ? ELSE p.id=p.id 
                      END
                        AND
                      CASE
                          WHEN ? != '' THEN pc.id = ? ELSE pc.id=pc.id 
                      END";

                                 
    
          $bindings =  [ $cmbWarehouse, $outlet,
                        $is_additional, $is_additional, $is_additional,
                        $is_sall_only_promo, $is_sall_only_promo, $is_sall_only_promo,
                        $search, $search, $search,
                        $cmbitemID, $cmbitemID,
                        $cmbitemcategoryID, $cmbitemcategoryID
                       ];

          $result = $this->m_model->execSQL($query, $bindings)->result_array(); 

          // $final_sql = get_interpolated_query($this->db, $query, $bindings);                                                    

    }
  
      return ($result);
  }


  function cekCampaign($campaign_id,$warehouse_id) {     

      $query = "SELECT c.*, (
                              select count(*)
                                from outlet_purchase_order opo
                                 join outlet_purchase_order_log opol on opol.id=opo.id
                                 left join actor aopolf on opol.payment_verificator_id=aopolf.id
                                 where opo.doctype = 'PO' and opo.campaign_id = ? and opo.warehouse_id = ? and ifnull(aopolf.step,0) != 2 and ifnull(opol.pending_act,0) != 6) as count_campaign_use_voucher,
                                
                                (select count(*) as count
                                  from 
                                   (
                                     select count(*) as count
                                     from outlet_purchase_order opo
                                     join outlet_purchase_order_log opol on opol.id=opo.id
                                     join outlet_purchase_order_item opoi on opoi.po_id=opo.id
                                     left join actor aopolf on opol.payment_verificator_id=aopolf.id
                                     where opo.doctype = 'PO' and opoi.campaign_id = ? and opo.warehouse_id = ? and ifnull(aopolf.step,0) != 2 and ifnull(opol.pending_act,0) != 6
                                     group by opo.id) as a) as count_campaign_use    
               FROM campaign c
               where c.id=?";            
      $result = $this->m_model->execSQL($query, [$campaign_id, $warehouse_id, $campaign_id, $warehouse_id, $campaign_id])->row();
      return ($result);
  }


  function stockCek_PO_post(){ // ini dipakai Hit API didalam API Add Transaksi
      $flag = 0;
      $method = 'ALL';
      $is_sall_only_promo = 1; //di bypass
      $is_additional = 1; //di bypass
      $search = '';
      $product  = '';
      $product_category_id = '';
      $date   = date('Y-m-d H:i:s');
      $field_data = json_decode(file_get_contents('php://input'), true);
      $payment_amount = $field_data['payment_amount'];
      
      $payment_method = $_GET['payment_method'];

    if ($field_data['warehouse_id'] != 0){  
      $warehouse = $field_data['warehouse_id'];
    }else{
      $warehouse = $_GET['warehouse'];
    }  

      $outlet    = $field_data['outlet_id'];

      $stok = $this->fquerynya($method,$is_sall_only_promo,$is_additional,$date,$warehouse,$product,$product_category_id,$outlet,$search);

    //===============================cek campaign========================================//  
      $campaign = $this->cekCampaign($field_data['campaign_id'],$warehouse);
      
      if (!empty($campaign)) {
        if ($payment_method == 4){ //4 adalah id payment method cod term
           $campaign1_name = $campaign->campaign_name.' syarat untuk mengambil promo payment method tidak boleh COD TERM'; 
           $campaign1_valid = false;
        }else if ($campaign->end_date >= $date and $campaign->is_active == 1 and ($campaign->count_campaign_use_voucher + 1) <= $campaign->limit_trans){
          if ($campaign->grand_total_min <= $payment_amount){  
            $campaign1_name = ''; //$campaign->campaign_name.' berlaku';
            $campaign1_valid = true;  
          }else{
            $campaign1_name = $campaign->campaign_name.' Syarat Minumum Belanja Harus Rp. '.number_format($campaign->grand_total_min,0,",",".").', Total Belanja Anda Rp. '.number_format($payment_amount,0,",",".");
            $campaign1_valid = false;
          }
        }else if ($campaign->end_date >= $date and $campaign->is_active == 1 and ($campaign->count_campaign_use_voucher  + 1) > $campaign->limit_trans){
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
            $campaign = $this->cekCampaign($list0['campaign_id'],$warehouse);

            if (!empty($campaign)) {
              if ($payment_method == 4){ //4 adalah id payment method cod term
                 $campaign2_name = $campaign->campaign_name.' syarat untuk mengambil promo payment method tidak boleh COD TERM'; 
                 $campaign2_valid = false;
                 break;
              }else if ($campaign->end_date >= $date and $campaign->is_active == 1 and ($campaign->count_campaign_use + 1) <= $campaign->limit_trans){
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
                if (($qty[$index]['qty'] > $lstok['Balance'] and $product == $lstok['ItemCode'] /*&& $lstok['non_stock'] == 0*/ )){
                   $flag = 1;
                   $response[] =  [
                      'message'    => 'Stok di warehouse '.$warehouse.' tidak mencukupi pada product '.$lstok['ItemName'].' ; Sisa Stok : '.number_format($lstok['Balance'],0,",","."),
                      'product_id' => $lstok['ItemCode'],
                      'product_name' => $lstok['ItemName'],
                      'Balance'    => $lstok['Balance'],
                    ];  
                }else if ($qty[$index]['qty'] <= $lstok['Balance'] and $product == $lstok['ItemCode']){
                   $response[] =  [
                      'message'    => '', //'Stok di warehouse '.$warehouse.' mencukupi pada product '.$lstok['ItemName'].' ; Sisa Stok : '.number_format($lstok['Balance'],0,",","."),
                      'product_id' => $lstok['ItemCode'],
                      'product_name' => $lstok['ItemName'],
                      'Balance'    => $lstok['Balance'],
                    ];  
                }   
            }
          }else{
                   $flag = 1;
                   $response =  ['message' => 'Stok di warehouse '.$warehouse.' tidak ada'];   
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

function stockCek_Current_post(){ //get_stok_warehouse_current_stok
      $flag = 0;
      $method = 'ALL';
      $is_sall_only_promo = 1; //di bypass
      $is_additional = 1; //di bypass
      $search = '';
      $product  = '';
      $product_category_id = '';
      $date   = date('Y-m-d H:i:s');      
      $field_data = json_decode(file_get_contents('php://input'), true);
       
      $warehouse = $field_data['warehouse_id'];
      $outlet    = $field_data['outlet_id'];

      $stok = $this->fquerynya($method,$is_sall_only_promo,$is_additional,$date,$warehouse,$product,$product_category_id,$outlet,$search);

    if (!empty($field_data['detail'])){ 
      foreach ($field_data['detail'] as $list) {
        $product                = $list['product_id'];
        $product_category_id    = $list['product_category_id'];
                  
          if (!empty($stok)) {
            foreach ($stok as $lstok) {             
                  $flag = 1;
                  $Balance[] =  [
                        'product_id' => $product,
                        'current_stock' => $lstok['Balance'],
                        'non_stock' => $lstok['non_stock'],
                        'product_type' => $lstok['product_type'],
                       ];
                  $response =  'Stok di warehouse '.$warehouse.' tersedia';      
            }
          }else{
                  $flag = 0;
                  $Balance  = [];
                  $response =  'Stok di warehouse '.$warehouse.' tidak ada';   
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

   function stockCek_get(){  //get_stok_warehouse_param_manual
      $method = 'ALL';
    
    if (isset($_GET['is_sall_only_promo'])) {
      $is_sall_only_promo = $_GET['is_sall_only_promo'];
    }else{
      $is_sall_only_promo = 0;
    }
    
    if (isset($_GET['is_additional'])) {
      $is_additional = $_GET['is_additional'];
    }else{
      $is_additional = 0;
    }

      $date   = date('Y-m-d H:i:s');

      $rs = $this->fquerynya($method,$is_sall_only_promo,$is_additional,$date,$_GET['warehouse'],$_GET['product'],$_GET['product_category_id'],$_GET['outlet_id'],$_GET['search']);


      if (!isset($_GET['outlet_id']) or $_GET['outlet_id']==''){
          $result = [
            'status'  => false,
            'message' => 'Inputkan [warehouse,product,product_category_id,outlet_id] dengan benar.... kosongi parameter product bila ingin munculkan semua produk',
            'data'    => [],
          ];
        $this->response($result, REST_Controller::HTTP_OK);

      }else if (!empty($rs)){
          $result = [
            'status'  => true,
            'message' => 'Success',
            'data'    => $rs,
          ];
        $this->response($result, REST_Controller::HTTP_OK);
      
      }else{
          $result = [
            'status'  => false,
            'message' => 'Inputkan [warehouse,product,product_category_id,outlet_id] dengan benar.... kosongi parameter product bila ingin munculkan semua produk',
            'data'    => [],
          ];   
        $this->response($result, REST_Controller::HTTP_OK);
      }  

  }

}
