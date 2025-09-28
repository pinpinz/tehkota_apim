<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Report extends REST_Controller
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

  //=========================================================ANDROID=======================================================//   
   function attedance_employee_get()
    {
        $role = $this->input->get('role');
        $outlet = $this->input->get('outlet');
        
        $firstDate = trim($this->input->get('firstdate') ?? '');
        $lastDate  = trim($this->input->get('lastdate') ?? '');

        // Tambahkan jam jika tidak kosong
        if ($firstDate !== '') {
            $firstDate .= ' 00:00:00';
        }
        if ($lastDate !== '') {
            $lastDate .= ' 23:59:59';
        }
        //=============================otomatis clocout jika sudah melewati hari ini============================//
        // $query0 = "update attedance set departure_date = concat(DATE_FORMAT(arrival_date, '%Y-%m-%d'),' 23:59:59')
        //             where ifnull(departure_date,0) = 0 and concat(DATE_FORMAT(arrival_date, '%Y-%m-%d'),' 23:59:59') <= now()";
        // $rs0 = $this->m_model->execSQL($query0);
        //=============================otomatis clocout jika sudah melewati hari ini============================//
        
        $difference  = date_diff(date_create($firstDate), date_create($lastDate));
        $rangedate =  31;

        $status = false;
        if ( $difference->days <= $rangedate && $firstDate != '' && $lastDate != '') {
           $status = true;
        }else{
           $status = false;
        }

        if ($status == true) {

          $query  = "SELECT a.*, u.first_name, u.lastname, o.id as outlet_id, o.outlet_address
                           from attedance a
                             join user u on a.user_id=u.id
                             join cash_reg cr on a.cash_register_id=cr.id
                             join outlet o on cr.outlet_id=o.id                              
                     where u.role = ? and
                           cr.outlet_id = ? and
                           STR_TO_DATE(a.arrival_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(a.arrival_date, '%Y-%m-%d %H:%i:%s') <= ?";                
          
          $rs =  $this->m_model->execSQL($query, [$role, $outlet, $firstDate, $lastDate])->result_array();

        }  
        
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
             'message'  => 'data tidak ditemukan / range date maximal '.$rangedate,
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

        $firstDate = trim($this->input->get('firstdate') ?? '');
        $lastDate  = trim($this->input->get('lastdate') ?? '');

        // Tambahkan jam jika tidak kosong
        if ($firstDate !== '') {
            $firstDate .= ' 00:00:00';
        }
        if ($lastDate !== '') {
            $lastDate .= ' 23:59:59';
        }
        
        $difference  = date_diff(date_create($firstDate), date_create($lastDate));
        $rangedate =  31;

        $status = false;
        if ( $difference->days <= $rangedate && $firstDate != '' && $lastDate != '') {
           $status = true;
        }else{
           $status = false;
        }

        if ($status == true) { 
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
                     WHERE tto.is_refound = 1
                      AND cr.outlet_id = ?
                      AND tto.transaction_date >= ?
                      AND tto.transaction_date <= ?
                      AND (
                          ? IS NULL OR ? = '' OR cr.open_by = ?
                      )";                

            $rs =  $this->m_model->execSQL($query, [$outlet, $firstDate, $lastDate, $user_cashier_id, $user_cashier_id, $user_cashier_id])->result_array();
      }  
      
      if (!empty($rs)){  
          $result = [
             'status' => true,
             'message'  => 'data ditemukan',
             'data'      => $rs,
          ]; 
          
      }else{
          $result = [
             'status' => false,
             'message'  => 'data tidak ditemukan / range date maximal '.$rangedate,
             'data'      => [],
          ];
      }

         $this->response($result, REST_Controller::HTTP_OK);       
    }

    function omset_cash_reg_get()
    {
        $outlet = $this->input->get('outlet');
  
        $sql = "SELECT
                    tto.cash_register_id,
                    tto.id AS order_id,
                    tto.payment_amount_plus_tax,
                    tto.transaction_date,
                    COALESCE(pmm.payment_name, 'Unknown') AS payment_name,
                    tti.quantity,
                    pc.product_category_name
                FROM tenant_transaction_order tto
                LEFT JOIN payment_method_mitra pmm 
                       ON tto.payment_method = pmm.id
                LEFT JOIN tenant_transaction_item tti 
                       ON tti.id = tto.id
                LEFT JOIN product p 
                       ON tti.product_id = p.id
                LEFT JOIN product_category pc 
                       ON p.product_category = pc.id
                WHERE tto.is_refound = 0
                  AND tto.transaction_date >= CURDATE() - INTERVAL 5 DAY
                  AND tto.transaction_date <  CURDATE() + INTERVAL 1 DAY";

        $data = $this->m_model->execSQL($sql)->result_array();

        $sql2 = "SELECT id 
                  FROM cash_reg 
                  WHERE outlet_id= ?
                    AND ifnull(close_by,0) = 0";

        $rscr = $this->m_model->execSQL($sql2, [$outlet])->row();
        $cash_register_id = $rscr->id;

        $rs = (object)[
            "total_order_pcs" => 0,
            "total_order"     => 0,
            "details"         => []
        ];

        $paymentTotals = [];
        $seenOrders = []; // untuk mencegah double count total_order

        foreach ($data as $row) {
            if ((int)$row['cash_register_id'] !== (int)$cash_register_id) {
                continue;
            }

            // 1) Hitung total_order_pcs
            $cat = $row['product_category_name'];
            if ($cat !== null &&
                stripos($cat, 'Cup') === false &&
                stripos($cat, 'Bowl') === false) {
                $rs->total_order_pcs += (int)$row['quantity'];
            }

            // 2) Hitung total_order (hanya sekali per order_id)
            if (!isset($seenOrders[$row['order_id']])) {
                $rs->total_order += (float)$row['payment_amount_plus_tax'];
                $seenOrders[$row['order_id']] = true;
            }

            // 3) Hitung per payment method (juga sekali per order_id)
            $name = $row['payment_name'] ?? 'Unknown';
            if (!isset($paymentTotals[$name])) {
                $paymentTotals[$name] = 0;
            }
            if (isset($seenOrders[$row['order_id']]) && $seenOrders[$row['order_id']] === true) {
                $paymentTotals[$name] += (float)$row['payment_amount_plus_tax'];
                // tandai sudah dihitung
                $seenOrders[$row['order_id']] = 'counted';
            }
        }
      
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
        $params = [];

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
                               STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= ? AND
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               tto.is_refound = 0 AND
                               o.id = ?
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                       order by y.Credit DESC
                      LIMIT 5";

            $params = [$firstDate, $lastDate, $outlet];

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
                                 o.id = ?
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
                               o.id = ?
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
                                 o.id = ?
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
                               o.id = ?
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
                               o.id = ?
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                      ) as z   
                      where qty != 0
                     order by z.qty ASC
                    LIMIT 5";      
              
              $params = [$outlet, $outlet, $outlet, $outlet, $outlet];
                    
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
                                 o.id = ?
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
                               o.id = ?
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
                                 o.id = ?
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
                               o.id = ?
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
                               o.id = ?
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                      ) as z   
                     where qty <= 0  
                     order by z.qty ASC"; 
            
            $params = [$outlet, $outlet, $outlet, $outlet, $outlet];
                     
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
                               STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= ? AND
                               /*SUDAH ADA FILTER VOID TRANSAKSI*/
                               tto.is_refound = 0 AND
                               o.id = ?
                               group by p.id, o.id                                            
                                      
                          ) as x 
                          Group by x.ItemCode, x.ItemName, x.WarehouseCode, x.Unit
                        ) as y
                        Group by y.ItemCode, y.ItemName
                       order by y.Credit ASC
                      LIMIT 5"; 
              
              $params = [$firstDate, $lastDate, $outlet];
                      
           break;
      }                    
       
        $rs =  $this->m_model->execSQL($query, $params)->result_array();
        
      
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
        $firstDate = trim($this->input->get('firstdate') ?? '');
        $lastDate  = trim($this->input->get('lastdate') ?? '');

        // Tambahkan jam jika tidak kosong
        if ($firstDate !== '') {
            $firstDate .= ' 00:00:00';
        }
        if ($lastDate !== '') {
            $lastDate .= ' 23:59:59';
        }

        $difference  = date_diff(date_create($firstDate), date_create($lastDate));
        $rangedate =  31;

        $status = false;
        if ( $difference->days <= $rangedate && $firstDate != '' && $lastDate != '' ) {
           $status = true;
        }else{
           $status = false;
        }

      if ($status == true) {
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
                           where id.Doctype ='DO' and o.id=? and id.Void = 0 and
                           CASE 
                              WHEN ? != ''and ? != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= ? AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= ?
                              WHEN ? = ''and ? = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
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
                         where id.Doctype ='DO' and o.id=? and id.Void = 0 and
                          CASE 
                            WHEN ? != '' and ? != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= ? AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= ?
                            WHEN ? = '' and ? = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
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
                           where id.Doctype ='DO' and o.id=? and id.Void = 0 and
                            CASE 
                              WHEN ? != ''and ? != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= ? AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= ?
                              WHEN ? = ''and ? = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                            END
                          group by p.id, o.id, id.ID  
                    "; 
           
           $params = [ $outlet, $firstDate, $lastDate, $firstDate, $lastDate, $firstDate, $lastDate,
                       $outlet, $firstDate, $lastDate, $firstDate, $lastDate, $firstDate, $lastDate,
                       $outlet, $firstDate, $lastDate, $firstDate, $lastDate, $firstDate, $lastDate
                     ];

           $recordset =  $this->m_model->execSQL($query, $params)->result_array();
           $rs = $this->buildTree($recordset, 'parent_id', 'id');  
           
           //$rs = $this->getDetail($recordset);

           $head = [
             'total_loss_all_item' => $recordset[0]['total_loss_all_item'],
             'details'             => $rs, 
           ];
    }

      if (!empty($rs)){  
          $result = [
             'status'  => true,
             'message' => 'data ditemukan',
             'data'    => $head,
          ]; 
          
      }else{
          $result = [
             'status'  => false,
             'message' => 'data tidak ditemukan / range date maximal '.$rangedate.'',
             'data'    => [],
          ];
      }

        // var_dump($query);
         $this->response($result, REST_Controller::HTTP_OK);
    }
    
    function adjust_in_get()
    {
        $outlet  = $this->input->get('outlet');
        $firstDate = trim($this->input->get('firstdate') ?? '');
        $lastDate  = trim($this->input->get('lastdate') ?? '');

        // Tambahkan jam jika tidak kosong
        if ($firstDate !== '') {
            $firstDate .= ' 00:00:00';
        }
        if ($lastDate !== '') {
            $lastDate .= ' 23:59:59';
        }

        $difference  = date_diff(date_create($firstDate), date_create($lastDate));
        $rangedate =  31;

        $status = false;
        if ( $difference->days <= $rangedate && $firstDate != '' && $lastDate != '' ) {
           $status = true;
        }else{
           $status = false;
        }

      if ($status == true) { 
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
                           where id.Doctype ='DI' and o.id=? and id.Void = 0 and
                           CASE 
                              WHEN ? != ''and ? != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= ? AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= ?
                              WHEN ? = ''and ? = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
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
                         where id.Doctype ='DI' and o.id=? and id.Void = 0 and
                          CASE 
                            WHEN ? != ''and ? != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= ? AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= ?
                            WHEN ? = ''and ? = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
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
                           where id.Doctype ='DI' and o.id=? and id.Void = 0 and
                            CASE 
                              WHEN ? != ''and ? != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= ? AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= ?
                              WHEN ? = ''and ? = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                            END
                          group by p.id, o.id, id.ID  
                    "; 
           
           $params = [ $outlet, $firstDate, $lastDate, $firstDate, $lastDate, $firstDate, $lastDate,
                       $outlet, $firstDate, $lastDate, $firstDate, $lastDate, $firstDate, $lastDate,
                       $outlet, $firstDate, $lastDate, $firstDate, $lastDate, $firstDate, $lastDate
                     ];

           $recordset =  $this->m_model->execSQL($query, $params)->result_array();
           $rs = $this->buildTree($recordset, 'parent_id', 'id');  
           //$rs = $this->getDetail($recordset); 

           $head = [
             'total_loss_all_item' => $recordset[0]['total_loss_all_item'],
             'details'             => $rs, 
           ];       
    }

      if (!empty($rs)){  
          $result = [
             'status'  => true,
             'message' => 'data ditemukan',
             'data'    => $head,
          ]; 
          
      }else{
          $result = [
             'status'  => false,
             'message' => 'data tidak ditemukan / range date maximal '.$rangedate,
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
                           o.id = ? and opo.doctype = 'PO' and ifnull(opol.pending_act,0) != 6 and ifnull(aopolf.step,0) = 0               
                        ) as total_payment_amount

                      FROM outlet_purchase_order opo
                       JOIN outlet_purchase_order_log opol on opol.id=opo.id
                       JOIN outlet o on opo.outlet_id=o.id
                       join payment_method pm on opo.payment_method_id=pm.id
                       left join actor aopolf on opol.payment_verificator_id=aopolf.id
                    where 
                        o.id = ? and opo.doctype = 'PO' and ifnull(opol.pending_act,0) != 6 and ifnull(aopolf.step,0) = 0     
                ORDER by opo.purchase_date DESC";

        $rs =  $this->m_model->execSQL($query, [$outlet, $outlet])->result_array();
        
      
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
        $case  = trim($this->input->get('case') ?? '');
        $outlet  = trim($this->input->get('outlet') ?? '');
        $shipment = trim($this->input->get('shipment') ?? '');
        $user_cashier_id  = trim($this->input->get('user_cashier_id') ?? '');
        
        $product = trim($this->input->get('product') ?? '');
        $product_category = trim($this->input->get('product_category') ?? '');

        $firstDate = trim($this->input->get('firstdate') ?? '');
        $lastDate  = trim($this->input->get('lastdate') ?? '');

        // Tambahkan jam jika tidak kosong
        if ($firstDate !== '') {
            $firstDate .= ' 00:00:00';
        }
        if ($lastDate !== '') {
            $lastDate .= ' 23:59:59';
        }

        $difference  = date_diff(date_create($firstDate), date_create($lastDate));
        $rangedate =  31;
        
        $status = false;
        if ( $difference->days <= $rangedate && $firstDate != '' && $lastDate != '' /*&& (strpos($outlet,",") == false)*/) {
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
                          tto.shipment, 
                          tto.invoice_num AS invoice, 
                          tto.transaction_date AS date, 
                          tto.payment_amount_plus_tax AS payment_amount,      
                          (
                              SELECT SUM(payment_amount_plus_tax)
                              FROM tenant_transaction_order tto2
                              JOIN outlet o2 ON tto2.outlet_id = o2.id
                              WHERE tto2.is_refound = 0
                                AND o2.id = ?
                                AND (? IS NULL OR ? = '' OR tto2.created_by = ?)
                                AND (? IS NULL OR ? = '' OR tto2.shipment = ?)
                                AND (
                                    (? IS NULL OR ? = '') OR 
                                    (tto2.transaction_date >= ? AND tto2.transaction_date <= ?)
                                )
                          ) AS total_payment_amount
                      FROM tenant_transaction_order tto
                      JOIN outlet o ON tto.outlet_id = o.id
                      WHERE tto.is_refound = 0
                        AND o.id = ?
                        AND (? IS NULL OR ? = '' OR tto.created_by = ?)
                        AND (? IS NULL OR ? = '' OR tto.shipment = ?)
                        AND (
                            (? IS NULL OR ? = '') OR 
                            (tto.transaction_date >= ? AND tto.transaction_date <= ?)
                        )
                      ORDER BY tto.transaction_date DESC
                  ";
              
              $params = [
                          // Subquery
                          $outlet, $user_cashier_id, $user_cashier_id, $user_cashier_id,
                          $shipment, $shipment, $shipment,
                          $firstDate, $lastDate, $firstDate, $lastDate,
                          
                          // Main query
                          $outlet, $user_cashier_id, $user_cashier_id, $user_cashier_id,
                          $shipment, $shipment, $shipment,
                          $firstDate, $lastDate, $firstDate, $lastDate
                        ];

              $rs =  $this->m_model->execSQL($query, $params)->result_array();     

              // $final_sql = get_interpolated_query($this->db, $query, $params);       

          break;
          case "pendapatan_detail": 

                              $sql1 ="select
                                      o.id as outlet_id, o.outlet_address, tto.id as so_id, tto.payment_amount_plus_tax, tti.quantity, tti.total_price, 
                                      tto.discount_amount, tto.tax_amount_online, tto.fee_courier_online,
                                      tto.shipment, tto.is_refound,
                                      
                                      CASE 
                                       WHEN tti.case_discount = 'diskon' THEN   
                                          CASE
                                          WHEN tto.shipment = 'take_away' THEN 
                                            ((IFNULL(vpcpa.up_sell_price,0) + p.sell_price) - tti.price) * tti.quantity
                                          WHEN tto.shipment != 'take_away' THEN 
                                            ((IFNULL(vpcpa.up_sell_price_online,0) + p.sell_price_online) - tti.price) * tti.quantity
                                          END
                                       WHEN tti.case_discount = 'bundling' and tti.price = 0 THEN
                                          CASE
                                          WHEN tto.shipment = 'take_away' THEN 
                                            (((IFNULL(vpcpa.up_sell_price,0) + p.sell_price) - tti.price) * tti.quantity) * 1
                                          WHEN tto.shipment != 'take_away' THEN 
                                            (((IFNULL(vpcpa.up_sell_price_online,0) + p.sell_price_online) - tti.price) * tti.quantity) * 1
                                          END
                                       ELSE 0  
                                      END total_discount_item
                                        
                                     FROM tenant_transaction_order tto
                                       left JOIN tenant_transaction_item tti on tto.id = tti.id 
                                       JOIN outlet o on tto.outlet_id=o.id
                                       join product p on tti.product_id=p.id
                                       join product_category pc on p.product_category=pc.id and pc.non_stock=0 and (pc.product_category_name not like '%Cup%' and pc.product_category_name not like '%Bowl%')
                                       join reg_districts rd on o.id_district=rd.id
                                       left join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies and (vpcpa.product_category = p.product_category or vpcpa.product_id = p.id)
                                     
                                     where 
                                     (
                                      (? != '' AND ? != '' 
                                          AND tto.transaction_date >= ? 
                                          AND tto.transaction_date <= ?
                                      )
                                      OR 
                                      (? = '' AND ? = '' 
                                          AND tto.transaction_date <= NOW()
                                      )
                                     )
                                   AND  
                                     o.id in (?) AND
                                     (? IS NULL OR ? = '' OR tto.created_by = ?) 
                                     AND
                                     (? IS NULL OR ? = '' OR tto.shipment = ?) 
                                     order by o.id asc"; 
                            

                              $sql2 ="select
                                      o.id AS outlet_id, 
                                      o.outlet_address, 
                                      id.DocType AS doctype,
                                      CASE 
                                          WHEN id.DocType = 'DO' THEN 
                                              SUM(
                                                  CASE 
                                                      WHEN p.product_type = 'cup' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty
                                                      WHEN p.product_type = 'bubuk' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty
                                                      WHEN p.product_type = 'biang' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty
                                                      WHEN p.product_type = 'makanan' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty
                                                      WHEN p.product_type = 'etc' THEN ((IFNULL(vpcpa.up_price,0) + p.price)) * idd.qty
                                                  END
                                              )
                                          WHEN id.DocType = 'DI' THEN 
                                              SUM(
                                                  CASE 
                                                      WHEN p.product_type = 'cup' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_cup) * idd.qty
                                                      WHEN p.product_type = 'bubuk' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_bubuk) * idd.qty
                                                      WHEN p.product_type = 'biang' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_biang) * idd.qty
                                                      WHEN p.product_type = 'makanan' THEN ((IFNULL(vpcpa.up_price,0) + p.price) / p.qty_conv_makanan) * idd.qty
                                                      WHEN p.product_type = 'etc' THEN ((IFNULL(vpcpa.up_price,0) + p.price)) * idd.qty
                                                  END
                                              )
                                      END AS total_loss_all_item
                                  FROM 
                                      titemadjustment id
                                      JOIN titemadjustmentdtl idd ON id.ID = idd.DocID
                                      JOIN product p ON idd.ItemID = p.id
                                      JOIN outlet o ON id.WarehouseID = o.id
                                      JOIN reg_districts rd ON o.id_district = rd.id
                                      LEFT JOIN v_product_category_price_area vpcpa 
                                          ON rd.regency_id = vpcpa.id_reg_regencies 
                                          AND (vpcpa.product_category = p.product_category OR vpcpa.product_id = p.id)
                                  WHERE 
                                      id.DocType IN ('DI','DO')
                                      AND o.id IN (?)
                                      AND id.Void = 0
                                      AND (
                                          (? != '' AND ? != '' AND id.date >= ? AND id.date <= ?)
                                          OR
                                          (? = '' AND ? = '' AND id.date <= NOW())
                                      )
                                  GROUP BY 
                                      p.id, o.id, id.ID, id.DocType";        

                            $params1 = [
                                      $firstDate, $lastDate, $firstDate, $lastDate,
                                      $firstDate, $lastDate, $outlet,
                                      $user_cashier_id, $user_cashier_id, $user_cashier_id,
                                      $shipment, $shipment, $shipment
                                  ];

                            $params2 = [
                                     $outlet, $firstDate, $lastDate, $firstDate, $lastDate,
                                     $firstDate, $lastDate
                                  ];    

                            $rows1 = $this->m_model->execSQL($sql1, $params1)->result_array();
                            $rows2 = $this->m_model->execSQL($sql2, $params2)->result_array();


         //===================================================================================================================//
                            $grouped = [];
                            $processed_transactions = [];
                            $processed_transactions_refund = [];
                            $processed_transactions_online = [];
                            $processed_transactions_offline = [];

                            foreach ($rows1 as $row) {
                                $id = $row['outlet_id'];

                                if (!isset($grouped[$id])) {
                                    $grouped[$id] = [
                                        "voutlet_id"                                     => $row['outlet_id'], 
                                        "voutlet_address"                                => $row['outlet_address'],
                                        "vtotal_payment_amount"                          => 0,
                                        "vtotal_qty"                                     => 0,
                                        "vtotal_transaction"                             => 0,
                                        "vtotal_transaction_refund"                      => 0,
                                        "vtotal_discount"                                => 0,
                                        "vdiscount_amount"                               => 0,
                                        "vtax_amount_online"                             => 0,
                                        "vfee_courier_online"                            => 0,
                                        "vtotal_payment_amount_include_discount"         => 0,
                                        "vtotal_payment_amount_online_include_discount"  => 0,
                                        "vtotal_payment_amount_offline_include_discount" => 0,
                                        "vfee_online_order"                              => 0,
                                        "vtotal_discount_item"                           => 0,
                                        "vtotal_loss_all_item_do"                        => 0,
                                        "vtotal_loss_all_item_di"                        => 0,                  
                                    ];
                                }

                                  // Hitung qty & price hanya untuk non refund
                                if ($row['is_refound'] == 0) {  
                                  $grouped[$id]['vtotal_qty'] += $row['quantity'];
                                  $grouped[$id]['vtotal_discount_item'] += $row['total_discount_item'];
                                }

                                  // Hitung transaksi distinct non refund
                                if ($row['is_refound'] == 0) {
                                  if (!isset($processed_transactions[$id])) {
                                      $processed_transactions[$id] = [];
                                  }
                                  if (!in_array($row['so_id'], $processed_transactions[$id])) {
                                      $grouped[$id]['vdiscount_amount'] += $row['discount_amount'];
                                      $grouped[$id]['vtotal_payment_amount_include_discount'] += $row['payment_amount_plus_tax'];
                                      $grouped[$id]['vtotal_transaction']++;
                                      $grouped[$id]['vtax_amount_online'] += $row['tax_amount_online'];
                                      $grouped[$id]['vfee_courier_online'] += $row['fee_courier_online'];
                                      $processed_transactions[$id][] = $row['so_id'];
                                  }
                                }

                                 // Hitung transaksi distinct refund
                                if ($row['is_refound'] == 1) {
                                  if (!isset($processed_transactions_refund[$id])) {
                                      $processed_transactions_refund[$id] = [];
                                  }
                                  if (!in_array($row['so_id'], $processed_transactions_refund[$id])) {
                                      $grouped[$id]['vtotal_transaction_refund'] += $row['payment_amount_plus_tax'];
                                      $processed_transactions_refund[$id][] = $row['so_id'];
                                  }
                                } 
                                
                                if ($row['is_refound'] == 0) {
                                  if ($row['shipment'] != 'take_away') {
                                    if (!isset($processed_transactions_online[$id])) {
                                        $processed_transactions_online[$id] = [];
                                    }
                                    if (!in_array($row['so_id'], $processed_transactions_online[$id])) {
                                        $grouped[$id]['vtotal_payment_amount_online_include_discount'] += $row['payment_amount_plus_tax'];
                                        $processed_transactions_online[$id][] = $row['so_id'];
                                    }
                                  }  

                                  if ($row['shipment'] == 'take_away') {
                                    if (!isset($processed_transactions_offline[$id])) {
                                        $processed_transactions_offline[$id] = [];
                                    }
                                    if (!in_array($row['so_id'], $processed_transactions_offline[$id])) {
                                        $grouped[$id]['vtotal_payment_amount_offline_include_discount'] += $row['payment_amount_plus_tax'];
                                        $processed_transactions_offline[$id][] = $row['so_id'];
                                    }
                                  } 
                                } 

                            }

                            // Gabungkan data JSON 2 ke $grouped
                            foreach ($rows2 as $row) {
                                $id = $row['outlet_id'];

                                if (!isset($grouped[$id])) {
                                    $grouped[$id] = [
                                        "voutlet_id"                                     => $row['outlet_id'], 
                                        "voutlet_address"                                => $row['outlet_address'],
                                        "vtotal_payment_amount"                          => 0,
                                        "vtotal_qty"                                     => 0,
                                        "vtotal_transaction"                             => 0,
                                        "vtotal_transaction_refund"                      => 0,
                                        "vtotal_discount"                                => 0,
                                        "vtotal_payment_amount_include_discount"         => 0,
                                        "vtotal_payment_amount_online_include_discount"  => 0,
                                        "vtotal_payment_amount_offline_include_discount" => 0,
                                        "vfee_online_order"                              => 0,
                                        "vtotal_discount_item"                           => 0,
                                        "vtotal_loss_all_item_do"                        => 0,
                                        "vtotal_loss_all_item_di"                        => 0,
                                    ];
                                }

                                if ($row['doctype'] == 'DO') {
                                  $grouped[$id]['vtotal_loss_all_item_do'] += (float)$row['total_loss_all_item'];
                                }
                                              
                                if ($row['doctype'] == 'DI') {
                                 $grouped[$id]['vtotal_loss_all_item_di'] += (float)$row['total_loss_all_item'];
                                }
                            }

         //===================================================================================================================//

                          foreach ($grouped as $list) {
                            if (strpos($outlet,",") == true) { 
                                 $rs1[] = [
                                    "outlet_id"                                     => $list['voutlet_id'],
                                    "outlet_address"                                => $list['voutlet_address'],
                                    "total_payment_amount"   => $list['vtotal_payment_amount_include_discount'] + $list['vdiscount_amount'] + $list['vtotal_discount_item'],
                                    "total_qty"                                     => $list['vtotal_qty'],
                                    "total_transaction"                             => $list['vtotal_transaction'],
                                    "total_transaction_refund"                      => $list['vtotal_transaction_refund'],
                                    "total_discount"                                => $list['vdiscount_amount'] + $list['vtotal_discount_item'],
                                    "total_payment_amount_include_discount"         => $list['vtotal_payment_amount_include_discount'],
                                    "total_payment_amount_online_include_discount"  => $list['vtotal_payment_amount_online_include_discount'],
                                    "total_payment_amount_offline_include_discount" => $list['vtotal_payment_amount_offline_include_discount'],
                                    "fee_online_order"                              => $list['vtax_amount_online'] + $list['vfee_courier_online'],
                                    "total_discount_item"                           => $list['vtotal_discount_item'],
                                    "total_loss_all_item_do"                        => $list['vtotal_loss_all_item_do'],
                                    "total_loss_all_item_di"                        => $list['vtotal_loss_all_item_di'],  
                                  ];
                            }else{
                                $rs1 = [
                                    "outlet_id"                                     => $list['voutlet_id'],
                                    "outlet_address"                                => $list['voutlet_address'],
                                    "total_payment_amount"   => $list['vtotal_payment_amount_include_discount'] + $list['vdiscount_amount'] + $list['vtotal_discount_item'],
                                    "total_qty"                                     => $list['vtotal_qty'],
                                    "total_transaction"                             => $list['vtotal_transaction'],
                                    "total_transaction_refund"                      => $list['vtotal_transaction_refund'],
                                    "total_discount"                                => $list['vdiscount_amount'] + $list['vtotal_discount_item'],
                                    "total_payment_amount_include_discount"         => $list['vtotal_payment_amount_include_discount'],
                                    "total_payment_amount_online_include_discount"  => $list['vtotal_payment_amount_online_include_discount'],
                                    "total_payment_amount_offline_include_discount" => $list['vtotal_payment_amount_offline_include_discount'],
                                    "fee_online_order"                              => $list['vtax_amount_online'] + $list['vfee_courier_online'],
                                    "total_discount_item"                           => $list['vtotal_discount_item'],
                                    "total_loss_all_item_do"                        => $list['vtotal_loss_all_item_do'],
                                    "total_loss_all_item_di"                        => $list['vtotal_loss_all_item_di'],     
                                  ];
                            }        
                          } 

                      
                          $query2  ="/*-- pendapatan detail 2--*/
                                  SELECT
                                     o.id as outlet_id, o.outlet_address, tto.payment_method, pmm.payment_name, tto.id, tto.payment_amount_plus_tax
                                      
                                    FROM tenant_transaction_order tto
                                     JOIN outlet o on tto.outlet_id=o.id
                                     JOIN payment_method_mitra pmm on tto.payment_method=pmm.id
                                           
                                    WHERE tto.is_refound = 0
                                        AND o.id IN (?)
                                        AND (? IS NULL OR ? = '' OR tto.created_by = ?)
                                        AND (? IS NULL OR ? = '' OR tto.shipment = ?)
                                        AND (
                                            (? IS NOT NULL AND ? != '' AND tto.transaction_date >= ? AND tto.transaction_date <= ?)
                                            OR (? IS NULL OR ? = '')
                                        )
                                      ORDER BY o.id ASC
                                      ";
                          
                          $params3 = [
                                      $outlet,
                                      // filter cashier
                                      $user_cashier_id, $user_cashier_id, $user_cashier_id,
                                      // filter shipment
                                      $shipment, $shipment, $shipment,
                                      // tanggal range
                                      $firstDate, $lastDate, $firstDate, $lastDate,
                                      // fallback tanggal kosong
                                      $firstDate, $lastDate
                                  ];

                          $rows = $this->m_model->execSQL($query2, $params3)->result_array();
                          // $final_sql = get_interpolated_query($this->db, $query2, $params3);
                            
                          
        //===================================================================================================================//
                           
                            // olah di PHP
                            $groupeddtl = [];
                            foreach ($rows as $row) {
                                $outletId    = $row['outlet_id'];
                                $outletAddress = $row['outlet_address'];
                                $paymentMethod = $row['payment_method'];
                                $paymentName   = $row['payment_name'];

                                if (!isset($groupeddtl[$outletId][$paymentMethod])) {
                                    $groupeddtl[$outletId][$paymentMethod] = [
                                        'outlet_id'            => $outletId,
                                        'outlet_address'       => $outletAddress,
                                        'payment_method'       => $paymentMethod,
                                        'payment_name'         => $paymentName,
                                        'total_transaction'    => 0,
                                        'total_payment_amount' => 0,
                                    ];
                                }

                                $groupeddtl[$outletId][$paymentMethod]['total_transaction'] += 1;
                                $groupeddtl[$outletId][$paymentMethod]['total_payment_amount'] += $row['payment_amount_plus_tax'];
                            }

                            // kalau mau flat array
                            
                            foreach ($groupeddtl as $list) {
                                foreach ($list as $summary) {
                                    $rs2[] = $summary;
                                }
                            }
                    
        //===================================================================================================================//    

          if (strpos($outlet,",") == true) {
                // $rs1 =  $this->m_model->execSQL($query)->result_array();
                //$rs2 =  $this->m_model->execSQL($query2)->result_array();
              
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
                // $rs1 =  $this->m_model->execSQL($query)->row();
                //$rs2 =  $this->m_model->execSQL($query2)->result_array();
                
                //=================================Array Parent Child Tanpa Field Yang Sama=======================================//
                if (!empty($rs1)){
                  $temp = [];
                  foreach($rs2 as $ll){
                      if($ll['outlet_id']==$rs1['outlet_id']){
                          $temp[] = $ll; 
                      }
                  }

                  $l = [
                      "outlet_id"                                     => $rs1['outlet_id'],
                      "outlet_address"                                => $rs1['outlet_address'],
                      "total_payment_amount"                          => $rs1['total_payment_amount'],
                      "total_qty"                                     => $rs1['total_qty'],
                      "total_transaction"                             => $rs1['total_transaction'],
                      "total_transaction_refund"                      => $rs1['total_transaction_refund'],
                      "total_discount"                                => $rs1['total_discount'],
                      "total_payment_amount_include_discount"         => $rs1['total_payment_amount_include_discount'],
                      "total_payment_amount_online_include_discount"  => $rs1['total_payment_amount_online_include_discount'],
                      "total_payment_amount_offline_include_discount" => $rs1['total_payment_amount_offline_include_discount'],
                      "fee_online_order"                              => $rs1['fee_online_order'],
                      "total_discount_item"                           => $rs1['total_discount_item'],
                      "total_loss_all_item_do"                        => $rs1['total_loss_all_item_do'],
                      "total_loss_all_item_di"                        => $rs1['total_loss_all_item_di'],  
                      'childrens'                                     => $temp,
                  ];

                  $output = $l;
                  
                  $rs = $output; 
                } 
                //================================Array Parent Child Tanpa Field Yang Sama========================================// 
          }     

          break;                
          case "product":
              
              $query = "SELECT 
                            p.id as product_id, 
                            p.product_category as product_category_id,
                            CONCAT(
                                p.name,' ',ifnull(tti.case_discount,''),' ',
                                CASE WHEN ifnull(tti.discount_percent,0) = 0 THEN '' ELSE CONCAT(ifnull(tti.discount_percent,0) ,'%') END
                            ) as product_name, 
                            tti.case_discount, 
                            tti.discount_percent,
                            SUM(tti.quantity) total_qty_sold,
                            SUM(
                                CASE
                                    WHEN tti.bundling_qty = 0 THEN (tti.price * tti.quantity)
                                    ELSE (tti.price * tti.bundling_qty)
                                END
                            ) as total_payment_amount
                        FROM tenant_transaction_order tto
                        JOIN tenant_transaction_item tti ON tto.id = tti.id
                        JOIN outlet o ON tto.outlet_id = o.id
                        JOIN product p ON tti.product_id = p.id
                        JOIN product_category pc ON p.product_category = pc.id AND pc.non_stock = 0
                        WHERE 
                            (
                                (? != '' AND ? != '' AND tto.transaction_date >= ? AND tto.transaction_date <= ?)
                                OR (? = '' AND ? = '' AND tto.transaction_date <= NOW())
                            )
                            AND tto.is_refound = 0
                            AND o.id = ?
                            AND (? = '' OR tto.created_by = ?)
                            AND (? = '' OR tto.shipment = ?)
                            AND (
                                (? != '' AND ? = ''  AND p.id = ?)
                                OR (? = ''  AND ? != '' AND p.product_category = ?)
                                OR (? = ''  AND ? = '')
                                OR (? != '' AND ? != '' AND p.id = ? AND p.product_category = ?)
                            )
                        GROUP BY p.id, p.product_category, p.name, tti.case_discount, tti.discount_percent
                        ORDER BY tti.index
                        ";

              $params = [
                            // tanggal
                            $firstDate, $lastDate, $firstDate, $lastDate,
                            $firstDate, $lastDate,
                            // outlet
                            $outlet,
                            // cashier
                            $user_cashier_id, $user_cashier_id,
                            // shipment
                            $shipment, $shipment,
                            // produk & kategori
                            $product, $product_category, $product,
                            $product, $product_category, $product_category,
                            $product, $product_category,
                            $product, $product_category, $product, $product_category
                        ];

              
              $rs =  $this->m_model->execSQL($query, $params)->result_array(); 

              // $final_sql = get_interpolated_query($this->db, $query, $params);
          
          break;
          case "category":

              $query = "SELECT 
                          p.product_category AS product_category_id,
                          pc.product_category_name
                          
                      FROM tenant_transaction_order tto
                      JOIN tenant_transaction_item tti ON tto.id = tti.id
                      JOIN outlet o ON tto.outlet_id = o.id
                      JOIN product p ON tti.product_id = p.id
                      JOIN product_category pc ON p.product_category = pc.id AND pc.non_stock = 0
                      WHERE tto.is_refound = 0
                        AND o.id = ?
                        AND (? IS NULL OR ? = '' OR tto.created_by = ?)
                        AND (? IS NULL OR ? = '' OR tto.shipment = ?)
                      GROUP BY p.product_category, pc.product_category_name
                      ";

                      // Binding parameter array
              $params = [
                          $outlet,
                          $user_cashier_id, $user_cashier_id, $user_cashier_id, // filter cashier
                          $shipment, $shipment, $shipment // filter shipment
                         
                      ];
              
              $rs =  $this->m_model->execSQL($query, $params)->result_array(); 

          break;
          case "grafik":

              $query = "SELECT DAYNAME(CURDATE() - INTERVAL 6 DAY) AS day_name,
                               SUM(tto.payment_amount_plus_tax) AS total_payment_amount
                        FROM tenant_transaction_order tto
                        JOIN cash_reg cr ON tto.cash_register_id = cr.id
                        JOIN outlet o ON cr.outlet_id = o.id
                        WHERE DATE(tto.transaction_date) = CURDATE() - INTERVAL 6 DAY
                          AND tto.is_refound = 0
                          AND o.id = ?
                          AND (? IS NULL OR ? = '' OR tto.shipment = ?)

                        UNION ALL

                        SELECT DAYNAME(CURDATE() - INTERVAL 5 DAY),
                               SUM(tto.payment_amount_plus_tax)
                        FROM tenant_transaction_order tto
                        JOIN cash_reg cr ON tto.cash_register_id = cr.id
                        JOIN outlet o ON cr.outlet_id = o.id
                        WHERE DATE(tto.transaction_date) = CURDATE() - INTERVAL 5 DAY
                          AND tto.is_refound = 0
                          AND o.id = ?
                          AND (? IS NULL OR ? = '' OR tto.shipment = ?)

                        UNION ALL

                        SELECT DAYNAME(CURDATE() - INTERVAL 4 DAY),
                               SUM(tto.payment_amount_plus_tax)
                        FROM tenant_transaction_order tto
                        JOIN cash_reg cr ON tto.cash_register_id = cr.id
                        JOIN outlet o ON cr.outlet_id = o.id
                        WHERE DATE(tto.transaction_date) = CURDATE() - INTERVAL 4 DAY
                          AND tto.is_refound = 0
                          AND o.id = ?
                          AND (? IS NULL OR ? = '' OR tto.shipment = ?)

                        UNION ALL

                        SELECT DAYNAME(CURDATE() - INTERVAL 3 DAY),
                               SUM(tto.payment_amount_plus_tax)
                        FROM tenant_transaction_order tto
                        JOIN cash_reg cr ON tto.cash_register_id = cr.id
                        JOIN outlet o ON cr.outlet_id = o.id
                        WHERE DATE(tto.transaction_date) = CURDATE() - INTERVAL 3 DAY
                          AND tto.is_refound = 0
                          AND o.id = ?
                          AND (? IS NULL OR ? = '' OR tto.shipment = ?)

                        UNION ALL

                        SELECT DAYNAME(CURDATE() - INTERVAL 2 DAY),
                               SUM(tto.payment_amount_plus_tax)
                        FROM tenant_transaction_order tto
                        JOIN cash_reg cr ON tto.cash_register_id = cr.id
                        JOIN outlet o ON cr.outlet_id = o.id
                        WHERE DATE(tto.transaction_date) = CURDATE() - INTERVAL 2 DAY
                          AND tto.is_refound = 0
                          AND o.id = ?
                          AND (? IS NULL OR ? = '' OR tto.shipment = ?)

                        UNION ALL

                        SELECT DAYNAME(CURDATE() - INTERVAL 1 DAY),
                               SUM(tto.payment_amount_plus_tax)
                        FROM tenant_transaction_order tto
                        JOIN cash_reg cr ON tto.cash_register_id = cr.id
                        JOIN outlet o ON cr.outlet_id = o.id
                        WHERE DATE(tto.transaction_date) = CURDATE() - INTERVAL 1 DAY
                          AND tto.is_refound = 0
                          AND o.id = ?
                          AND (? IS NULL OR ? = '' OR tto.shipment = ?)

                        UNION ALL

                        SELECT DAYNAME(CURDATE()),
                               SUM(tto.payment_amount_plus_tax)
                        FROM tenant_transaction_order tto
                        JOIN cash_reg cr ON tto.cash_register_id = cr.id
                        JOIN outlet o ON cr.outlet_id = o.id
                        WHERE DATE(tto.transaction_date) = CURDATE()
                          AND tto.is_refound = 0
                          AND o.id = ?
                          AND (? IS NULL OR ? = '' OR tto.shipment = ?)
                        ";

              $params = [
                            $outlet, $shipment, $shipment, $shipment,
                            $outlet, $shipment, $shipment, $shipment,
                            $outlet, $shipment, $shipment, $shipment,
                            $outlet, $shipment, $shipment, $shipment,
                            $outlet, $shipment, $shipment, $shipment,
                            $outlet, $shipment, $shipment, $shipment,
                            $outlet, $shipment, $shipment, $shipment
                        ];

              //var_dump($query);
              $rs['items'] =  $this->m_model->execSQL($query, $params)->result_array();
              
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
             'message'  => 'data tidak ditemukan / range date maximal '.$rangedate,
             'data'     => [],
          ];
      }
        
        // var_dump($final_sql);
        $this->response($result, REST_Controller::HTTP_OK);      
    }

    function export_excel_get()
    {
        $case_or = $this->input->get('case');

        $case = safeStr($this->input->get('case'));
        $outlet = safeInt($this->input->get('outlet'));
        $user_cashier_id = safeStr($this->input->get('user_cashier_id'));
        $product = safeStr($this->input->get('product'));
        $product_category = safeStr($this->input->get('product_category'));
        $firstDate = safeStr($this->input->get('firstdate'));
        $lastDate  = safeStr($this->input->get('lastdate'));

        // Tambahkan jam jika tidak kosong
        if ($firstDate !== '') {
            $firstDate .= ' 00:00:00';
        }
        if ($lastDate !== '') {
            $lastDate .= ' 23:59:59';
        }
      
        switch ($case_or) {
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
                           WHEN $user_cashier_id != '' or $user_cashier_id != null THEN cr.open_by = $user_cashier_id
                           WHEN $user_cashier_id = '' or $user_cashier_id = null THEN cr.open_by = cr.open_by
                       END 
                        AND   
                        cr.outlet_id = '".$outlet."' and
                        CASE 
                             WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= $firstDate AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= $lastDate
                             WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                        END";
            
            $data['data'] =  $this->m_model->execSQL($query)->result_array();
            
            $this->load->view('api_report/report/v_excel_so', $data);            
                 
          break;
          case "product":
            $query .= "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as ";
            $query .= "SELECT * 
                       FROM ( 
                               SELECT CASE 
                                   WHEN $firstDate != '' then $firstDate
                                   WHEN $firstDate = '' then DATE(NOW())
                               END as start_date, 
                               CASE 
                                   WHEN $lastDate != '' then $lastDate
                                   WHEN $lastDate = '' then DATE(NOW())
                               END as end_date,

                          $outlet as outlet_id, ItemCode as product_id, ItemName as product_name, Credit as sold, ifnull(sum(Beginning+Debit-Credit),0) as balance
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') < $firstDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') < NOW()
                                       END
                                       AND  
                                       o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(it.Date, '%Y-%m-%d') < $firstDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') < NOW()
                                     END
                                     AND
                                     o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d') < $firstDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') < NOW()
                                       END
                                       AND   
                                       o.id = $outlet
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
                                      WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d') < $firstDate
                                      WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') < NOW()
                                     END
                                     AND   
                                     o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') < $firstDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') < NOW()
                                     END
                                      AND 
                                     tto.is_refound = 0 AND
                                     o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(id.Date, '%Y-%m-%d') >= $firstDate AND STR_TO_DATE(id.Date, '%Y-%m-%d') <= $lastDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                     AND     
                                     o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(it.Date, '%Y-%m-%d') >= $firstDate AND STR_TO_DATE(it.Date, '%Y-%m-%d') <= $lastDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                     AND
                                     o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d') >= $firstDate AND STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d') <= $lastDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                       END
                                       AND     
                                       o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d') >= $firstDate AND STR_TO_DATE(opol.po_received_date, '%Y-%m-%d') <= $lastDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                     AND    
                                     o.id = $outlet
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
                                         WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= $firstDate AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= $lastDate
                                         WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= NOW() AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                                     END
                                      AND
                                     tto.is_refound = 0 AND
                                     o.id = $outlet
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
                                 WHEN $firstDate != ''and $lastDate != '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') >= $firstDate AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') <= $lastDate
                                 WHEN $firstDate = ''and $lastDate = '' then STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= NOW()
                             END
                             AND    
                             tto.is_refound = 0 AND
                             o.id = $outlet AND
                            CASE 
                                 WHEN $user_cashier_id != '' or $user_cashier_id != null THEN cr.open_by = $user_cashier_id
                                 WHEN $user_cashier_id = '' or $user_cashier_id = null THEN cr.open_by = cr.open_by
                            END
                            AND    
                            CASE 
                             WHEN $product != '' and $product_category = '' THEN p.id = $product
                             WHEN $product = '' and $product_category != '' THEN p.product_category = $product_category
                             WHEN $product = '' and $product_category = '' THEN p.id=p.id and p.product_category=p.product_category
                             WHEN $product != '' and $product_category != '' THEN p.id = $product and p.product_category = $product_category
                            END
                          group by p.id, p.product_category, p.name, u.first_name
                        ) as y
                        left join Temp t on t.product_id = y.product_id";
                 
            //$query2 = "SELECT * FROM Temp";                      
            
            //$rs =  $this->m_model->execSQL($query2)->result_array();
            // var_dump($query1);

            $data['data'] =  $this->m_model->execSQL($query1)->result_array();
            
            $this->load->view('api_report/report/v_excel_product', $data);
            
            $sql5 = "DROP TABLE Temp";
            $this->m_model->execSQL($sql5);
      
              
          break;            
        }
            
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
                           STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') >= ? AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') <= ? and
                           o.id = ? and opo.doctype = 'PO' and aopolf.step = 1              
                        ) as total_payment_amount

                      FROM outlet_purchase_order opo
                       JOIN outlet_purchase_order_log opol on opol.id=opo.id
                       JOIN outlet o on opo.outlet_id=o.id
                       join payment_method pm on opo.payment_method_id=pm.id
                       left join actor aopolf on opol.payment_verificator_id=aopolf.id
                    where 
                        STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') >= ? AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') <= ? and
                        o.id = ? and opo.doctype = 'PO' and aopolf.step = 1     
                ORDER by opo.purchase_date DESC";

                // Bind parameters
        $params = [$firstDate, $lastDate, $outlet, $firstDate, $lastDate, $outlet];

        $rs =  $this->m_model->execSQL($query, $params)->result_array();
        
      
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
                         opo.outlet_id = ? and
                         ifnull(aopolf.step,0) = 1 AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= ?
                  ) as x
                   group by x.purchase_day";

                $this->m_model->execSQL($query, [$outlet, $firstDate, $lastDate]);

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
                               opo.outlet_id = ? and 
                               STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') <= ?
                            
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
                               opo.outlet_id = ? and
                               STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(opol.po_verification_date, '%Y-%m-%d %H:%i:%s') <= ?
                            
                            group by w.warehouse_name  

                      ) as x 
                    Group by x.Warehouse_Name
                    ORDER BY x.Total DESC";     
        


            $data['dataSekretaris'] = $this->m_model->execSQL($query, [$outlet, $firstDate, $lastDate, $outlet, $firstDate, $lastDate])->result_array();
            $data['fieldSekretaris'] = $this->m_model->execSQL($query, [$outlet, $firstDate, $lastDate, $outlet, $firstDate, $lastDate])->list_fields();                   
           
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

  
  
}