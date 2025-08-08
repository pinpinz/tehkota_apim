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

  // // function fquerynya($method,$is_sall_only_promo,$date,$outlet,$product,$product_category_id,$search,$shipment) {     
  // //   if ( isset($date) && isset($outlet) ) {  

  // //     $lastDate = $date;
  // //     $cmbWarehouse = $outlet;
  // //     $cmbitemID = $product;
  // //     $cmbitemcategoryID = $product_category_id;
          

  // //     $queryA = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as
  // //                 select ItemCode, ItemName, WarehouseCode, ifnull(sum(Beginning+Debit-Credit),0) as Balance
  // //                     FROM (
                         
  // //                     select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (

  // //                           /*-------------------------------------------------------------------------------------------*/
  // //                           /*---SALDO AWAL------------------------------------------------------------------------------*/
  // //                           /*-------------------------------------------------------------------------------------------*/

  // //                           /*-- Stock Terakhir di closing --*/
  // //                           /* sementara isinya rule SO add,edit,refund done*/
  // //                             select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
  // //                                  sum(ops.Balance) as Beginning, 0 as Debit, 0 as Credit
                                  
  // //                             from
  // //                               outlet_product_stock_onlycaseso ops
  // //                               join product p on ops.ItemCode=p.id
  // //                               join product_category pc on p.product_category=pc.id and pc.non_stock=0
  // //                               join outlet o on o.id=ops.Outlet

  // //                             where 
  // //                                ops.Balance_last_in <= NOW() AND
  // //                                o.id = '$cmbWarehouse' AND
  // //                                ('$cmbitemID' = '' OR p.id = '$cmbitemID')
  // //                             group by p.id, o.id                                        

  // //                         UNION ALL 

  // //                           /*---------------------------------------------------------------------------------------*/ 
  // //                           /*---MUTASI TRANSAKSI  tanpa SO----------------------------------------------------------*/ 
  // //                           /*---------------------------------------------------------------------------------------*/
                           
  // //                           /*-- DO/DI (-/+) */ 
  // //                             select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
  // //                                  0 as Beginning,
  // //                                 sum(case when id.DocType = 'DI' then idd.Qty else 0 end) as Debit,
  // //                                 sum(case when id.DocType = 'DO' then idd.Qty else 0 end) as Credit
                                  
  // //                             from 
  // //                              titemadjustment id
  // //                               join titemadjustmentdtl idd on idd.DocID = id.ID 
  // //                               join product p on idd.ItemID=p.id
  // //                               join product_category pc on p.product_category=pc.id and pc.non_stock=0
  // //                               join outlet o on o.id=id.WarehouseID
  // //                               left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
  // //                             where 
  // //                                id.Void = 0 AND
  // //                                (
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) != 0
  // //                                       AND id.Date > ops.Balance_last_in
  // //                                       AND id.Date <= NOW()
  // //                                   )
  // //                                   OR
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) = 0
  // //                                       AND id.Date <= NOW()
  // //                                   )
  // //                               )
  // //                                AND   
  // //                                o.id = '$cmbWarehouse' AND
  // //                                ('$cmbitemID' = '' OR p.id = '$cmbitemID')
  // //                             group by p.id, o.id

  // //                         UNION ALL 

  // //                           /*-- Item Transfer In/Out (+/-) */ 
  // //                           select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
  // //                                0 as Beginning, 
  // //                                sum(case when itd.BaseStock = 1  then itd.QtyBase else 0 end) as Debit, 
  // //                                sum(case when itd.BaseStock = -1 then itd.QtyBase else 0 end) as Credit
  // //                           from 
  // //                            titemtransferoutletdtl itd
  // //                             join titemtransferoutlet it on itd.DocID = it.ID 
  // //                             join product p on itd.ItemID=p.id
  // //                             join product_category pc on p.product_category=pc.id and pc.non_stock=0
  // //                             JOIN outlet o on itd.WarehouseID=o.id
  // //                             left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
  // //                           where 
  // //                              it.Void = 0 AND
                               
  // //                               (
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) != 0
  // //                                       AND it.Date > ops.Balance_last_in
  // //                                       AND it.Date <= NOW()
  // //                                   )
  // //                                   OR
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) = 0
  // //                                       AND it.Date <= NOW()
  // //                                   )
  // //                               )
  // //                               AND  
  // //                              o.id = '$cmbWarehouse' AND
  // //                              ('$cmbitemID' = '' OR p.id = '$cmbitemID')
  // //                             group by p.id, o.id 

  // //                         UNION ALL

  // //                           /*-- MAO (+) */ 
  // //                             select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
  // //                                  0 as Beginning,
  // //                                  sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
  // //                                    when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
  // //                                    when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
  // //                                    when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
  // //                                    else 0 end) 
  // //                                    as Debit, 
  // //                                  0 as Credit
  // //                             from 
  // //                              mitra_admission_order mao
  // //                               join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
  // //                               join product p on maoip.product_id=p.id
  // //                               join product_category pc on p.product_category=pc.id and pc.non_stock=0
  // //                               join outlet o on o.id_mao=mao.id
  // //                               join user u on mao.id_user=u.id
  // //                               left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
  // //                             where 
  // //                                /*REVIEW YA..*/
  // //                                mao.submission_accepted = 1 AND
  // //                               (
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) != 0
  // //                                       AND mao.shipping_arrival_date > ops.Balance_last_in
  // //                                       AND mao.shipping_arrival_date <= NOW()
  // //                                   )
  // //                                   OR
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) = 0
  // //                                       AND mao.shipping_arrival_date <= NOW()
  // //                                   )
  // //                               )
  // //                               AND 
  // //                                o.id = '$cmbWarehouse' AND
  // //                               ('$cmbitemID' = '' OR p.id = '$cmbitemID')
  // //                             group by p.id, o.id

  // //                          UNION ALL
                               
  // //                           /*-- Item PO (+) */   
  // //                           /*-- Outlet Purchase Order (+) */ 
  // //                           select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
  // //                                0 as Beginning,
  // //                                sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
  // //                                    when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
  // //                                    when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
  // //                                    when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
  // //                                    else 0 end) 
  // //                                    as Debit, 
  // //                                0 as Credit

  // //                           from
  // //                             outlet_purchase_order_item opoi
  // //                              join product p on opoi.product_id=p.id
  // //                              join product_category pc on p.product_category=pc.id and pc.non_stock=0
  // //                              join outlet_purchase_order opo on opoi.po_id=opo.id
  // //                              join outlet_purchase_order_log opol on opol.id=opo.id
  // //                              JOIN actor aopol on opol.po_verificator_id=aopol.id
  // //                              JOIN outlet o on opo.outlet_id=o.id
  // //                              left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
  // //                            where 
                               
  // //                              aopol.step = 1 AND opo.doctype='PO' and ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
  // //                               (
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) != 0
  // //                                       AND opol.po_received_date > ops.Balance_last_in
  // //                                       AND opol.po_received_date <= NOW()
  // //                                   )
  // //                                   OR
  // //                                   (
  // //                                       COALESCE(ops.Balance_last_in, 0) = 0
  // //                                       AND opol.po_received_date <= NOW()
  // //                                   )
  // //                               )
  // //                              AND
  // //                              o.id = '$cmbWarehouse' AND
  // //                              ('$cmbitemID' = '' OR p.id = '$cmbitemID')
  // //                              group by p.id, o.id
                               
  // //                       /*====================================================================================*/
  // //                        /*........TANPA UNION TABLE SO YA............*/
  // //                       /*====================================================================================*/       
                                  
  // //                     ) as x 
  // //                     Group by x.ItemCode, x.WarehouseCode
  // //                   ) as y
  // //                   Group by y.ItemCode, y.WarehouseCode";


  // //     $this->m_model->execSQL($queryA);
                    
      
  // //     $query2 = "SELECT  
  // //                 p.id, p.product_barcode, p.file_media_barcode, p.product_category_parent, p.product_category, p.product_unit, p.product_type,
  // //                 p.name, p.diskripsi, p.published, p.is_sall_to_outlet, 
  // //                 (COALESCE(vpcpa.up_price,0) + p.price) AS price,

  // //                 CASE
  // //                     WHEN '$shipment' = '' OR '$shipment' IS NULL OR '$shipment' = 'take_away' 
  // //                         THEN COALESCE(vpcpa.up_sell_price,0) + p.sell_price
  // //                     ELSE COALESCE(vpcpa.up_sell_price_online,0) + p.sell_price_online
  // //                 END AS sell_price,  

  // //                 (COALESCE(vpcpa.up_sell_price_online,0) + p.sell_price_online) AS sell_price_online,

  // //                 p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk, p.qty_conv_makanan,
  // //                 p.created_user_id, p.created_date, p.edited_user_id, p.edited_date, 
  // //                 t.ItemCode, t.ItemName, 
  // //                 CASE
  // //                     WHEN p.product_type IN ('biang teh','etc') THEN 1000000
  // //                     ELSE COALESCE(t.Balance,0)
  // //                 END AS Balance,
  // //                 pc.product_category_name, pc.non_stock, 
  // //                 concat('".root_image()."', pm.image_media) as image_media, 
  // //                 concat('".root_image()."', pm.image_media_outlet) as image_media_outlet, 
  // //                 pm.image_media_file_type 
  // //                   FROM product p 
  // //                   LEFT JOIN product_category pc on p.product_category = pc.id
  // //                   LEFT JOIN product_media pm on pm.product_id = p.id 
  // //                   LEFT JOIN Temp t on t.ItemCode = p.id                    
  // //                   left join outlet o on t.WarehouseCode=o.id
  // //                   left join reg_districts rd on o.id_district=rd.id
  // //                   left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)

  // //                   WHERE p.published = 1 
  // //                     AND p.is_sall_to_outlet = 1
  // //                     AND ('$is_sall_only_promo' = '' OR p.is_sall_only_promo_outlet = '$is_sall_only_promo')
  // //                     AND ('$search' = '' OR p.name LIKE CONCAT('%','$search','%'))
  // //                     AND ('$cmbitemID' = '' OR p.id = '$cmbitemID')
  // //                     AND ('$cmbitemcategoryID' = '' OR pc.id = '$cmbitemcategoryID')";                      
      
    
      
  // //         $result = $this->m_model->execSQL($query2)->result_array();
         
  // //         $sql5 = "DROP TABLE Temp";
  // //         $this->m_model->execSQL($sql5);
   
  // //   }
  
  // //     return ($result);
  // // }


  function fquerynya($method,$is_sall_only_promo,$date,$outlet,$product,$product_category_id,$search,$shipment) {     
    if ( isset($date) && isset($outlet) ) {  

      $lastDate = $date;
      $cmbWarehouse = $outlet;
      $cmbitemID = $product;
      $cmbitemcategoryID = $product_category_id;
          
      $query = "SELECT  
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
                     
                     LEFT JOIN outlet_product_stock_onlycaseso t on t.ItemCode = p.id and t.Outlet = '$cmbWarehouse'
                     left join outlet o on t.Outlet=o.id

                     left join reg_districts rd on o.id_district=rd.id
                     left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)

                     WHERE p.published = 1 
                       AND p.is_sall_to_outlet = 1
                       AND ('$is_sall_only_promo' = '' OR p.is_sall_only_promo_outlet = '$is_sall_only_promo')
                       AND ('$search' = '' OR p.name LIKE CONCAT('%','$search','%'))
                       AND ('$cmbitemID' = '' OR p.id = '$cmbitemID')
                       AND ('$cmbitemcategoryID' = '' OR pc.id = '$cmbitemcategoryID')";                      
      
          $result = $this->m_model->execSQL($query)->result_array();
   
    }
  
      return ($result);
  }


  function testing_get(){
    //for ($num = 1; $num <= 10; $num++) {
        //ini untuk mengambil data array RAW
      $myurl = base_url().'/lookup/stock_cek/outlet?outlet='.$_GET['outlet'].'&product=&product_category_id=&search=&shipment=';
      $bearer_token =  'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpZF91c2VyIjoiMjM3IiwiaWRfcmVnIjpudWxsLCJlbWFpbCI6Imxlc2Fud2FoeXUyNEBnbWFpbC5jb20iLCJpc192ZXJpZmllZCI6ZmFsc2UsImlzX2NvbXBsZXRlZCI6dHJ1ZSwiQVBJX1RJTUUiOjE3NTMxNDI1ODB9.e-vM5FjbMJbIQomhs3Qgya510nx2_mN7yPprQ0Yr5mM'; //$this->input->get_request_header('Authorization');
      // $body = json_encode($field_data);
      
      $ch = curl_init();
      curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: '.$bearer_token,
        'accept: application/json',
        'content-type: application/json',
      ));
      curl_setopt($ch, CURLOPT_URL, $myurl);
      curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      // curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
      // curl_setopt($ch, CURLOPT_TIMEOUT, 30);

      $result = curl_exec($ch);
      curl_close($ch);
      
      $a = json_decode($result);

      $this->response($a, REST_Controller::HTTP_OK);
    //}    
    // $this->response($num, REST_Controller::HTTP_OK);  
      
   	  // $method = 'SO';
      // $is_sall_only_promo = 0;
      // $date   = date('Y-m-d H:i:s');
      // $rs= $this->fquerynya($method,$is_sall_only_promo,$date,$_GET['outlet'],$_GET['product'],$_GET['product_category_id'],$_GET['search'],$_GET['shipment']);

      // if (!empty($rs)){
      //     $result = [
      //       'status'  => true,
      //       'message' => 'Success',
      //       'data'    => $rs,
      //     ];
      //   $this->response($result, REST_Controller::HTTP_OK);
      //   // echo ($rs);
      //   }else{
      //     $result = [
      //       'status'  => false,
      //       'message' => 'Inputkan [outlet,product,product_category_id] dengan benar.... kosongi parameter product bila ingin munculkan semua produk',
      //       'data'    => [],
      //     ];   
      //   $this->response($result, REST_Controller::HTTP_OK);
      // }
  }

  function testing_dua_get(){
      // $sql = "SELECT * FROM product";
      // $result = $this->m_model->execSQL($sql)->result_array();


      // $this->response($result, REST_Controller::HTTP_OK);

  	  $method = 'ALL';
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
        // echo ($rs);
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
