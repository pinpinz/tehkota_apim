<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Report extends REST_Controller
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

  function getLocation($latitude,$longitude)
  {
    //ini untuk mengambil data array RAW
    $myurl = 'https://nominatim.openstreetmap.org/reverse?format=json&lat='.$latitude.'&lon='.$longitude;
    $userAgent = 'Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.2 (KHTML, like Gecko) Chrome/22.0.1216.0 Safari/537.2';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
      'accept: application/json',
      'content-type: application/json',
    ));
    curl_setopt($ch, CURLOPT_URL, $myurl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    // curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_USERAGENT, $userAgent );
    curl_setopt($ch, CURLOPT_REFERER, 'http://www.example.com/1');

    $result = curl_exec($ch);
    curl_close($ch);

    return ($result);

  }

  function buildTree(array $flatList)
  {
    //referensi https://www.tehplayground.com/Ap4uUuwHWl9eiJIx// 
      $grouped = [];
      foreach ($flatList as $node){
          $grouped[$node['parent_id']][] = $node;
      }

      $fnBuilder = function($siblings) use (&$fnBuilder, $grouped) {
          foreach ($siblings as $k => $sibling) {
              $id = $sibling['id'];
              if(isset($grouped[$id])) {
                  $sibling['childrens'] = $fnBuilder($grouped[$id]);
              }
              $siblings[$k] = $sibling;
          }
          return $siblings;
      };

      return $fnBuilder($grouped[0]);
  }


    // function cekStockFirst_post($outlet)
    // {
    //   //ini untuk mengambil data array RAW
    //   $myurl = base_url().'lookup/stock_cek/outlet?outlet='.$outlet.'&product=&product_category_id=';
    //   $bearer_token = $this->input->get_request_header('Authorization');
      
    //   $ch = curl_init();
    //   curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    //     'Authorization: '.$bearer_token,
    //     'accept: application/json',
    //     'content-type: application/json',
    //   ));
    //   curl_setopt($ch, CURLOPT_URL, $myurl);
    //   curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
    //   curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //   curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    //   curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    //   $result = curl_exec($ch);
    //   curl_close($ch);

    //   return ($result);
    // }

  //=========================================================ANDROID=======================================================//   
   function attedance_employee_get()
    {
        $role = $this->input->get('role');
        $outlet = $this->input->get('outlet');
        
        $firstDate = $this->input->get('firstdate').' 00:00:00';
        $lastDate = $this->input->get('lastdate').' 23:59:59';
       
        //=============================otomatis clocout jika sudah melewati hari ini============================//
        // $query0 = "update attedance set departure_date = concat(DATE_FORMAT(arrival_date, '%Y-%m-%d'),' 23:59:59')
        //             where ifnull(departure_date,0) = 0 and concat(DATE_FORMAT(arrival_date, '%Y-%m-%d'),' 23:59:59') <= now()";
        // $rs0 = $this->m_model->execSQL($query0);
        //=============================otomatis clocout jika sudah melewati hari ini============================//
        
        $query  = "SELECT a.*, u.first_name, u.lastname, o.id as outlet_id, o.outlet_address
                         from attedance a
                           join user u on a.user_id=u.id
                           join cash_reg cr on a.cash_register_id=cr.id
                           join outlet o on cr.outlet_id=o.id                              
                   where u.role = '".$role."' and
                         cr.outlet_id = '".$outlet."' and
                         STR_TO_DATE(a.arrival_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(a.arrival_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate'";                
        
        $rs =  $this->m_model->execSQL($query)->result_array();
        
        //$rsLoc = $this->getLocation($rs[0]['arrival_latitude'], $rs[0]['arrival_longitude']);  
        
        foreach ($rs as $list) {
           $rsLocArr = $this->getLocation($list['arrival_latitude'], $list['arrival_longitude']);
           $rsLocDep = $this->getLocation($list['departure_latitude'], $list['departure_longitude']);
           $arrsLocArr = json_decode($rsLocArr);
           $arrsLocDep = json_decode($rsLocDep);
           
           $arrival_address = $arrsLocArr->display_name;
           $departure_address = $arrsLocDep->display_name;

           $rss [] = [
            "attedance_id"        =>  $list['id'],
            "user_id"             =>  $list['user_id'],
            "cash_register_id"    =>  $list['cash_register_id'],
            "arrival_date"        =>  $list['arrival_date'],
            "departure_date"      =>  $list['departure_date'],
            "arrival_latitude"    =>  $list['arrival_latitude'],
            "arrival_longitude"   =>  $list['arrival_longitude'],
            "departure_latitude"  =>  $list['departure_latitude'],
            "departure_longitude" =>  $list['departure_longitude'],
            "arrival_address"     =>  $arrival_address,
            "departure_address"   =>  $departure_address,
            "first_name"          =>  $list['first_name'],
            "lastname"            =>  $list['lastname'],
            "outlet_id"           =>  $list['outlet_id'],
            "outlet_address"      =>  $list['outlet_address'],
           ];    
        }
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rss,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }

        //var_dump($arrsLocArr->display_name);
         $this->response($result, REST_Controller::HTTP_OK);       
    }


   function transaction_outlet_refund_get()
    {
        $outlet = $this->input->get('outlet');
        $user_cashier_id  = $this->input->get('user_cashier_id');

        $firstDate = $this->input->get('firstdate').' 00:00:00';
        $lastDate = $this->input->get('lastdate').' 23:59:59';
       
        $query  = "select tti.index, DAYNAME(tto.transaction_date) as day, tto.transaction_date, tto.invoice_num, p.id as product_id, p.name as product_name, 
                   ifnull(concat(uc.first_name,' ',uc.lastname),'') as cashier_name, 
                    tto.refound_date as refund_date, ifnull(concat(u.first_name,' ',u.lastname),'') as user_name_refund, tto.refound_note as refund_note,
                    case
                     when tti.bundling_qty = 0 then (tti.price * tti.quantity)
                     when tti.bundling_qty > 0 then (tti.price * tti.bundling_qty)
                    end as total_payment_amout 
                     from tenant_transaction_order tto
                       left join tenant_transaction_item tti on tto.id=tti.id
                       join cash_reg cr on tto.cash_register_id=cr.id
                       left join product p on tti.product_id=p.id
                       left join user u on tto.refound_user_id=u.id
                       left join user uc on cr.open_by=uc.id
                     where CASE 
                              WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                              WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                           END
                           AND
                           tto.is_refound = 1 and
                           cr.outlet_id = '".$outlet."' and
                           STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate'";                
        $rs =  $this->m_model->execSQL($query)->result_array();
        
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }

         $this->response($result, REST_Controller::HTTP_OK);       
    }

    function item_sales_get()
    {
        $outlet = $this->input->get('outlet');
        $month = $this->input->get('month') + 1; //index januari mulai dari 0 di FE
        $year = $this->input->get('year');
        $case = $this->input->get('case');
    
        $firstDate = $year.'-'.$month.'-01'.' 00:00:00';
        $lastDate =  date("Y-m-t", strtotime($firstDate)).' 23:59:59';
       
       // $lastDate =  date("Y-m-d", strtotime('+1 day'));
       // $yearMonth = $year.'-'.$month;

        switch ($case) {
        case "terlaris":
            $query  = "/**************CASE TERLARIS************/
                    SELECT ItemCode as product_id, ItemName as product_name, ifnull(Credit,0) as qty
                          FROM (
                             
                          select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (
                              
                              
                            /*---------------------------------------------------------------------------------------*/ 
                            /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                            /*---------------------------------------------------------------------------------------*/

                            /*-- Item SO/JUAL (-) */   
                            /*-- Outlet Tenant (-) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning,
                                 0 as Debit,
                                 sum(tti.quantity) as Credit

                            from
                              tenant_transaction_item tti
                               join tenant_transaction_order tto on tti.id=tto.id
                               join product p on tti.product_id=p.id and p.published=1
                               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                             where 
                               STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               tto.is_refound = 0 AND
                               o.id = '$outlet'
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                       order by y.Credit DESC
                      LIMIT 5"; 
       break;
       case "akanhabis":
            $query = "/**************CASE AKANHABIS************/
                  SELECT * 
                   FROM ( 
                  SELECT ItemCode as product_id, ItemName as product_name, ifnull(sum(Beginning+Debit-Credit),0) as qty
                          FROM (
                             
                          select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (
                              
                              
                            /*---------------------------------------------------------------------------------------*/ 
                            /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                            /*---------------------------------------------------------------------------------------*/

                            /*-- DI (-/+) */ 
                              select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                   0 as Beginning,
                                  sum(case when id.DocType = 'DI' then idd.Qty else 0 end) as Debit,
                                  sum(case when id.DocType = 'DO' then idd.Qty else 0 end) as Credit

                              from 
                               titemadjustment id
                                join titemadjustmentdtl idd on idd.DocID = id.ID 
                                join product p on idd.ItemID=p.id and p.published=1
                                join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                                join outlet o on o.id=id.WarehouseID
                              where 
                                 id.Void = 0 AND
                                 o.id = '$outlet'
                              group by p.id, o.id
                                  
                          UNION ALL 

                            /*-- Item Transfer In/Out (+/-) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning, 
                                 sum(case when itd.BaseStock = 1  then itd.QtyBase else 0 end) as Debit, 
                                 sum(case when itd.BaseStock = -1 then itd.QtyBase else 0 end) as Credit
                            from 
                             titemtransferoutletdtl itd
                              join titemtransferoutlet it on itd.DocID = it.ID
                              join product p on itd.ItemID=p.id
                              JOIN outlet o on itd.WarehouseID=o.id
                              join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                            where 
                               it.Void = 0 AND
                               o.id = '$outlet'
                              group by p.id, o.id

                          UNION ALL

                            /*-- MAO (+) */ 
                              select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                   0 as Beginning,
                                     sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                     when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                     when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                     when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                     else 0 end) 
                                     as Debit, 
                                   0 as Credit
                              from 
                               mitra_admission_order mao
                                join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                join product p on maoip.product_id=p.id and p.published=1
                                join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                                join outlet o on o.id_mao=mao.id
                                join user u on mao.id_user=u.id
                              where 
                                 /*REVIEW YA..*/
                                 mao.submission_accepted = 1 AND
                                 o.id = '$outlet'
                              group by p.id, o.id

                           UNION ALL

                            /*-- Item PO (+) */   
                            /*-- Outlet Purchase Order (+) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning,
                                 sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                     when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                     when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                     when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                     else 0 end) 
                                     as Debit, 
                                 0 as Credit

                            from
                              outlet_purchase_order_item opoi
                               join product p on opoi.product_id=p.id and p.published=1
                               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                               join outlet_purchase_order opo on opoi.po_id=opo.id
                               join outlet_purchase_order_log opol on opol.id=opo.id
                               JOIN actor aopol on opol.po_verificator_id=aopol.id
                               JOIN outlet o on opo.outlet_id=o.id
                             where 
                               
                               aopol.step = 1 AND ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                               o.id = '$outlet'
                               group by p.id, o.id
                 
                           UNION ALL 

                            /*-- Item SO/JUAL (-) */   
                            /*-- Outlet Tenant (-) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning,
                                 0 as Debit,
                                 sum(tti.quantity) as Credit

                            from
                              tenant_transaction_item tti
                               join tenant_transaction_order tto on tti.id=tto.id
                               join product p on tti.product_id=p.id and p.published=1
                               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                             where 
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               tto.is_refound = 0 AND
                               o.id = '$outlet'
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                      ) as z   
                      where qty != 0
                     order by z.qty ASC
                    LIMIT 5";      
          break;
          case "habis":
            $query  = "/**************CASE HABIS************/
                  SELECT * 
                   FROM ( 
                  SELECT ItemCode as product_id, ItemName as product_name, ifnull(sum(Beginning+Debit-Credit),0) as qty
                          FROM (
                             
                          select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (
                              
                              
                            /*---------------------------------------------------------------------------------------*/ 
                            /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                            /*---------------------------------------------------------------------------------------*/

                            /*-- DO/DI (-/+) */ 
                              select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                   0 as Beginning,
                                  sum(case when id.DocType = 'DI' then idd.Qty else 0 end) as Debit,
                                  sum(case when id.DocType = 'DO' then idd.Qty else 0 end) as Credit

                              from 
                               titemadjustment id
                                join titemadjustmentdtl idd on idd.DocID = id.ID 
                                join product p on idd.ItemID=p.id and p.published=1
                                join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                                join outlet o on o.id=id.WarehouseID
                              where 
                                 id.Void = 0 AND
                                 o.id = '$outlet'
                              group by p.id, o.id
      
                          UNION ALL 

                            /*-- Item Transfer In/Out (+/-) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning, 
                                 sum(case when itd.BaseStock = 1  then itd.QtyBase else 0 end) as Debit, 
                                 sum(case when itd.BaseStock = -1 then itd.QtyBase else 0 end) as Credit
                            from 
                             titemtransferoutletdtl itd
                              join titemtransferoutlet it on itd.DocID = it.ID
                              join product p on itd.ItemID=p.id
                              JOIN outlet o on itd.WarehouseID=o.id
                              join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                            where 
                               it.Void = 0 AND
                               o.id = '$outlet'
                              group by p.id, o.id

                          UNION ALL

                            /*-- MAO (+) */ 
                              select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                   0 as Beginning,
                                   sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                     when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                     when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                     when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                     else 0 end) 
                                     as Debit, 
                                   0 as Credit
                              from 
                               mitra_admission_order mao
                                join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                join product p on maoip.product_id=p.id and p.published=1
                                join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                                join outlet o on o.id_mao=mao.id
                                join user u on mao.id_user=u.id
                              where 
                                 /*REVIEW YA..*/
                                 mao.submission_accepted = 1 AND
                                 o.id = '$outlet'
                              group by p.id, o.id

                           UNION ALL

                            /*-- Item PO (+) */   
                            /*-- Outlet Purchase Order (+) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning,
                                 sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                     when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                     when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                     when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                     else 0 end) 
                                     as Debit, 
                                 0 as Credit

                            from
                              outlet_purchase_order_item opoi
                               join product p on opoi.product_id=p.id and p.published=1
                               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                               join outlet_purchase_order opo on opoi.po_id=opo.id
                               join outlet_purchase_order_log opol on opol.id=opo.id
                               JOIN actor aopol on opol.po_verificator_id=aopol.id
                               JOIN outlet o on opo.outlet_id=o.id
                             where 
                               
                               aopol.step = 1 AND ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                               o.id = '$outlet'
                               group by p.id, o.id
                 
                           UNION ALL 

                            /*-- Item SO/JUAL (-) */   
                            /*-- Outlet Tenant (-) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning,
                                 0 as Debit,
                                 sum(tti.quantity) as Credit

                            from
                              tenant_transaction_item tti
                               join tenant_transaction_order tto on tti.id=tto.id
                               join product p on tti.product_id=p.id and p.published=1
                               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%') and (p.product_type != 'biang teh' and p.product_type != 'etc')
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                             where 
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               tto.is_refound = 0 AND
                               o.id = '$outlet'
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                      ) as z   
                     where qty <= 0  
                     order by z.qty ASC"; 
         break;  
         case "tidaklaku":
            $query  = "/**************CASE TIDAKLAKU************/
                    SELECT ItemCode as product_id, ItemName as product_name, ifnull(Credit,0) as qty
                          FROM (
                             
                          select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (
                              
                              
                            /*---------------------------------------------------------------------------------------*/ 
                            /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                            /*---------------------------------------------------------------------------------------*/

                            /*-- Item SO/JUAL (-) */   
                            /*-- Outlet Tenant (-) */ 
                            select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                 0 as Beginning,
                                 0 as Debit,
                                 sum(tti.quantity) as Credit

                            from
                              tenant_transaction_item tti
                               join tenant_transaction_order tto on tti.id=tto.id
                               join product p on tti.product_id=p.id and p.published=1
                               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                             where 
                               STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               tto.is_refound = 0 AND
                               o.id = '$outlet'
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                       order by y.Credit ASC
                      LIMIT 5"; 
           break;
      }                    
       
        $rs =  $this->m_model->execSQL($query)->result_array();
        
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }

        //var_dump($query);
         $this->response($result, REST_Controller::HTTP_OK);       
    }

    function adjust_out_get()
    {
        $outlet  = $this->input->get('outlet');
        $firstDate = $this->input->get('firstdate').' 00:00:00';
        $lastDate = $this->input->get('lastdate').' 23:59:59';

        $query  = "SELECT id.ID as id, 0 as parent_id, id.ID as unix, o.id as outlet_id, o.outlet_address, id.Number as invoice, id.Date as invoice_date,
                      ( select sum(total_loss_all_item) as total_loss_all_item 
                          from (
                           select
                            case 
                             when p.product_type = 'cup' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
                             when p.product_type = 'bubuk' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
                             when p.product_type = 'biang' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
                             when p.product_type = 'makanan' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
                             when p.product_type = 'etc' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty) 
                            end as total_loss_all_item 

                          from titemadjustment id
                            join titemadjustmentdtl idd on id.ID=idd.DocID
                            join product p on idd.ItemID=p.id
                            join outlet o on id.WarehouseID=o.id
                            join reg_districts rd on o.id_district=rd.id
                            left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                           where id.Doctype ='DO' and o.id='".$outlet."' and id.Void = 0 and
                           CASE 
                              WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                              WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                           END
                          group by p.id, o.id, id.ID 
                         ) as z
                        ) as total_loss_all_item,

                        '' as product_id, '' as product_name, '' as price, '' as total_qty, '' as total_loss_item  
                        
                        from titemadjustment id
                          join titemadjustmentdtl idd on id.ID=idd.DocID
                          join product p on idd.ItemID=p.id
                          join outlet o on id.WarehouseID=o.id
                          join reg_districts rd on o.id_district=rd.id
                          left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                         where id.Doctype ='DO' and o.id='".$outlet."' and id.Void = 0 and
                          CASE 
                            WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                            WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                          END
                        group by o.id, id.ID 
                    
                    UNION ALL  
                  
                      SELECT '' as id, id.ID as parent_id, idd.ID as unix, '' as outlet_id, '' as outlet_address, '' as invoice, '' as invoice_date, '' as total_loss_all_item, p.id as product_id, p.name as product_name, 
                        case 
                         when p.product_type = 'cup' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) 
                         when p.product_type = 'bubuk' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk)
                         when p.product_type = 'biang' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang)
                         when p.product_type = 'makanan' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan)
                         when p.product_type = 'etc' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty) 
                        end as price,  
                              
                         sum(idd.qty) as total_qty, 
                        
                        case 
                         when p.product_type = 'cup' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
                         when p.product_type = 'bubuk' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
                         when p.product_type = 'biang' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
                         when p.product_type = 'makanan' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
                         when p.product_type = 'etc' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty) 
                        end as total_loss_item 
                        
                          from titemadjustment id
                            join titemadjustmentdtl idd on id.ID=idd.DocID
                            join product p on idd.ItemID=p.id
                            join outlet o on id.WarehouseID=o.id
                            join reg_districts rd on o.id_district=rd.id
                            left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                           where id.Doctype ='DO' and o.id='".$outlet."' and id.Void = 0 and
                            CASE 
                              WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                              WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                            END
                          group by p.id, o.id, id.ID  
                    "; 

           $recordset =  $this->m_model->execSQL($query)->result_array();
           $rs = $this->buildTree($recordset, 'parent_id', 'id');  
           
           //$rs = $this->getDetail($recordset);

           $head = [
             'total_loss_all_item' => $recordset[0]['total_loss_all_item'],
             'details'             => $rs, 
           ];
      
      if (!empty($rs)){  
          $result = [
             'status'  => true,
             'message' => 'data ditemukan',
             'data'    => $head,
          ]; 
          
      }else{
          $result = [
             'status'  => false,
             'message' => 'data tidak ditemukan',
             'data'    => [],
          ];
      }

        // var_dump($query);
         $this->response($result, REST_Controller::HTTP_OK);
    }
    
    function adjust_in_get()
    {
        $outlet  = $this->input->get('outlet');
        $firstDate = $this->input->get('firstdate').' 00:00:00';
        $lastDate = $this->input->get('lastdate').' 23:59:59';

        $query  = "SELECT id.ID as id, 0 as parent_id, id.ID as unix, o.id as outlet_id, o.outlet_address, id.Number as invoice, id.Date as invoice_date,
                      ( select sum(total_loss_all_item) as total_loss_all_item 
                          from (
                           select
                            case 
                             when p.product_type = 'cup' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
                             when p.product_type = 'bubuk' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
                             when p.product_type = 'biang' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
                             when p.product_type = 'makanan' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
                             when p.product_type = 'etc' then
                              sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty) 
                            end as total_loss_all_item 

                          from titemadjustment id
                            join titemadjustmentdtl idd on id.ID=idd.DocID
                            join product p on idd.ItemID=p.id
                            join outlet o on id.WarehouseID=o.id
                            join reg_districts rd on o.id_district=rd.id
                            left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                           where id.Doctype ='DI' and o.id='".$outlet."' and id.Void = 0 and
                           CASE 
                              WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                              WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                           END
                          group by p.id, o.id, id.ID 
                         ) as z
                        ) as total_loss_all_item, 

                        '' as product_id, '' as product_name, '' as price, '' as total_qty, '' as total_loss_item  
                        
                        from titemadjustment id
                          join titemadjustmentdtl idd on id.ID=idd.DocID
                          join product p on idd.ItemID=p.id
                          join outlet o on id.WarehouseID=o.id
                          join reg_districts rd on o.id_district=rd.id
                          left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                         where id.Doctype ='DI' and o.id='".$outlet."' and id.Void = 0 and
                          CASE 
                            WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                            WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                          END
                        group by o.id, id.ID 
                    
                    UNION ALL  
                  
                     SELECT '' as id, id.ID as parent_id, idd.ID as unix, '' as outlet_id, '' as outlet_address, '' as invoice, '' as invoice_date, '' as total_loss_all_item, p.id as product_id, p.name as product_name,  
                        case 
                         when p.product_type = 'cup' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) 
                         when p.product_type = 'bubuk' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk)
                         when p.product_type = 'biang' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang)
                         when p.product_type = 'makanan' then
                          sum((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan)
                         when p.product_type = 'etc' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty) 
                        end as price,  
                              
                         sum(idd.qty) as total_qty, 
                        
                        case 
                         when p.product_type = 'cup' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
                         when p.product_type = 'bubuk' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
                         when p.product_type = 'biang' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
                         when p.product_type = 'makanan' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
                         when p.product_type = 'etc' then
                          sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty)
                        end as total_loss_item 
                        
                          from titemadjustment id
                            join titemadjustmentdtl idd on id.ID=idd.DocID
                            join product p on idd.ItemID=p.id
                            join outlet o on id.WarehouseID=o.id
                            join reg_districts rd on o.id_district=rd.id
                            left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                           where id.Doctype ='DI' and o.id='".$outlet."' and id.Void = 0 and
                            CASE 
                              WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                              WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                            END
                          group by p.id, o.id, id.ID  
                    "; 

           $recordset =  $this->m_model->execSQL($query)->result_array();
           $rs = $this->buildTree($recordset, 'parent_id', 'id');  
           //$rs = $this->getDetail($recordset); 

           $head = [
             'total_loss_all_item' => $recordset[0]['total_loss_all_item'],
             'details'             => $rs, 
           ];       
      
      if (!empty($rs)){  
          $result = [
             'status'  => true,
             'message' => 'data ditemukan',
             'data'    => $head,
          ]; 
          
      }else{
          $result = [
             'status'  => false,
             'message' => 'data tidak ditemukan',
             'data'    => [],
          ];
      }

        // var_dump($query);
         $this->response($result, REST_Controller::HTTP_OK);
    }      
    
    function payable_get(){
        $outlet = $this->input->get('outlet');

        $query = "/*-- Outlet Purchase Order --*/ 
                SELECT 
                    opo.id as id_po, opo.purchase_invoice as invoice, opo.purchase_date as date, pm.payment_method, opo.payment_amount_plus_tax as payment_amount,      
                        (select 
                          sum(payment_amount_plus_tax)
                            
                          FROM outlet_purchase_order opo
                           JOIN outlet_purchase_order_log opol on opol.id=opo.id
                           JOIN outlet o on opo.outlet_id=o.id
                           left join actor aopolf on opol.payment_verificator_id=aopolf.id
                          where 
                           o.id = '$outlet' and opo.doctype = 'PO' and ifnull(opol.pending_act,0) != 6 and ifnull(aopolf.step,0) = 0               
                        ) as total_payment_amount

                      FROM outlet_purchase_order opo
                       JOIN outlet_purchase_order_log opol on opol.id=opo.id
                       JOIN outlet o on opo.outlet_id=o.id
                       join payment_method pm on opo.payment_method_id=pm.id
                       left join actor aopolf on opol.payment_verificator_id=aopolf.id
                    where 
                        o.id = '$outlet' and opo.doctype = 'PO' and ifnull(opol.pending_act,0) != 6 and ifnull(aopolf.step,0) = 0     
                ORDER by opo.purchase_date DESC";

        $rs =  $this->m_model->execSQL($query)->result_array();
        
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status'   => false,
             'message'  => 'data tidak ditemukan',
             'data'     => [],
          ];
      }
        
        $this->response($result, REST_Controller::HTTP_OK);      
    } 

    function incoming_get()
    {
        $case  = $this->input->get('case');
        $outlet  = $this->input->get('outlet');
        $shipment = $this->input->get('shipment');
        $user_cashier_id  = $this->input->get('user_cashier_id');
        $product = $this->input->get('product');
        $product_category = $this->input->get('product_category');
        $firstDate = $this->input->get('firstdate').' 00:00:00';
        $lastDate = $this->input->get('lastdate').' 23:59:59';

        $difference  = date_diff(date_create($firstDate), date_create($lastDate));
        
        $status = false;
        if ( $difference->days <= 30 && $firstDate != '' && $lastDate != '') {
           $status = true;
        }else{
           $status = false;
        }

    if ($status == true) {     
      switch ($case) {
 
          case "pendapatan":
          default:        

              $query = "/*-- pendapatan --*/

                    SELECT 
                        tto.shipment, tto.invoice_num as invoice, tto.transaction_date as date, tto.payment_amount_plus_tax as payment_amount,      
                            (select 
                              sum(payment_amount_plus_tax)
                                
                              FROM tenant_transaction_order tto
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                              where 
                             CASE 
                                 WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                 WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                             END
                             AND  
                               tto.is_refound = 0 AND
                               o.id = '$outlet' AND
                               CASE 
                                  WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                  WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                               END
                               AND
                               CASE 
                                  WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                  WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                               END      
                            ) as total_payment_amount

                          FROM tenant_transaction_order tto
                           join cash_reg cr on tto.cash_register_id=cr.id
                           JOIN outlet o on cr.outlet_id=o.id
                         where 
                          CASE 
                             WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                             WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                          END
                          AND  
                           tto.is_refound = 0 AND
                           o.id = '$outlet' AND
                           CASE 
                              WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                              WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                           END
                           AND
                           CASE 
                              WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                              WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                           END 
                    ORDER by tto.transaction_date DESC";

              $rs =  $this->m_model->execSQL($query)->result_array();        

          break;
          case "pendapatan_group":
          
              $query = "/*-- pendapatan group --*/
                            SELECT
                               o.id as outlet_id, o.outlet_address, pmm.payment_name, count(tto.id) as total_transaction, sum(tto.payment_amount_plus_tax) as total_payment_amount
                                
                              FROM tenant_transaction_order tto
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                               JOIN payment_method_mitra pmm on tto.payment_method=pmm.id
                              where 
                             CASE 
                                 WHEN '$firstDate' != '' and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                 WHEN '$firstDate' = '' and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                             END
                             AND  
                               tto.is_refound = 0 AND
                               o.id in (".$outlet.") AND
                               CASE 
                                  WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                  WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                               END
                               AND
                               CASE 
                                  WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                  WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                               END 
                            group by o.id, o.outlet_address, tto.payment_method";

              $rs =  $this->m_model->execSQL($query)->result_array();        

          break;
          case "pendapatan_detail": 

              // $query0 = "truncate table tenant_transaction_order_clonning";
              // $query00 = "truncate table tenant_transaction_item_clonning";
                      
              // $query000 = "insert into tenant_transaction_order_clonning 
              //               select tto.* from tenant_transaction_order tto
              //                where  
              //                 CASE 
              //                   WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
              //                   WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
              //                 END
              //                AND 
              //                 tto.outlet_id in (".$outlet.")";
                                
              // $query0000 = "insert into tenant_transaction_item_clonning  
              //                select tti.* from tenant_transaction_item tti
              //                join tenant_transaction_order_clonning tto on tti.id=tto.id
              //                 where  
              //                  CASE 
              //                    WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
              //                    WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
              //                  END
              //                 AND 
              //                  tto.outlet_id in (".$outlet.")";

              // $rs0 =  $this->m_model->execSQL($query0);
              // $rs00 =  $this->m_model->execSQL($query00);
              // $rs000 =  $this->m_model->execSQL($query000);
              // $rs0000 =  $this->m_model->execSQL($query0000);
              
              $query = "/*-- pendapatan detail --*/ 
                      
                     SELECT outlet_id, outlet_address, (sum(total_payment_amount) + sum(total_discount) + sum(total_discount_item)) as total_payment_amount, sum(total_qty) as total_qty, sum(total_transaction) as total_transaction, sum(total_transaction_refund) as total_transaction_refund, (sum(total_discount) + sum(total_discount_item)) as total_discount, sum(total_payment_amount) as total_payment_amount_include_discount, sum(total_payment_amount_online) as total_payment_amount_online_include_discount, sum(total_payment_amount_offline) as total_payment_amount_offline_include_discount, sum(fee_online_order) as fee_online_order, sum(total_discount_item) as total_discount_item, sum(total_loss_all_item_do) as total_loss_all_item_do, sum(total_loss_all_item_di) as total_loss_all_item_di   

                        FROM (
                                  select
                                    o.id as outlet_id, o.outlet_address, sum(tto.payment_amount_plus_tax) as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                  group by o.id, o.outlet_address

                              UNION ALL
                                   
                                   select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, sum(tti.quantity) as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di 
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     JOIN tenant_transaction_item_clonning tti on tto.id = tti.id 
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                     join product p on tti.product_id=p.id
                                     join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END 
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END  
                                   group by o.id, o.outlet_address

                              UNION ALL
                                   
                                   select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, count(tto.id) as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                   group by o.id, o.outlet_address

                              UNION ALL
                                   
                                   select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, sum(tto.payment_amount_plus_tax) as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 1 AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                  group by o.id, o.outlet_address

                              UNION ALL
                                   
                                   select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, sum(tto.discount_amount) as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END 
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END           
                                   group by o.id, o.outlet_address

                             UNION ALL
                                   
                                   select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, sum(tax_amount_online + fee_courier_online) as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di  
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END 
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                   group by o.id, o.outlet_address

                            UNION ALL
                                  
                                  /*online*/
                                select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, sum(tto.payment_amount_plus_tax) as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     tto.shipment != 'take_away' AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                  group by o.id, o.outlet_address

                            UNION ALL
                                  
                                  /*offline*/
                                select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, sum(tto.payment_amount_plus_tax) as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     tto.shipment = 'take_away' AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                  group by o.id, o.outlet_address 

                            UNION ALL
                                  
                                  /*online*/
                                select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, sum(tto.discount_amount) as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     tto.shipment != 'take_away' AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                  group by o.id, o.outlet_address

                            UNION ALL
                                  
                                  /*offline*/
                                select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, sum(tto.discount_amount) as total_discount_offline, 0 as total_discount_item, 0 as total_loss_all_item_do, 0 as total_loss_all_item_di     
                                      
                                    FROM tenant_transaction_order_clonning tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     tto.shipment = 'take_away' AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                  group by o.id, o.outlet_address

                            UNION ALL
                                  
                                select
                                    o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 
                                    
                                    case
                                     when tto.shipment = 'take_away' then
                                       sum(((ifnull(vpcpa.up_sell_price,0) + p.sell_price) - tti.price) * tti.quantity)
                                     when tto.shipment != 'take_away' then
                                       sum(((ifnull(vpcpa.up_sell_price_online,0) + p.sell_price_online) - tti.price) * tti.quantity)
                                    end as  total_discount_item,      
                                    
                                    0 as total_loss_all_item_do, 0 as total_loss_all_item_di
                                    

                                    FROM tenant_transaction_order_clonning tto
                                     JOIN tenant_transaction_item_clonning tti on tto.id = tti.id 
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                     join product p on tti.product_id=p.id
                                     join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                    join reg_districts rd on o.id_district=rd.id
                                    left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                                    
                                    where 
                                   CASE 
                                       WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                       WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                   END
                                   AND  
                                     tto.is_refound = 0 AND
                                     tti.discount_percent > 0 AND
                                     o.id in (".$outlet.") AND
                                     CASE 
                                        WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                        WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                                     END
                                     AND
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                  group by o.id, o.outlet_address, tti.discount_percent  

                          UNION ALL
                              
                              /*DO*/
                              select o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item, 

                                case 
                                 when p.product_type = 'cup' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
                                 when p.product_type = 'bubuk' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
                                 when p.product_type = 'biang' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
                                 when p.product_type = 'makanan' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
                                 when p.product_type = 'etc' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty)   
                                end as total_loss_all_item_do,

                                0 as total_loss_all_item_di    
                                
                                from titemadjustment id
                                  join titemadjustmentdtl idd on id.ID=idd.DocID
                                  join product p on idd.ItemID=p.id
                                  join outlet o on id.WarehouseID=o.id
                                  join reg_districts rd on o.id_district=rd.id
                                  left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                                 where id.Doctype ='DO' and o.id in (".$outlet.") and id.Void = 0 and
                                 CASE 
                                    WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                                    WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                 END
                                group by p.id, o.id, id.ID

                          UNION ALL

                              /*DI*/
                              select o.id as outlet_id, o.outlet_address, 0 as total_payment_amount, 0 as total_qty, 0 as total_transaction, 0 as total_transaction_refund, 0 as total_discount, 0 as fee_online_order, 0 as total_payment_amount_online, 0 as total_payment_amount_offline, 0 as total_discount_online, 0 as total_discount_offline, 0 as total_discount_item,
                                
                                0 as total_loss_all_item_do,

                                case 
                                 when p.product_type = 'cup' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty) 
                                 when p.product_type = 'bubuk' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty)
                                 when p.product_type = 'biang' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty)
                                 when p.product_type = 'makanan' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty)
                                 when p.product_type = 'etc' then
                                  sum(((ifnull(vpcpa.up_price,0) + p.price) ) * idd.qty)  
                                end as total_loss_all_item_di    
                                
                                from titemadjustment id
                                  join titemadjustmentdtl idd on id.ID=idd.DocID
                                  join product p on idd.ItemID=p.id
                                  join outlet o on id.WarehouseID=o.id
                                  join reg_districts rd on o.id_district=rd.id
                                  left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                                 where id.Doctype ='DI' and o.id in (".$outlet.") and id.Void = 0 and
                                 CASE 
                                    WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                                    WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                 END
                                group by p.id, o.id, id.ID                  

                     ) as z
                    group by z.outlet_id, z.outlet_address";

              $query2 = "/*-- pendapatan detail 2--*/
                            SELECT
                               o.id as outlet_id, o.outlet_address, pmm.payment_name, count(tto.id) as total_transaction, sum(tto.payment_amount_plus_tax) as total_payment_amount
                                
                              FROM tenant_transaction_order tto
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                               JOIN payment_method_mitra pmm on tto.payment_method=pmm.id
                              where 
                             CASE 
                                 WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                 WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                             END
                             AND  
                               tto.is_refound = 0 AND
                               o.id in (".$outlet.") AND
                               CASE 
                                  WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                  WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                               END
                               AND
                               CASE 
                                  WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                  WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                               END 
                            group by o.id, o.outlet_address, tto.payment_method";

            if (strpos($outlet,",") == true) {
                $rs1 =  $this->m_model->execSQL($query)->result_array();
                $rs2 =  $this->m_model->execSQL($query2)->result_array();
              
                //=================================Array Parent Child Tanpa Field Yang Sama=======================================//
                if (!empty($rs1)){
                  $output = [];
                  foreach($rs1 as $l){
                      $temp = [];
                      foreach($rs2 as $ll){
                          if($ll['outlet_id']==$l['outlet_id']){
                              $temp[] = $ll; 
                          }
                      }
                      $l['childrens'] = $temp;
                      $output[] = $l;
                  }
                  
                  $rs = $output; 
                } 
                //================================Array Parent Child Tanpa Field Yang Sama========================================// 
          
          }else{
                $rs1 =  $this->m_model->execSQL($query)->row();
                $rs2 =  $this->m_model->execSQL($query2)->result_array();
                
                //=================================Array Parent Child Tanpa Field Yang Sama=======================================//
                if (!empty($rs1)){
                  $temp = [];
                  foreach($rs2 as $ll){
                      if($ll['outlet_id']==$rs1->outlet_id){
                          $temp[] = $ll; 
                      }
                  }

                  $l = [
                      "outlet_id"                                     => $rs1->outlet_id,
                      "outlet_address"                                => $rs1->outlet_address,
                      "total_payment_amount"                          => $rs1->total_payment_amount,
                      "total_qty"                                     => $rs1->total_qty,
                      "total_transaction"                             => $rs1->total_transaction,
                      "total_transaction_refund"                      => $rs1->total_transaction_refund,
                      "total_discount"                                => $rs1->total_discount,
                      "total_payment_amount_include_discount"         => $rs1->total_payment_amount_include_discount,
                      "total_payment_amount_online_include_discount"  => $rs1->total_payment_amount_online_include_discount,
                      "total_payment_amount_offline_include_discount" => $rs1->total_payment_amount_offline_include_discount,
                      "fee_online_order"                              => $rs1->fee_online_order,
                      "total_discount_item"                           => $rs1->total_discount_item,
                      "total_loss_all_item_do"                        => $rs1->total_loss_all_item_do,
                      "total_loss_all_item_di"                        => $rs1->total_loss_all_item_di,  
                      'childrens'                                     => $temp,
                  ];

                  $output = $l;
                  
                  $rs = $output; 
                } 
                //================================Array Parent Child Tanpa Field Yang Sama========================================// 
          }     

          break;                
          case "product":
              
              $query = "SELECT p.id as product_id, p.product_category as product_category_id, 
                        concat(p.name,' ',tti.case_discount,' ', case when tti.discount_percent = 0 then ' ' else concat(tti.discount_percent,'%') end) as product_name, 
                        tti.case_discount, tti.discount_percent,
                        sum(tti.quantity) total_qty_sold, sum(case
                                                               when tti.bundling_qty = 0 then (tti.price * tti.quantity)
                                                               when tti.bundling_qty > 0 then (tti.price * tti.bundling_qty)
                                                              end) as total_payment_amount
                        
                        FROM tenant_transaction_order tto
                         join tenant_transaction_item tti on tto.id=tti.id
                         join cash_reg cr on tto.cash_register_id=cr.id
                         JOIN outlet o on cr.outlet_id=o.id
                         join product p on tti.product_id=p.id
                         join product_category pc on p.product_category=pc.id and pc.non_stock=0 /*and pc.product_category_name not like '%Cup%'*/
                        where 
                         CASE 
                             WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                             WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                         END
                         AND    
                         tto.is_refound = 0 AND
                         o.id = '$outlet' AND
                        CASE 
                             WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                             WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                        END
                        AND
                         CASE 
                            WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                            WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                         END 
                        AND    
                        CASE 
                         WHEN '$product' != '' and '$product_category' = '' THEN p.id = '$product'
                         WHEN '$product' = '' and '$product_category' != '' THEN p.product_category = '$product_category'
                         WHEN '$product' = '' and '$product_category' = '' THEN p.id=p.id and p.product_category=p.product_category
                         WHEN '$product' != '' and '$product_category' != '' THEN p.id = '$product' and p.product_category = '$product_category'
                        END
                         group by p.id, p.product_category, p.name, tti.case_discount, tti.discount_percent
                         order by tti.index";
              
              $rs =  $this->m_model->execSQL($query)->result_array(); 
          
          break;
          case "category":

              $query = "SELECT p.product_category as product_category_id, pc.product_category_name,   
                        sum(tti.quantity) total_qty_sold, sum(case
                                                               when tti.bundling_qty = 0 then (tti.price * tti.quantity)
                                                               when tti.bundling_qty > 0 then (tti.price * tti.bundling_qty)
                                                              end) as total_payment_amount
                        
                        FROM tenant_transaction_order tto
                         join tenant_transaction_item tti on tto.id=tti.id
                         join cash_reg cr on tto.cash_register_id=cr.id
                         JOIN outlet o on cr.outlet_id=o.id
                         join product p on tti.product_id=p.id
                         join product_category pc on p.product_category=pc.id and pc.non_stock=0 /*and pc.product_category_name not like '%Cup%'*/
                        where 
                         STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW() and
                         tto.is_refound = 0 AND
                         o.id = '$outlet' AND
                        CASE 
                             WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                             WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                        END
                        AND
                         CASE 
                            WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                            WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                         END 
                        AND 
                        CASE 
                         WHEN '$product' != '' and '$product_category' = '' THEN p.id = '$product'
                         WHEN '$product' = '' and '$product_category' != '' THEN p.product_category = '$product_category'
                         WHEN '$product' = '' and '$product_category' = '' THEN p.id=p.id and p.product_category=p.product_category
                         WHEN '$product' != '' and '$product_category' != '' THEN p.id = '$product' and p.product_category = '$product_category'
                        END
                         group by p.product_category, pc.product_category_name";
              
              $rs =  $this->m_model->execSQL($query)->result_array(); 

          break;
          case "grafik":

              $query = "SELECT *
                          FROM (

                                    SELECT DAYNAME(NOW() - INTERVAL 6 DAY) as day_name,
                                        
                                      sum(tto.payment_amount_plus_tax) total_payment_amount
                                    
                                    FROM tenant_transaction_order tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                     CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                     AND
                                     DATE(tto.transaction_date) = (DATE(NOW() - INTERVAL 6 DAY)) AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet' 
                                     group by DAYNAME(NOW() - INTERVAL 6 DAY)

                              UNION ALL

                                    SELECT DAYNAME(NOW() - INTERVAL 5 DAY) as day_name,
                                        
                                      sum(tto.payment_amount_plus_tax) total_payment_amount
                                    
                                    FROM tenant_transaction_order tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where 
                                    CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                     AND
                                     DATE(tto.transaction_date) = (DATE(NOW() - INTERVAL 5 DAY)) AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet' 
                                     group by DAYNAME(NOW() - INTERVAL 5 DAY)


                              UNION ALL

                                    SELECT DAYNAME(NOW() - INTERVAL 4 DAY) as day_name,
                                        
                                      sum(tto.payment_amount_plus_tax) total_payment_amount
                                    
                                    FROM tenant_transaction_order tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where
                                    CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                     AND 
                                     DATE(tto.transaction_date) = (DATE(NOW() - INTERVAL 4 DAY)) AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet' 
                                     group by DAYNAME(NOW() - INTERVAL 4 DAY)


                              UNION ALL

                                    SELECT DAYNAME(NOW() - INTERVAL 3 DAY) as day_name,
                                        
                                      sum(tto.payment_amount_plus_tax) total_payment_amount
                                    
                                    FROM tenant_transaction_order tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where
                                    CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                     AND 
                                     DATE(tto.transaction_date) = (DATE(NOW() - INTERVAL 3 DAY)) AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet' 
                                     group by DAYNAME(NOW() - INTERVAL 3 DAY)
                                     

                              UNION ALL

                                    SELECT DAYNAME(NOW() - INTERVAL 2 DAY) as day_name,
                                        
                                      sum(tto.payment_amount_plus_tax) total_payment_amount
                                    
                                    FROM tenant_transaction_order tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where
                                    CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                     AND 
                                     DATE(tto.transaction_date) = (DATE(NOW() - INTERVAL 2 DAY)) AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet' 
                                     group by DAYNAME(NOW() - INTERVAL 2 DAY)

                              UNION ALL

                                    SELECT DAYNAME(NOW() - INTERVAL 1 DAY) as day_name,
                                        
                                      sum(tto.payment_amount_plus_tax) total_payment_amount
                                    
                                    FROM tenant_transaction_order tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where
                                    CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                     AND 
                                     DATE(tto.transaction_date) = (DATE(NOW() - INTERVAL 1 DAY)) AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet' 
                                     group by DAYNAME(NOW() - INTERVAL 1 DAY) 

                            UNION ALL

                                    SELECT DAYNAME(NOW()) as day_name,
                                        
                                      sum(tto.payment_amount_plus_tax) total_payment_amount
                                    
                                    FROM tenant_transaction_order tto
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                    where
                                    CASE 
                                        WHEN '$shipment' != '' or '$shipment' != null THEN tto.shipment = '$shipment'
                                        WHEN '$shipment' = '' or '$shipment' = null THEN tto.shipment = tto.shipment
                                     END 
                                     AND 
                                     DATE(tto.transaction_date) = (DATE(NOW())) AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet' 
                                     group by DAYNAME(NOW())          

                          ) as y
                         ";

              //var_dump($query);
              $rs['items'] =  $this->m_model->execSQL($query)->result_array();
              
              $total_payment_amount_all = 0;
              
              foreach($rs['items'] as $list) {
                   $total_payment_amount_all += ($list['total_payment_amount']);
              }

              $rs['total_payment_amount_all'] = $total_payment_amount_all;    
               
          break;
      }
    }
      
      if (!empty($rs)){  
          $result = [
             'status'   => true,
             'message'  => 'data ditemukan',
             'data'     => $rs,
          ]; 
          
      }else{
          $result = [
             'status'   => false,
             'message'  => 'data tidak ditemukan',
             'data'     => [],
          ];
      }
        
        $this->response($result, REST_Controller::HTTP_OK);      
    }

    function export_excel_get()
    {
        $case = $this->input->get('case');
        $outlet = $this->input->get('outlet');
        $user_cashier_id = $this->input->get('user_cashier_id');
        $product = $this->input->get('product');
        $product_category = $this->input->get('product_category');
        $firstDate = $this->input->get('firstdate').' 00:00:00';
        $lastDate = $this->input->get('lastdate').' 23:59:59';
      
        switch ($case) {
          case "pendapatan":
            $query = "SELECT tto.transaction_date, o.id as outlet_id, tto.id as so_id, tto.invoice_num, tto.payment_amount_plus_tax as payment_amount, pmm.payment_method, u.first_name, u.lastname
                       FROM tenant_transaction_order tto
                       join payment_method_mitra pmm on tto.payment_method = pmm.id
                       join cash_reg cr on cr.id= tto.cash_register_id
                       join outlet o on cr.outlet_id=o.id
                       join user u on cr.open_by = u.id
                       join user_role ur on u.role = ur.id
                      where
                       tto.is_refound = 0 AND 
                       CASE 
                           WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                           WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                       END 
                        AND   
                        cr.outlet_id = '".$outlet."' and
                        CASE 
                             WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                             WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                        END";
            
            $data['data'] =  $this->m_model->execSQL($query)->result_array();
            
            $this->load->view('api_report/report/v_excel_so', $data);            
                 
          break;
          case "product":
            $query .= "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as ";
            $query .= "SELECT * 
                       FROM ( 
                               SELECT CASE 
                                   WHEN '$firstDate' != '' then '$firstDate'
                                   WHEN '$firstDate' = '' then DATE(NOW())
                               END as start_date, 
                               CASE 
                                   WHEN '$lastDate' != '' then '$lastDate'
                                   WHEN '$lastDate' = '' then DATE(NOW())
                               END as end_date,

                          '$outlet' as outlet_id, ItemCode as product_id, ItemName as product_name, Credit as sold, ifnull(sum(Beginning+Debit-Credit),0) as balance
                                FROM (
                                   
                                select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (
                                    
                                  /*-------------------------------------------------------------------------------------------*/
                                  /*---SALDO AWAL------------------------------------------------------------------------------*/
                                  /*-------------------------------------------------------------------------------------------*/

                                  /*-- DO/DI (-/+) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                        sum(case when id.DocType = 'DI' then idd.Qty when id.DocType = 'DO' then (idd.Qty * -1) else 0 end) as Beginning,
                                         0 as Debit,
                                         0 as Credit
                                    from 
                                     titemadjustment id
                                      join titemadjustmentdtl idd on idd.DocID = id.ID 
                                      join product p on idd.ItemID=p.id
                                      join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                      join outlet o on o.id=id.WarehouseID
                                    where 
                                       id.Void = 0 AND
                                       CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') < '$firstDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') < NOW()
                                       END
                                       AND  
                                       o.id = '$outlet'
                                    group by p.id, o.id
                                        
                
                                UNION ALL

                                  /*-- Item Transfer In Out (+/-) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                       sum(itd.QtyBase * itd.BaseStock) as Beginning,
                                         0 as Debit,
                                         0 as Credit
                                  from 
                                   titemtransferoutletdtl itd
                                    join titemtransferoutlet it on itd.DocID = it.ID
                                    join product p on itd.ItemID=p.id
                                    JOIN outlet o on itd.WarehouseID=o.id
                                    join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                  where 
                                     it.Void = 0 AND
                                     CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(it.Date, '%Y-%m-%d') < '$firstDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') < NOW()
                                     END
                                     AND
                                     o.id = '$outlet'
                                    group by p.id, o.id


                                UNION ALL

                                  /*-- MAO (+) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                         sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                           when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                           when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                           when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                           else 0 end) 
                                           as Beginning, 
                                         0 as Debit,
                                         0 as Credit
                                    from 
                                     mitra_admission_order mao
                                      join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                      join product p on maoip.product_id=p.id
                                      join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                      join outlet o on o.id_mao=mao.id
                                      join user u on mao.id_user=u.id
                                    where 
                                       /*REVIEW YA..*/
                                       mao.submission_accepted = 1 AND
                                       CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d') < '$firstDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') < NOW()
                                       END
                                       AND   
                                       o.id = '$outlet'
                                    group by p.id, o.id

                                 UNION ALL

                                  /*-- Item PO (+) */   
                                  /*-- Outlet Purchase Order (+) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                       sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                         when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                         when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                         when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                         else 0 end) 
                                         as Beginning, 
                                       0 as Debit,
                                       0 as Credit

                                  from
                                    outlet_purchase_order_item opoi
                                     join product p on opoi.product_id=p.id
                                     join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                     join outlet_purchase_order opo on opoi.po_id=opo.id
                                     join outlet_purchase_order_log opol on opol.id=opo.id
                                     JOIN actor aopol on opol.po_verificator_id=aopol.id
                                     JOIN outlet o on opo.outlet_id=o.id
                                   where 
                                     (opo.doctype = 'PO' AND opo.reff_id = 0) AND
                                     ifnull(opol.po_verificator_id,0) != 0 AND
                                     aopol.step = 1 AND ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                                     CASE 
                                      WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d') < '$firstDate'
                                      WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') < NOW()
                                     END
                                     AND   
                                     o.id = '$outlet'
                                     group by p.id, o.id
                       
                                UNION ALL 

                                  /*-- Item SO/JUAL (-) */   
                                  /*-- Outlet Tenant (-) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                       sum(tti.quantity * -1) as Beginning,
                                       0 as Debit,
                                       0 as Credit

                                  from
                                     tenant_transaction_item tti
                                     join product p on tti.product_id=p.id
                                     join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                     join tenant_transaction_order tto on tti.id=tto.id
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                   where 
                                     /*SUDAH ADA FILTER VOID TRANSAKSI*/  
                                     CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') < '$firstDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') < NOW()
                                     END
                                      AND 
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet'
                                     group by p.id, o.id   
                                
                                 UNION ALL
                                  
                                  /*---------------------------------------------------------------------------------------*/ 
                                  /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                                  /*---------------------------------------------------------------------------------------*/
                              
                                /*-- DO/DI (-/+) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                       0 as Beginning,
                                      sum(case when id.DocType = 'DI' then idd.Qty else 0 end) as Debit,
                                      sum(case when id.DocType = 'DO' then idd.Qty else 0 end) as Credit

                                  from 
                                   titemadjustment id
                                    join titemadjustmentdtl idd on idd.DocID = id.ID 
                                    join product p on idd.ItemID=p.id
                                    join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                    join outlet o on o.id=id.WarehouseID
                                  where 
                                     id.Void = 0 AND
                                     CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= '$lastDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                     AND     
                                     o.id = '$outlet'
                                  group by p.id, o.id

                              UNION ALL 

                                  /*-- Item Transfer In/Out (+/-) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                       0 as Beginning, 
                                       sum(case when itd.BaseStock = 1  then itd.QtyBase else 0 end) as Debit, 
                                       sum(case when itd.BaseStock = -1 then itd.QtyBase else 0 end) as Credit
                                  from 
                                   titemtransferoutletdtl itd
                                    join titemtransferoutlet it on itd.DocID = it.ID
                                    join product p on itd.ItemID=p.id
                                    JOIN outlet o on itd.WarehouseID=o.id
                                    join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                  where 
                                     it.Void = 0 AND
                                     CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(it.Date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(it.Date, '%Y-%m-%d') <= '$lastDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                     AND
                                     o.id = '$outlet'
                                    group by p.id, o.id

                              UNION ALL

                                  /*-- MAO (+) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                         0 as Beginning,
                                         sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                           when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                           when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                           when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                           else 0 end) 
                                           as Debit,  
                                         0 as Credit
                                    from 
                                     mitra_admission_order mao
                                      join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                      join product p on maoip.product_id=p.id
                                      join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                      join outlet o on o.id_mao=mao.id
                                      join user u on mao.id_user=u.id
                                    where 
                                       /*REVIEW YA..*/
                                       mao.submission_accepted = 1 AND
                                       CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d') <= '$lastDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                       END
                                       AND     
                                       o.id = '$outlet'
                                    group by p.id, o.id

                                 UNION ALL

                                  /*-- Item PO (+) */   
                                  /*-- Outlet Purchase Order (+) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                       0 as Beginning,
                                       sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                         when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                         when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                         when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                         else 0 end) 
                                         as Debit, 
                                       0 as Credit

                                  from
                                    outlet_purchase_order_item opoi
                                     join product p on opoi.product_id=p.id
                                     join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                     join outlet_purchase_order opo on opoi.po_id=opo.id
                                     join outlet_purchase_order_log opol on opol.id=opo.id
                                     JOIN actor aopol on opol.po_verificator_id=aopol.id
                                     JOIN outlet o on opo.outlet_id=o.id
                                   where 
                                     (opo.doctype = 'PO' AND opo.reff_id = 0) AND
                                     ifnull(opol.po_verificator_id,0) != 0 AND
                                     aopol.step = 1 AND ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                                     CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(opol.po_received_date, '%Y-%m-%d') <= '$lastDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                     AND    
                                     o.id = '$outlet'
                                     group by p.id, o.id
                       
                                 UNION ALL 

                                  /*-- Item SO/JUAL (-) */   
                                  /*-- Outlet Tenant (-) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_unit as Unit,
                                       0 as Beginning,
                                       0 as Debit,
                                       sum(tti.quantity) as Credit

                                  from
                                     tenant_transaction_item tti
                                     join product p on tti.product_id=p.id
                                     join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                     join tenant_transaction_order tto on tti.id=tto.id
                                     join cash_reg cr on tto.cash_register_id=cr.id
                                     JOIN outlet o on cr.outlet_id=o.id
                                   where 
                                     /*SUDAH ADA FILTER VOID TRANSAKSI*/  
                                     CASE 
                                         WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                         WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                      AND
                                     tto.is_refound = 0 AND
                                     o.id = '$outlet'
                                     group by p.id, o.id                                            
                                            
                                ) as x 
                                Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                              ) as y
                              Group by y.ItemCode, y.ItemName
                            ) as z";

            $this->m_model->execSQL($query);

            $query1 = "SELECT t.start_date, t.end_date, t.outlet_id, y.first_name, y.product_id, y.product_category_id, y.product_name, y.total_qty_sold, y.total_payment_amount, t.balance
                        FROM (
                          SELECT p.id as product_id, p.product_category as product_category_id, p.name as product_name, u.first_name, 
                            sum(tti.quantity) total_qty_sold, sum(case
                                                               when tti.bundling_qty = 0 then (tti.price * tti.quantity)
                                                               when tti.bundling_qty > 0 then (tti.price * tti.bundling_qty)
                                                              end) as total_payment_amount
                            FROM tenant_transaction_order tto
                             join tenant_transaction_item tti on tto.id=tti.id
                             join cash_reg cr on tto.cash_register_id=cr.id
                             JOIN outlet o on cr.outlet_id=o.id
                             join product p on tti.product_id=p.id
                             join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                             join user u on cr.open_by=u.id
                            where 
                             CASE 
                                 WHEN '$firstDate' != ''and '$lastDate' != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= '$lastDate'
                                 WHEN '$firstDate' = ''and '$lastDate' = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                             END
                             AND    
                             tto.is_refound = 0 AND
                             o.id = '$outlet' AND
                            CASE 
                                 WHEN '$user_cashier_id' != '' or '$user_cashier_id' != null THEN cr.open_by = '$user_cashier_id'
                                 WHEN '$user_cashier_id' = '' or '$user_cashier_id' = null THEN cr.open_by = cr.open_by
                            END
                            AND    
                            CASE 
                             WHEN '$product' != '' and '$product_category' = '' THEN p.id = '$product'
                             WHEN '$product' = '' and '$product_category' != '' THEN p.product_category = '$product_category'
                             WHEN '$product' = '' and '$product_category' = '' THEN p.id=p.id and p.product_category=p.product_category
                             WHEN '$product' != '' and '$product_category' != '' THEN p.id = '$product' and p.product_category = '$product_category'
                            END
                          group by p.id, p.product_category, p.name, u.first_name
                        ) as y
                        left join Temp t on t.product_id = y.product_id";
                 
            //$query2 = "SELECT * FROM Temp";                      
            
            //$rs =  $this->m_model->execSQL($query2)->result_array();
            //var_dump($rs);

            $data['data'] =  $this->m_model->execSQL($query1)->result_array();
            
            $this->load->view('api_report/report/v_excel_product', $data);
            
            $sql5 = "DROP TABLE Temp";
            $this->m_model->execSQL($sql5);
      
          break;
          case "product_ledger":

            $sql1 = "/*-- BEGINNING BALANCE */
                          SET @Balance =
                           IFNULL((
                              select sum(Total) from (

                                /*-- DO/DI (-/+) */ 
                                  select 
                                      sum(case when id.DocType = 'DI' then idd.Qty when id.DocType = 'DO' then (idd.Qty * -1) else 0 end) as Total

                                  from 
                                   titemadjustment id
                                    join titemadjustmentdtl idd on idd.DocID = id.ID 
                                    join product p on idd.ItemID=p.id
                                    join outlet o on o.id=id.WarehouseID
                                  where 
                                     id.Void = 0 AND
                                     STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                     o.id = '$outlet' AND
                                     idd.ItemID = '$product'
                                  group by p.id, o.id
                                      
                              UNION ALL

                                  /*-- Item Transfer In Out (+/-) */ 
                                  select
                                       sum(itd.QtyBase * itd.BaseStock) as Total
                                  from 
                                   titemtransferoutletdtl itd
                                    join titemtransferoutlet it on itd.DocID = it.ID
                                    join product p on itd.ItemID=p.id
                                    JOIN outlet o on itd.WarehouseID=o.id
                                  where 
                                     it.Void = 0 AND
                                     STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                     o.id = '$outlet' AND
                                     p.id = '$product'
                                  group by p.id, o.id

                              UNION ALL

                                /*-- MAO (+) */ 
                                select 
                                  sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                   when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                   when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                   when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                   else 0 end) 
                                   as Total 

                                from 
                                 mitra_admission_order mao
                                  join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                  join product p on maoip.product_id=p.id
                                  join outlet o on o.id_mao=mao.id
                                  join user u on mao.id_user=u.id
                                where 
                                   /*REVIEW YA..*/
                                   mao.submission_accepted = 1 AND
                                   STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                   o.id = '$outlet' AND
                                   maoip.product_id = '$product'
                                   
                             UNION ALL

                                /*-- Item Purchase Order (+) */
                                select 
                                  sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                   when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                   when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                   when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                   else 0 end) 
                                   as Total
                                from  
                                   outlet_purchase_order_item opoi
                                   join outlet_purchase_order opo on opoi.po_id=opo.id
                                   join outlet_purchase_order_log opol on opol.id=opo.id
                                   join payment_method pm on pm.id = opo.payment_method_id
                                   JOIN actor aopol on opol.po_verificator_id=aopol.id
                                   join product p on opoi.product_id=p.id
                                   JOIN outlet o on opo.outlet_id=o.id
                                where 
                                   (opo.doctype = 'PO' AND opo.reff_id = 0) AND
                                   ifnull(opol.po_verificator_id,0) != 0 AND
                                   aopol.step = 1 AND ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                                   STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                   o.id = '$outlet' AND
                                   opoi.product_id = '$product'

                        
                              UNION ALL

                                 /*-- Item SO/JUAL (-) */   
                                 /*-- Outlet Tenant (-) */ 
                                select
                                     sum(tti.quantity * -1) Total
                                from 
                                   tenant_transaction_item tti
                                   join product p on tti.product_id=p.id
                                   join tenant_transaction_order tto on tti.id=tto.id
                                   join payment_method_mitra pmm on tto.payment_method = pmm.id
                                   join cash_reg cr on tto.cash_register_id=cr.id
                                   JOIN outlet o on cr.outlet_id=o.id
                                where 
                                   /*SUDAH ADA FILTER VOID TRANSAKSI*/
                                   STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                   /*tto.is_refound = 0 AND*/
                                   o.id = '$outlet' AND
                                   tti.product_id = '$product'

                               UNION ALL

                                 /*-- Item SO/JUAL (+) Batal */   
                                 /*-- Outlet Tenant (+) Batal */ 
                                select
                                     sum(tti.quantity * 1) Total
                                from 
                                   tenant_transaction_item tti
                                   join product p on tti.product_id=p.id
                                   join tenant_transaction_order tto on tti.id=tto.id
                                   join payment_method_mitra pmm on tto.payment_method = pmm.id
                                   join cash_reg cr on tto.cash_register_id=cr.id
                                   JOIN outlet o on cr.outlet_id=o.id
                                where 
                                   /*SUDAH ADA FILTER VOID TRANSAKSI*/
                                   STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                   tto.is_refound = 1 AND
                                   o.id = '$outlet' AND
                                   tti.product_id = '$product'  

                              ) as x
                              ),0)";
                              
                          
            $sql2 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as 
                          
                         select  OrderID, Date, Number, product_name, outlet_id, Unit,
                              Debit, 
                              Credit,
                              Balance
                         
                          from (
                                      /*-- BEGINNING BALANCE */
                            select  0 as OrderID, '$firstDate' as Date, 'Stok Awal' as Number, '' as product_name, '$outlet' as outlet_id, '' as Unit, 
                                0 as Debit, 0 as Credit, @Balance as Balance
                            
                          UNION ALL

                            /*-- DI (+) */ 
                            select 
                              1 as OrderID, id.Date, concat(id.Number, ' (Tanggal DI ', DATE_FORMAT(id.Date, '%d/%m/%Y'), ' Mitra ', u.first_name,' ',u.lastname, ')') as Number, p.name as product_name, '$outlet' as outlet_id, p.product_type as Unit,
                                  case when id.DocType = 'DI' then idd.Qty else 0 end as Debit, 
                                  0 as Credit, 0 as Balance
                       
                              from 
                               titemadjustment id
                                join titemadjustmentdtl idd on idd.DocID = id.ID 
                                join product p on idd.ItemID=p.id
                                join outlet o on o.id=id.WarehouseID
                                join mitra m on m.id=o.id_mitra
                                join user u on m.id_user=u.id
                              where 
                                 id.Void = 0 AND
                                 id.DocType = 'DI' AND
                                 STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                 o.id = '$outlet' AND
                                 idd.ItemID = '$product'

                          UNION ALL 

                              /*-- Item Transfer In (+) */ 
                              select 1 as OrderID, itd.Date, concat(itd.Number, ' (Tanggal II ', DATE_FORMAT(itd.Date, '%d/%m/%Y'), ' Mitra ', u.first_name,' ',u.lastname, ')') as Number, p.name as product_name, '$outlet' as outlet_id, p.product_type as Unit,
                                 case when itd.DocType = 'II' then itd.QtyBase else 0 end as Debit, 
                                  0 as Credit, 0 as Balance
          
                              from 
                               titemtransferoutletdtl itd
                                join titemtransferoutlet it on itd.DocID = it.ID
                                join product p on itd.ItemID=p.id
                                JOIN outlet o on itd.WarehouseID=o.id
                                join mitra m on m.id=o.id_mitra
                                join user u on m.id_user=u.id
                              where 
                                 it.Void = 0 AND
                                 it.DocType = 'II' AND
                                 STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                 o.id = '$outlet' AND
                                 p.id = '$product'

                         UNION ALL
                         
                            /*-- MAO (+) */ 
                            select 
                              1 as OrderID, mao.shipping_arrival_date, concat(mao.invoice_number, ' (Tanggal MAO ', DATE_FORMAT(mao.order_date, '%d/%m/%Y'), ' Mitra ', u.first_name,' ',u.lastname, ')') as Number, p.name as product_name, '$outlet' as outlet_id, p.product_type as Unit, 
                                 case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                  when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                  when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                  when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                  else 0 end 
                                 as Debit, 0 as Credit, 0 as Balance
                       
                              from 
                               mitra_admission_order mao
                                join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                join product p on maoip.product_id=p.id
                                join outlet o on o.id_mao=mao.id
                                join user u on mao.id_user=u.id
                              where 
                                 /*REVIEW YA..*/
                                 mao.submission_accepted = 1 AND
                                 STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                 o.id = '$outlet' AND
                                 maoip.product_id = '$product'

                         UNION ALL

                            /*-- Item Purchase Order (+) */
                            select 
                              1 as OrderID, opol.po_received_date, concat(opo.purchase_invoice, ' (Tanggal PO ', DATE_FORMAT(opo.purchase_date, '%d/%m/%Y'),', ', pm.payment_method, ', outlet_id ', opo.outlet_id, ')') as Number, p.name as product_name, '$outlet' as outlet_id, p.product_type as Unit, 
                                 case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                  when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                  when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                  when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                  else 0 end
                                 as Debit, 0 as Credit, 0 as Balance
                            from  
                              outlet_purchase_order_item opoi
                               join outlet_purchase_order opo on opoi.po_id=opo.id
                               join outlet_purchase_order_log opol on opol.id=opo.id
                               join payment_method pm on pm.id = opo.payment_method_id
                               JOIN actor aopol on opol.po_verificator_id=aopol.id
                               join product p on opoi.product_id=p.id
                               JOIN outlet o on opo.outlet_id=o.id
                            where 
                               (opo.doctype = 'PO' AND opo.reff_id = 0) AND
                               ifnull(opol.po_verificator_id,0) != 0 AND
                               aopol.step = 1 AND ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                               STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                               o.id = '$outlet' AND
                               opoi.product_id = '$product'

                          UNION ALL

                            /*-- DO (-) */ 
                            select 
                              1 as OrderID, id.Date, concat(id.Number, ' (Tanggal DO ', DATE_FORMAT(id.Date, '%d/%m/%Y'), ' Mitra ', u.first_name,' ',u.lastname, ')') as Number, p.name as product_name, '$outlet' as outlet_id, p.product_type as Unit,
                                  0 as Debit,
                                  case when id.DocType = 'DO' then idd.Qty else 0 end as Credit, 
                                  0 as Balance
                       
                              from 
                               titemadjustment id
                                join titemadjustmentdtl idd on idd.DocID = id.ID 
                                join product p on idd.ItemID=p.id
                                join outlet o on o.id=id.WarehouseID
                                join mitra m on m.id=o.id_mitra
                                join user u on m.id_user=u.id
                              where 
                                 id.Void = 0 AND
                                 id.DocType = 'DO' AND
                                 STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                 o.id = '$outlet' AND
                                 idd.ItemID = '$product'

                          UNION ALL 

                              /*-- Item Transfer Out (-) */ 
                              select 1 as OrderID, itd.Date, concat(itd.Number, ' (Tanggal IO ', DATE_FORMAT(itd.Date, '%d/%m/%Y'), ' Mitra ', u.first_name,' ',u.lastname, ')') as Number, p.name as product_name, '$outlet' as outlet_id, p.product_type as Unit,
                                 0 as Debit,
                                 case when itd.DocType = 'IO' then itd.QtyBase else 0 end as Credit, 
                                 0 as Balance
          
                              from 
                               titemtransferoutletdtl itd
                                join titemtransferoutlet it on itd.DocID = it.ID
                                join product p on itd.ItemID=p.id
                                JOIN outlet o on itd.WarehouseID=o.id
                                join mitra m on m.id=o.id_mitra
                                join user u on m.id_user=u.id
                              where 
                                 it.Void = 0 AND
                                 it.DocType = 'IO' AND
                                 STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                 o.id = '$outlet' AND
                                 p.id = '$product'

                         UNION ALL

                            /*-- Item SO/JUAL (-) */   
                            /*-- Outlet Tenant (-) */ 
                            select 
                              1 as OrderID, tto.transaction_date, concat(tto.invoice_num, ' (Tanggal SO ', DATE_FORMAT(tto.transaction_date, '%d/%m/%Y'),', ', pmm.payment_method, ', outlet_id ', cr.outlet_id, ')') as Number, p.name as product_name, '$outlet' as outlet_id, 'cup' as Unit, 0 as Debit, tti.quantity as Credit, 0 as Balance
                            from  
                               tenant_transaction_item tti
                               join product p on tti.product_id=p.id
                               join tenant_transaction_order tto on tti.id=tto.id
                               join payment_method_mitra pmm on tto.payment_method = pmm.id
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                            where 
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                               /*tto.is_refound = 0 AND*/
                               o.id = '$outlet' AND
                               tti.product_id = '$product'

                          UNION ALL
                            
                            /*-- Item SO/JUAL (+) Batal */   
                            /*-- Outlet Tenant (+) Batal  */ 
                            select 
                              1 as OrderID, tto.refound_date, concat(tto.invoice_num, ' (Tanggal SO ', DATE_FORMAT(tto.transaction_date, '%d/%m/%Y'),', ', pmm.payment_method, ', outlet_id ', cr.outlet_id, ', Refund / Batal )') as Number, p.name as product_name, '$outlet' as outlet_id, 'cup' as Unit, tti.quantity as Debit, 0 Credit, 0 as Balance
                            from  
                               tenant_transaction_item tti
                               join product p on tti.product_id=p.id
                               join tenant_transaction_order tto on tti.id=tto.id
                               join payment_method_mitra pmm on tto.payment_method = pmm.id
                               join cash_reg cr on tto.cash_register_id=cr.id
                               JOIN outlet o on cr.outlet_id=o.id
                            where 
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                               tto.is_refound = 1 AND
                               o.id = '$outlet' AND
                               tti.product_id = '$product'      
                          

                          ) as z order by z.OrderID, z.Date, z.Number";
        
              $this->m_model->execSQL($sql1);
              $this->m_model->execSQL($sql2);
                
              $sql3 = "SELECT OrderID, Date, Number, product_name, outlet_id, Unit, Debit, Credit, @Balance := @Balance + (Debit - Credit) as Balance
                       FROM Temp";                             

              //$rs = $this->m_model->execSQL($sql3)->result_array();

              $data['data'] =  $this->m_model->execSQL($sql3)->result_array();
            
            $this->load->view('api_report/report/v_excel_product_ledger', $data);
              
              $sql4 = "DROP TABLE Temp";
              $this->m_model->execSQL($sql4);
   
          break;         
          case "product_mutation":

            $sql1 = "select ItemCode as product_id, ItemName as product_name, Unit, '$firstDate' as start_date, '$lastDate' as end_date, '$outlet' as outlet_id, Beginning, Debit, Credit, 
                     Balance
                      FROM
                       (
                        select ItemCode, ItemName, Unit, Beginning, Debit, Credit, ifnull(sum(Beginning+Debit-Credit),0) as Balance
                                  FROM (
                                     
                                  select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (

                                  /*-------------------------------------------------------------------------------------------*/
                                  /*---SALDO AWAL------------------------------------------------------------------------------*/
                                  /*-------------------------------------------------------------------------------------------*/

                                  /*-- DO/DI (-/+) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                        sum(case when id.DocType = 'DI' then idd.Qty when id.DocType = 'DO' then (idd.Qty * -1) else 0 end) as Beginning,
                                         0 as Debit,
                                         0 as Credit
                                    from 
                                     titemadjustment id
                                      join titemadjustmentdtl idd on idd.DocID = id.ID 
                                      join product p on idd.ItemID=p.id
                                      join outlet o on o.id=id.WarehouseID
                                    where 
                                       id.Void = 0 AND
                                       STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                       o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                    group by p.id, o.id

                              UNION ALL

                                  /*-- Item Transfer In Out (+/-) */ 
                                  select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                       sum(itd.QtyBase * itd.BaseStock) as Beginning,
                                       0 as Debit,
                                       0 as Credit
                                  from 
                                   titemtransferoutletdtl itd
                                    join titemtransferoutlet it on itd.DocID = it.ID
                                    join product p on itd.ItemID=p.id
                                    JOIN outlet o on itd.WarehouseID=o.id
                                  where 
                                     it.Void = 0 AND
                                     STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                       o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                    group by p.id, o.id

                                UNION ALL

                                   /*-- MAO (+) */ 
                                      select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                           sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                             when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                             when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                             when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                             else 0 end) 
                                             as Beginning, 
                                           0 as Debit, 
                                           0 as Credit
                                      from 
                                       mitra_admission_order mao
                                        join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                        join product p on maoip.product_id=p.id
                                        join outlet o on o.id_mao=mao.id
                                        join user u on mao.id_user=u.id
                                      where 
                                         /*REVIEW YA..*/
                                         mao.submission_accepted = 1 AND
                                         STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                         o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                      group by p.id, o.id

                                   UNION ALL
                                       
                                    /*-- Item PO (+) */   
                                    /*-- Outlet Purchase Order (+) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                         sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                           when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                           when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                           when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                           else 0 end) 
                                           as Beginning, 
                                         0 as Debit,
                                         0 as Credit

                                    from
                                      outlet_purchase_order_item opoi
                                       join product p on opoi.product_id=p.id
                                       join outlet_purchase_order opo on opoi.po_id=opo.id
                                       join outlet_purchase_order_log opol on opol.id=opo.id
                                       JOIN actor aopol on opol.po_verificator_id=aopol.id
                                       JOIN outlet o on opo.outlet_id=o.id
                                     where 
                                       
                                       aopol.step = 1 AND opo.doctype='PO' and ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                                       STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                       o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                       group by p.id, o.id
                         
                                   UNION ALL 

                                    /*-- Item SO/JUAL (-) */   
                                    /*-- Outlet Tenant (-) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                         sum(tti.quantity * -1) as Beginning,
                                         0 as Debit,
                                         0 as Credit

                                    from
                                      tenant_transaction_item tti
                                       join product p on tti.product_id=p.id
                                       join tenant_transaction_order tto on tti.id=tto.id
                                       join cash_reg cr on tto.cash_register_id=cr.id
                                       JOIN outlet o on cr.outlet_id=o.id
                                     where 
                                       STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') < '$firstDate' AND
                                       /*SUDAH ADA FILTER VOID TRANSAKSI*/
                                       tto.is_refound = 0 AND
                                       o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                       group by p.id, o.id                                            

                                  UNION ALL

                                    /*---------------------------------------------------------------------------------------*/ 
                                    /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                                    /*---------------------------------------------------------------------------------------*/
                                   
                                    /*-- DO/DI (-/+) */ 
                                      select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                           0 as Beginning,
                                          sum(case when id.DocType = 'DI' then idd.Qty else 0 end) as Debit,
                                          sum(case when id.DocType = 'DO' then idd.Qty else 0 end) as Credit
                                          
                                      from 
                                       titemadjustment id
                                        join titemadjustmentdtl idd on idd.DocID = id.ID 
                                        join product p on idd.ItemID=p.id
                                        join outlet o on o.id=id.WarehouseID
                                      where 
                                         id.Void = 0 AND
                                         STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                         o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                      group by p.id, o.id

                                UNION ALL 

                                      /*-- Item Transfer In/Out (+/-) */ 
                                      select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                           0 as Beginning, 
                                           sum(case when itd.BaseStock = 1  then itd.QtyBase else 0 end) as Debit, 
                                           sum(case when itd.BaseStock = -1 then itd.QtyBase else 0 end) as Credit
                                      from 
                                       titemtransferoutletdtl itd
                                        join titemtransferoutlet it on itd.DocID = it.ID
                                        join product p on itd.ItemID=p.id
                                        JOIN outlet o on itd.WarehouseID=o.id
                                      where 
                                         it.Void = 0 AND
                                         STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                         o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                      group by p.id, o.id

                                  UNION ALL

                                    /*-- MAO (+) */ 
                                      select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                           0 as Beginning,
                                           sum(case when maoip.qty_conv_cup > 0 then maoip.qty_conv_cup 
                                             when maoip.qty_conv_bubuk > 0 then maoip.qty_conv_bubuk
                                             when maoip.qty_conv_biang > 0 then maoip.qty_conv_biang
                                             when maoip.qty_conv_makanan > 0 then maoip.qty_conv_makanan
                                             else 0 end) 
                                             as Debit,  
                                           0 as Credit
                                      from 
                                       mitra_admission_order mao
                                        join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                                        join product p on maoip.product_id=p.id
                                        join outlet o on o.id_mao=mao.id
                                        join user u on mao.id_user=u.id
                                      where 
                                         /*REVIEW YA..*/
                                         mao.submission_accepted = 1 AND
                                         STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                         o.id = '$outlet' AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                      group by p.id, o.id

                                   UNION ALL
                                       
                                    /*-- Item PO (+) */   
                                    /*-- Outlet Purchase Order (+) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                         0 as Beginning,
                                         sum(case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
                                           when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
                                           when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
                                           when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
                                           else 0 end) 
                                           as Debit, 
                                         0 as Credit

                                    from
                                      outlet_purchase_order_item opoi
                                       join product p on opoi.product_id=p.id
                                       join outlet_purchase_order opo on opoi.po_id=opo.id
                                       join outlet_purchase_order_log opol on opol.id=opo.id
                                       JOIN actor aopol on opol.po_verificator_id=aopol.id
                                       JOIN outlet o on opo.outlet_id=o.id
                                     where 
                                       
                                       aopol.step = 1 AND opo.doctype='PO' and ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
                                       STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                       o.id = '$outlet'  AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                       group by p.id, o.id
                         
                                   UNION ALL 

                                    /*-- Item SO/JUAL (-) */   
                                    /*-- Outlet Tenant (-) */ 
                                    select p.id as ItemCode, p.name as ItemName, o.id as WarehouseCode, p.product_type as Unit,
                                         0 as Beginning,
                                         0 as Debit,
                                         sum(tti.quantity) as Credit

                                    from
                                      tenant_transaction_item tti
                                       join product p on tti.product_id=p.id
                                       join tenant_transaction_order tto on tti.id=tto.id
                                       join cash_reg cr on tto.cash_register_id=cr.id
                                       JOIN outlet o on cr.outlet_id=o.id
                                     where 
                                       STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
                                       /*SUDAH ADA FILTER VOID TRANSAKSI*/
                                       tto.is_refound = 0 AND
                                       o.id = '$outlet'  AND
                                         CASE
                                           WHEN '".$product."' != '' THEN p.id = '$product' ELSE p.id=p.id 
                                         END
                                       group by p.id, o.id                                            
                                              
                                  ) as x 
                                  Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                                ) as y
                                Group by y.ItemCode, y.ItemName, y.Unit
                              ) as z";
        
              $data['data'] =  $this->m_model->execSQL($sql1)->result_array();
            
              $this->load->view('api_report/report/v_excel_product_mutation', $data);
              
          break;            
        }
          
        //   if (!empty($rs)){  
        //     $result = [
        //       'status'  => true,
        //       'message' => 'data ditemukan',
        //       'data'    => $rs, 
        //   ]; 
            
        //   }else{
        //     $result = [
        //       'status'  => false,
        //       'message' => 'data tidak ditemukan',
        //       'data'      => [],
        //   ];
        // }
           
        //    //echo json_encode($recordset);
        //   $this->response($result, REST_Controller::HTTP_OK);      
      }

   
    function expense_get()
    {
        $outlet = $this->input->get('outlet');
        $pfirstdate = $this->input->get('firstdate');
        $plastdate = $this->input->get('lastdate');
    
        $firstDate = $pfirstdate;
        $lastDate = $plastdate;

        $query = "/*-- Outlet Purchase Order --*/ 
                SELECT 
                    opo.id as id_po, opo.purchase_invoice as invoice, opo.purchase_date as date, pm.payment_method, opo.payment_amount_plus_tax as payment_amount,      
                        (select 
                          sum(payment_amount_plus_tax)
                            
                          FROM outlet_purchase_order opo
                           JOIN outlet_purchase_order_log opol on opol.id=opo.id
                           JOIN outlet o on opo.outlet_id=o.id
                           left join actor aopolf on opol.payment_verificator_id=aopolf.id
                          where 
                           STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') <= '$lastDate' and
                           o.id = '$outlet' and opo.doctype = 'PO' and aopolf.step = 1              
                        ) as total_payment_amount

                      FROM outlet_purchase_order opo
                       JOIN outlet_purchase_order_log opol on opol.id=opo.id
                       JOIN outlet o on opo.outlet_id=o.id
                       join payment_method pm on opo.payment_method_id=pm.id
                       left join actor aopolf on opol.payment_verificator_id=aopolf.id
                    where 
                        STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') >= '$firstDate' AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') <= '$lastDate' and
                        o.id = '$outlet' and opo.doctype = 'PO' and aopolf.step = 1     
                ORDER by opo.purchase_date DESC";

        $rs =  $this->m_model->execSQL($query)->result_array();
        
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }
        
        $this->response($result, REST_Controller::HTTP_OK);      
    }

    function item_fast_moving_get()
    {
        $query = "/*-- Outlet Sales Order --*/ 
                      select ROW_NUMBER() OVER () AS no_index, 
                        case ROW_NUMBER() OVER ()
                           when 1 then 'FAST MOVING'
                           when 2 then 'FAST MOVING'
                           when 3 then 'FAST MOVING'
                           when 4 then 'MIDDLE'
                           end as reason,
                      p.id as product_id, p.name as product_name,
                         sum(tti.quantity) as total_qty_sold,
                         sum(tti.quantity * tti.price) as total_amount_sold

             from tenant_transaction_item tti
               join product p on tti.product_id=p.id
               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and pc.product_category_name not like '%Cup%'
               join tenant_transaction_order tto on tti.id=tto.id
               join cash_reg cr on tto.cash_register_id=cr.id
               JOIN outlet o on cr.outlet_id=o.id
             where
               /*SUDAH ADA FILTER VOID TRANSAKSI*/
               tto.is_refound = 0
              group by p.id, p.name         
            
            ORDER by total_qty_sold DESC
            Limit 4"; 
        $rs =  $this->m_model->execSQL($query)->result_array();
        
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }
        
        $this->response($result, REST_Controller::HTTP_OK);      
    }

    function item_slow_moving_get()
    {
        $query = "/*-- Outlet Sales Order --*/ 
                      select ROW_NUMBER() OVER () AS no_index, 
                      case ROW_NUMBER() OVER ()
                           when 1 then 'SLOW MOVING'
                           when 2 then 'SLOW MOVING'
                           when 3 then 'SLOW MOVING'
                           when 4 then 'MIDDLE'
                           end as reason,
                        p.id as product_id, p.name as product_name,
                         sum(tti.quantity) as total_qty_sold,
                         sum(tti.quantity * tti.price) as total_amount_sold

             from tenant_transaction_item tti
               join product p on tti.product_id=p.id
               join product_category pc on p.product_category=pc.id and pc.non_stock=0 and pc.product_category_name not like '%Cup%'
               join tenant_transaction_order tto on tti.id=tto.id
               join cash_reg cr on tto.cash_register_id=cr.id
               JOIN outlet o on cr.outlet_id=o.id
             where
               /*SUDAH ADA FILTER VOID TRANSAKSI*/
               tto.is_refound = 0
              group by p.id, p.name         
            
            ORDER by total_qty_sold ASC
            Limit 4"; 
        $rs =  $this->m_model->execSQL($query)->result_array();
        
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }
        
        $this->response($result, REST_Controller::HTTP_OK);      
    }
  

//=========================================================END ANDROID=======================================================//   

  function dashboard_finance_get()
  {
    $outlet = $this->input->get('outlet'); 
    $Bln = $this->input->get('month');
    $Th = $this->input->get('year');
  
    $firstDate = $Th.'-'.$Bln.'-'.'01'.' 00:00:00';
    $lastDate =  $Th.'-'.$Bln.'-'.'31'.' 23:59:59';


            $query = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as 
                  SELECT purchase_day, sum(payment_amount_plus_tax) as payment_amount 
                   FROM( 

                      SELECT DAY(opo.purchase_date) as purchase_day, opo.payment_amount_plus_tax 
                       FROM outlet_purchase_order opo
                        JOIN outlet_purchase_order_log opol on opol.id=opo.id
                        JOIN payment_method pm on opo.payment_method_id=pm.id
                        join warehouse wopo on opo.warehouse_id=wopo.id
                        join outlet o on opo.outlet_id=o.id
                        join mitra m on o.id_mitra = m.id
                       /*
                        join reg_villages rv on o.id_village=rv.id
                        join reg_districts rd on o.id_district=rd.id
                        join reg_regencies rr on rd.regency_id=rr.id 
                        join reg_provinces rp on rr.province_id=rp.id
                       */ 
                        JOIN user u on m.id_user=u.id
                        join actor aopolf on opol.payment_verificator_id=aopolf.id
                        
                      WHERE 
                         opo.doctype ='PO' AND
                         opo.outlet_id = '$outlet' and
                         ifnull(aopolf.step,0) = 1 AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate'
                  ) as x
                   group by x.purchase_day";

                $this->m_model->execSQL($query);

                $query2 = "SELECT * FROM Temp";
                $query3 = "SELECT sum(payment_amount) as total_payment_amount FROM Temp"; 

                $data['dataFinanceLine'] = $this->m_model->execSQL($query2)->result_array();
                $data['dataFinanceTotal'] = $this->m_model->execSQL($query3)->row(); 

                $sql5 = "DELETE FROM Temp";
                $this->m_model->execSQL($sql5);


                foreach($data['dataFinanceLine'] as $list) {
                   $labelFinanceLine[] = ($list['purchase_day']);
                   $valueFinanceLine[] = (float) ($list['payment_amount']);
                }   
                
                $rs[] = [
                      'labelFinanceLine' => $labelFinanceLine,
                      'valueFinanceLine' => $valueFinanceLine,
                      'valueFinanceTotal' => $data['dataFinanceTotal'],
                    ];


      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }
        
        $this->response($result, REST_Controller::HTTP_OK);            
  }

  function dashboard_sekretaris_get()
  {       
        $outlet = $this->input->get('outlet');
        $Bln = $this->input->get('month');
        $Th = $this->input->get('year');

        $firstDate = $Th.'-'.$Bln.'-'.'01'.' 00:00:00';
        $lastDate =  $Th.'-'.$Bln.'-'.'31'.' 23:59:59';

      
            $query = "select Warehouse_Name, SUM(Total) as Total, SUM(Total_Amount) as Total_Amount 
                        from (
                            
                          /*---------------------------------------------------------------------------------------*/ 
                          /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                          /*---------------------------------------------------------------------------------------*/
                            
                          /*-- Outlet Purchase Order (-) */ 
                          select w.warehouse_name as Warehouse_Name,
                               count(opo.id) as Total,
                               0 as Total_Amount

                          from
                            outlet_purchase_order opo
                             join outlet_purchase_order_log opol on opol.id=opo.id
                             JOIN actor aopol on opol.po_verificator_id=aopol.id
                             JOIN warehouse w on opo.warehouse_id=w.id
                             left join actor aopolf on opol.payment_verificator_id=aopolf.id
                           where 
                             opo.doctype ='PO' AND
                             ifnull(opol.payment_verificator_id,0) != 0 AND
                               ifnull(aopolf.step,0) = 1 AND
                               opo.outlet_id = '$outlet' and 
                               STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate'
                            
                            group by w.warehouse_name

                        UNION ALL                    
                          
                          select w.warehouse_name as Warehouse_Name,
                               0 as Total,
                               sum(opo.payment_amount_plus_tax) as Total_Amount

                          from
                            outlet_purchase_order opo
                             join outlet_purchase_order_log opol on opol.id=opo.id
                             JOIN actor aopol on opol.po_verificator_id=aopol.id
                             JOIN warehouse w on opo.warehouse_id=w.id
                             left join actor aopolf on opol.payment_verificator_id=aopolf.id
                           where 
                             opo.doctype ='PO' AND
                             ifnull(opol.payment_verificator_id,0) != 0 AND
                               ifnull(aopolf.step,0) = 1 AND 
                               opo.outlet_id = '$outlet' and
                               STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate'
                            
                            group by w.warehouse_name  

                      ) as x 
                    Group by x.Warehouse_Name
                    ORDER BY x.Total DESC";     
        


            $data['dataSekretaris'] = $this->m_model->execSQL($query)->result_array();
            $data['fieldSekretaris'] = $this->m_model->execSQL($query)->list_fields();                   
           
            foreach($data['dataSekretaris'] as $list) {
               $labelSekretaris[] = ($list['Warehouse_Name']);
               $valueSekretaris[] = (float) ($list['Total']);
               $valueAmountSekretaris[] = (float) ($list['Total_Amount']);             
            }      

            $rs[] = [
                  'labelSekretaris' => $labelSekretaris,
                  'valueSekretaris' => $valueSekretaris,
                  'valueAmountSekretaris' => $valueAmountSekretaris,
            ];

             
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan',
             'data'      => [],
          ];
      }
        
        $this->response($result, REST_Controller::HTTP_OK);

  }

  // function filterDataDriver($Case,$Bln,$Th){        
  //       $firstDate = $Th.'-'.$Bln.'-'.'01'.' 00:00:00';
  //       $lastDate =  $Th.'-'.$Bln.'-'.'31'.' 23:59:59';

      
  //           $query = "Select Name, Total_Hour, Total  
  //                        from (
                      
  //                         /*-- Outlet Purchase Order (-) */ 
  //                         select concat(u.first_name) as Name, TIMESTAMPDIFF(HOUR, opol.po_shipping_date, opol.po_shipped_date) AS Total_Hour,
  //                              count(opo.id) as Total

  //                        from
  //                           outlet_purchase_order opo
  //                            join outlet o on opo.outlet_id=o.id
  //                            join mitra m on o.id_mitra = m.id
  //                            join user u on m.id_user=u.id
  //                            join outlet_purchase_order_log opol on opol.id=opo.id
  //                            JOIN actor aopol on opol.po_verificator_id=aopol.id
  //                          where 
  //                            opo.doctype ='PO' AND
  //                            aopol.step = 1 and
  //                            ifnull(opol.pending_act,0) = 5 and
  //                            STR_TO_DATE(opol.po_shipped_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opol.po_shipped_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' and
  //                            opol.shipper_id = '".$this->session->userdata('userid')."'
  //                           group by o.outlet_address            
                                    
  //                       ) as x
  //                       ORDER BY x.Total DESC
  //                       Limit 3";     
        
  //       if ($Case == 1){  

  //           $data['dataDriver'] = $this->m_model->execSQL($query)->result_array();
  //           $data['fieldDriver'] = $this->m_model->execSQL($query)->list_fields();                   
           
  //           foreach($data['dataDriver'] as $list) {
  //              $labelDriver[] = ($list['Name']);
  //              $valueDriver[] = (float) ($list['Total']);             
  //           }      

  //           echo json_encode([
  //                 'labelDriver' => $labelDriver,
  //                 'valueDriver' => $valueDriver,
  //           ]);
      
  //       }else  if ($Case == 2){

  //           $data['data'] = $this->m_model->execSQL($query)->result_array();
  //         $data['field'] = $this->m_model->execSQL($query)->list_fields();              
       
  //           $this->load->view($this->getRootModule() . '/v_box', $data);

  //       }else  if ($Case == 3){
          
  //           $data['data'] = $this->m_model->execSQL($query)->result_array();
  //         $data['field'] = $this->m_model->execSQL($query)->list_fields();              
       
  //         $this->load->view($this->getRootModule() . '/v_table', $data);
  //      }


  // }

  // function filterDataLogistic($Case,$Bln,$Th){        
  //       $firstDate = $Th.'-'.$Bln.'-'.'01'.' 00:00:00';
  //       $lastDate =  $Th.'-'.$Bln.'-'.'31'.' 23:59:59';

  //     if ($Case == 1 || $Case == 2){
  //               $query = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as 
  //                          Select ItemCode, ItemName, Unit, Warehouse, Total 
  //                                from (
                              
  //                                 /*-- Outlet Purchase Order (+) */ 
  //                                 select p.id as ItemCode, p.name as ItemName, p.product_unit as Unit, opo.warehouse_id as Warehouse,
  //                                      sum(opoi.qty) as Total

  //                                 from
  //                                   outlet_purchase_order_item opoi
  //                                    join product p on opoi.product_id=p.id
  //                                    join outlet_purchase_order opo on opoi.po_id=opo.id
  //                                    JOIN warehouse wopo on opo.warehouse_id=wopo.id
  //                                    join outlet_purchase_order_log opol on opol.id=opo.id
  //                                    JOIN actor aopol on opol.po_verificator_id=aopol.id
  //                                  where 
  //                                    opo.doctype ='PO' AND
  //                                    ifnull(opol.po_verificator_id,0) != 0 AND ifnull(opol.pending_act,0) != 6 AND
  //                                    aopol.step = 1 AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' and
  //                                    wopo.warehouse_manager_id= '".$this->session->userdata('userid')."' 
  //                                   group by p.id, p.product_unit, opo.warehouse_id                  
                                            
  //                               ) as x 
  //                             Group by x.ItemCode, x.ItemName, x.Unit, x.Warehouse";
                
  //               $this->m_model->execSQL($query);

  //               $query2  = " SELECT  
  //                          p.*, p.name as ItemName, ifnull(t.Total,0) as Total 
  //                           FROM product p 
  //                            JOIN Temp t on t.ItemCode = p.id
  //                             WHERE p.published = 1 and p.is_sall_to_outlet = 1";
            
  //           if ($Case == 1) {           
  //               $query2 .= " ORDER by Total DESC
  //                           Limit 3";
  //           }else if ($Case == 2) {
  //               $query2 .= " ORDER by Total ASC
  //                           Limit 3";
  //           }                           

  //           $data['dataLogistic'] = $this->m_model->execSQL($query2)->result_array();
  //           $data['fieldLogistic'] = $this->m_model->execSQL($query2)->list_fields();  

  //            $sql5 = "DROP TABLE Temp";
  //            $this->m_model->execSQL($sql5);                  
          
  //               foreach($data['dataLogistic'] as $list) {
  //                  $labelLogistic[] = ($list['ItemName']);
  //                  $valueLogistic[] = (float) ($list['Total']);             
  //               }      

  //               echo json_encode([
  //                     'labelLogistic' => $labelLogistic,
  //                     'valueLogistic' => $valueLogistic,
  //               ]);

      
  //     }else if ($Case == 3){

  //         $query = "Select name as NAMA_PRODUK, product_unit as UNIT, product_category_name as KATEGORI, price as HARGA, Total as JUMLAH_PENJUALAN  
  //                        from (
                      
  //                         /*-- Outlet Purchase Order (-) */ 
  //                         select p.name, p.product_unit, pc.product_category_name, p.price,
  //                              sum(opoi.qty) as Total

  //                         from
  //                           outlet_purchase_order_item opoi
  //                            join product p on opoi.product_id=p.id
  //                            join product_category pc on p.product_category=pc.id
  //                            join outlet_purchase_order opo on opoi.po_id=opo.id
  //                            join warehouse wopo on opo.warehouse_id=wopo.id
  //                            join outlet_purchase_order_log opol on opol.id=opo.id
  //                            JOIN actor aopol on opol.po_verificator_id=aopol.id
  //                          where 
  //                            opo.doctype ='PO' AND
  //                            ifnull(opol.po_verificator_id,0) != 0 AND ifnull(opol.pending_act,0) != 6 AND
  //                            aopol.step = 1 AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' and
  //                            wopo.warehouse_manager_id= '".$this->session->userdata('userid')."'

  //                           group by p.name, p.product_unit, pc.product_category_name, p.price            
                                    
  //                       ) as x
  //                       ORDER by x.Total DESC
  //                       Limit 3"; 
        
  //         $data['data'] = $this->m_model->execSQL($query)->result_array();
  //         $data['field'] = $this->m_model->execSQL($query)->list_fields();              
       
  //         $this->load->view($this->getRootModule() . '/v_table', $data);
  //     } 
          
  // }
 
  
}
