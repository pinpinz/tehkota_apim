<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Lookup extends REST_Controller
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
	                $sibling['children'] = $fnBuilder($grouped[$id]);
	            }
	            $siblings[$k] = $sibling;
	        }
	        return $siblings;
	    };

	    return $fnBuilder($grouped[0]);
	}

	function database_get()
	{
          $rs[] = [
					'database'	=> $this->db->database,
				   ];

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

    function cash_reg_get()
	{     
		  $outlet = $this->input->get('outlet');
		  $user = $this->input->get('user');
          $query = "SELECT cr.*, u.first_name, u.lastname, ur.term, 
	                 case ifnull(cr.close_by,0) 
	                   when 0 then 'CASH REG TERBUKA'
	                   else 'CASH REG TERTUTUP'
	                 end as cash_reg_status
                    FROM cash_reg cr
                     join user u on cr.open_by = u.id
                     join user_role ur on u.role = ur.id
                    where  
                      CASE
	                    WHEN '".$user."' != '' THEN cr.open_by = '".$user."' ELSE cr.open_by=cr.open_by 
	                  END
                       AND 
                      CASE
                       WHEN '".$outlet."' != '' THEN cr.outlet_id = '".$outlet."' ELSE cr.outlet_id=cr.outlet_id 
                      END";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

   function campaign_get()
	{
          $case = $this->input->get('case');
          $outlet = $this->input->get('outlet');
          

	            $query = "SELECT id as campaign_id, 
	                      case 
	                       when case_discount = 'bundling' then
	                        campaign_name
                           when case_discount != 'bundling' then
	                        concat('#',ifnull(campaign_code,''),'# ',ifnull(discount_percent,''),'% ',campaign_name) 
	                       end as campaign_name, 
	                     start_date, end_date, outlet_id, is_assign_to_all_outlet, discount_percent, case_discount
	                       FROM campaign 
	                       WHERE 
	                        STR_TO_DATE(start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
	                        is_active = 1 and 
	                        doctype = '".$case."' and
	                        CASE
	                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = outlet_id
	                          WHEN is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', outlet_id) > 0
	                        END
	                        ";

	            $rs =  $this->m_model->execSQL($query)->result_array();
            

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

    function campaign_detail_get()
	{
		  $case = $this->input->get('case');
          $case_discount = $this->input->get('case_discount');
          $outlet = $this->input->get('outlet');
          $campaign = $this->input->get('campaign');
          $shipment = $this->input->get('shipment');

          $lastDate = date('Y-m-d H:i:s');

          if ($case == 'so'){
              
	          $query0 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp_vcpa as 
	                  select vpcpa.* 
	                    from outlet o 
	                     join reg_districts rd on o.id_district=rd.id
	                     join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies
	                   where o.id ='".$outlet."'";

	          $this->m_model->execSQL($query0);

          		 $cmbWarehouse = $outlet;

			     $queryB1 = "SET @Balance_last_in =
			                     (SELECT Balance_last_in
			                           FROM outlet_product_stock_cutoff 
			                             WHERE id in (SELECT MAX(id) FROM outlet_product_stock_cutoff))";

			     $queryB2 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as
		                  select ItemCode, ItemName, ifnull(sum(Beginning+Debit-Credit),0) as Balance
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
		                                 STR_TO_DATE(ops.Balance_last_in, '%Y-%m-%d %H:%i:%s') <= now() AND
		                                 o.id = '$cmbWarehouse' AND
		                                 CASE
		                                    WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
		                                 END
		                              group by p.id, o.id                                        

		                          UNION ALL 

		                            /*---------------------------------------------------------------------------------------*/ 
		                            /*---MUTASI TRANSAKSI  tanpa SO----------------------------------------------------------*/ 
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
		                                join product_category pc on p.product_category=pc.id and pc.non_stock=0
		                                join outlet o on o.id=id.WarehouseID
		                                left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
		                              where 
		                                 id.Void = 0 AND
		                                 CASE 
		                                   WHEN ifnull(ops.Balance_last_in,0) != 0 THEN
		                                    STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') > ops.Balance_last_in AND STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= now()
		                                   else
		                                    STR_TO_DATE(id.Date, '%Y-%m-%d %H:%i:%s') <= now()
		                                 END
		                                 AND   
		                                 o.id = '$cmbWarehouse' AND
		                                 CASE
		                                    WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
		                                 END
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
		                              join product_category pc on p.product_category=pc.id and pc.non_stock=0
		                              JOIN outlet o on itd.WarehouseID=o.id
		                              left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
		                            where 
		                               it.Void = 0 AND
		                               CASE 
		                                 WHEN ifnull(ops.Balance_last_in,0) != 0 THEN 
		                                   STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') > ops.Balance_last_in AND STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') <= now()
		                                 else
		                                   STR_TO_DATE(it.Date, '%Y-%m-%d %H:%i:%s') <= now()
		                                END
		                                AND  
		                               o.id = '$cmbWarehouse' AND
		                                 CASE
		                                    WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
		                                 END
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
		                                join product_category pc on p.product_category=pc.id and pc.non_stock=0
		                                join outlet o on o.id_mao=mao.id
		                                join user u on mao.id_user=u.id
		                                left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
		                              where 
		                                 /*REVIEW YA..*/
		                                 mao.submission_accepted = 1 AND
		                                CASE 
		                                  WHEN ifnull(ops.Balance_last_in,0) != 0 THEN
		                                    STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') > ops.Balance_last_in AND STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') <= now()
		                                  else
		                                     STR_TO_DATE(mao.shipping_arrival_date, '%Y-%m-%d %H:%i:%s') <= now()
		                                END
		                                AND 
		                                 o.id = '$cmbWarehouse' AND
		                                 CASE
		                                    WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
		                                 END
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
		                               join product_category pc on p.product_category=pc.id and pc.non_stock=0
		                               join outlet_purchase_order opo on opoi.po_id=opo.id
		                               join outlet_purchase_order_log opol on opol.id=opo.id
		                               JOIN actor aopol on opol.po_verificator_id=aopol.id
		                               JOIN outlet o on opo.outlet_id=o.id
		                               left join outlet_product_stock_onlycaseso ops on ops.ItemCode=p.id and ops.Outlet=o.id
		                             where 
		                               
		                               aopol.step = 1 AND opo.doctype='PO' and ifnull(opol.pending_act,0) = 5 and /*ifnull(opol.setteled,0) = 1 and dipakai nanti outlet konfirmasi barang diterima*/  
		                                CASE 
		                                 WHEN ifnull(ops.Balance_last_in,0) != 0 THEN
		                                   STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') > ops.Balance_last_in AND STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') <= now() 
		                                 else
		                                   STR_TO_DATE(opol.po_received_date, '%Y-%m-%d %H:%i:%s') <= now()
		                                END
		                                AND 
		                               o.id = '$cmbWarehouse' AND
		                              CASE
		                               WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
		                              END 
		                               group by p.id, o.id
		                               
		                        /*====================================================================================*/
		                         /*........TANPA UNION TABLE SO YA............*/
		                        /*====================================================================================*/       
		                                  
		                      ) as x 
		                      Group by x.ItemCode, x.WarehouseCode
		                    ) as y
		                    Group by y.ItemCode, y.WarehouseCode";

			                    
			               $this->m_model->execSQL($queryB1);
			               $this->m_model->execSQL($queryB2);

          }else if ($case == 'po'){

	          $query0 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp_vcpa as 
	                  select vpcpa.* 
	                    from outlet o 
	                     join reg_districts rd on o.id_district=rd.id
	                     join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies
	                   where o.id ='".$outlet."'";

	          $this->m_model->execSQL($query0);          	

	         $queryz = "SELECT w.id as warehouse_id, w.warehouse_name as warehouse_name 
		               from outlet o
		                /*select * 
		                from warehouse_ploting wp*/
		               /******************mencari kecamatan warehouse ploting dengan user gudang*****************/
		                join warehouse_ploting wp on wp.id_reg_districts=o.id_district
		                join warehouse w on wp.id_warehouse=w.id
		                join user_internal ui on w.warehouse_manager_id=ui.id
		                join actor awp on wp.ac_sekertaris=awp.id
		             WHERE 
		              awp.step = 1 and o.id='".$outlet."'";

	         $rs = $this->m_model->execSQL($queryz)->row();
             $cmbWarehouse = $rs->warehouse_id;

		     $queryB1 = "SET @Balance_last_in =
		                     (SELECT Balance_last_in
		                           FROM warehouse_product_stock_cutoff 
		                             WHERE id in (SELECT MAX(id) FROM warehouse_product_stock_cutoff))";

		     $queryB2 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as
                  select ItemCode, ItemName, ifnull(sum(Beginning+Debit-Credit),0) as Balance
                      FROM (
                         
                      select ItemCode, ItemName, WarehouseCode, Unit, SUM(Beginning) as Beginning, SUM(Debit) as Debit, SUM(Credit) as Credit from (
                          
                        /*-------------------------------------------------------------------------------------------*/
                        /*---SALDO AWAL------------------------------------------------------------------------------*/
                        /*-------------------------------------------------------------------------------------------*/

                        /*-- Stock Terakhir di closing --*/
                          select p.id as ItemCode, p.name as ItemName, w.id as WarehouseCode, p.product_unit as Unit,
                               sum(wps.Balance) as Beginning, 0 as Debit, 0 as Credit
                              
                          from
                            warehouse_product_stock_cutoff wps
                            join product p on wps.ItemCode=p.id
                            join warehouse w on wps.Warehouse=w.id

                          where 
                             STR_TO_DATE(wps.Balance_last_in, '%Y-%m-%d %H:%i:%s') <= now() AND
                             w.id = '$cmbWarehouse' AND
                             CASE
                                WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
                             END
                          group by p.id, w.id    
                      
                      UNION ALL

                        /*---------------------------------------------------------------------------------------*/ 
                        /*---MUTASI TRANSAKSI--------------------------------------------------------------------*/ 
                        /*---------------------------------------------------------------------------------------*/
                          
                        /*-- Item Adjustment (+/-) */   
                        select p.id as ItemCode, p.name as ItemName, w.id as WarehouseCode, p.product_unit as Unit,
                             0 as Beginning, 
                             sum(case when wp.stock >= 1  then wp.stock else 0 end) as Debit, 
                             sum(case when wp.stock <= -1 then (wp.stock * -1) else 0 end) as Credit
                        from 
                          warehouse_product wp
                           join product p on wp.product_id = p.id
                           join warehouse w on wp.warehouse_id=w.id
                        where 
                          wp.is_active = 1 AND 
                           CASE 
                                 WHEN ifnull(@Balance_last_in,0) != 0 THEN
                                   STR_TO_DATE(wp.arrival_date, '%Y-%m-%d %H:%i:%s') > @Balance_last_in AND STR_TO_DATE(wp.arrival_date, '%Y-%m-%d %H:%i:%s') <= now()
                                 else
                                   STR_TO_DATE(wp.arrival_date, '%Y-%m-%d %H:%i:%s') <= now()
                           END
                          AND
                          w.id = '$cmbWarehouse' AND
                          CASE
                           WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
                          END
                        group by p.id, w.id

                      UNION ALL

                        /*-- Outlet Purchase Return/Order (+/-) */ 
                        select p.id as ItemCode, p.name as ItemName, w.id as WarehouseCode, p.product_unit as Unit,
                             0 as Beginning,
                             sum(case when opo.basestock = 1  then opoi.qty else 0 end) as Debit, 
                             sum(case when opo.basestock = -1 then opoi.qty else 0 end) as Credit

                        from
                          outlet_purchase_order_item opoi
                           join product p on opoi.product_id=p.id
                           join outlet_purchase_order opo on opoi.po_id=opo.id
                           join outlet_purchase_order_log opol on opol.id=opo.id
                           LEFT JOIN actor aopof on opol.payment_verificator_id=aopof.id
                           JOIN warehouse w on opo.warehouse_id=w.id
                         where 
                           ( (opo.doctype = 'PR') OR (opo.doctype = 'PO') ) AND
                            ifnull(aopof.step,0) != 2 AND
                             CASE 
                                 WHEN ifnull(@Balance_last_in,0) != 0 THEN
                                   STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') > @Balance_last_in AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= now()
                                 else
                                   STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= now()
                             END
                            AND
                           /*OPSINYA NANTI BISA DICEK KETIKA ADA PO SEBELUM DI VERIFIKASI MAKA STOK YANG DILIHAT DI OUTLET SUDAH TERPOTONG*/
                           w.id = '$cmbWarehouse' AND
                           CASE
                            WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
                           END
                          group by p.id, w.id   

                      
                      UNION ALL
                       

                        /*-- Item Transfer In/Out (+/-) */ 
                        select p.id as ItemCode, p.name as ItemName, w.id as WarehouseCode, p.product_unit as Unit,
                             0 as Beginning, 
                             sum(case when itd.BaseStock = 1  then itd.QtyBase else 0 end) as Debit, 
                             sum(case when itd.BaseStock = -1 then itd.QtyBase else 0 end) as Credit
                        from 
                         titemtransferdtl itd
                          join product p on itd.ItemID=p.id
                          JOIN warehouse w on itd.WarehouseID=w.id
                        where 
                           itd.Void = 0 AND 
                              CASE 
                                 WHEN ifnull(@Balance_last_in,0) != 0 THEN
                                   STR_TO_DATE(itd.Date, '%Y-%m-%d %H:%i:%s') > @Balance_last_in AND STR_TO_DATE(itd.Date, '%Y-%m-%d %H:%i:%s') <= now()
                                 else
                                   STR_TO_DATE(itd.Date, '%Y-%m-%d %H:%i:%s') <= now()
                              END
                           AND
                           w.id = '$cmbWarehouse' AND
                           CASE
                            WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
                           END
                          group by p.id, w.id 



                      UNION ALL

                      /*-- MAO (-) */ 
                      select p.id as ItemCode, p.name as ItemName, w.id as WarehouseCode, p.product_unit as Unit,
                           0 as Beginning, 
                           0 as Debit, 
                           sum(maoip.qty) as Credit
                      from 
                       mitra_admission_order mao
                        join mitra_admission_order_item_paket maoip on maoip.mao_id=mao.id
                        join product p on maoip.product_id=p.id
                        JOIN warehouse w on mao.warehouse_id=w.id
                        join user u on mao.id_user=u.id
                      where 
                         /*REVIEW YA..*/
                         mao.submission_accepted = 1 AND
                            CASE 
                                 WHEN ifnull(@Balance_last_in,0) != 0 THEN
                                   STR_TO_DATE(mao.order_date, '%Y-%m-%d %H:%i:%s') > @Balance_last_in AND STR_TO_DATE(mao.order_date, '%Y-%m-%d %H:%i:%s') <= now()
                                 else
                                   STR_TO_DATE(mao.order_date, '%Y-%m-%d %H:%i:%s') <= now()
                            END
                            
                          AND
                         w.id = '$cmbWarehouse' AND
                         CASE
                            WHEN '$cmbitemID' != '' THEN p.id = '$cmbitemID' ELSE p.id=p.id 
                         END
                        group by p.id, w.id 
                                                 
                                  
                      ) as x 
                     Group by x.ItemCode, x.WarehouseCode
                    ) as y
                    Group by y.ItemCode, y.WarehouseCode";
		               
		      
		          $this->m_model->execSQL($queryB1);
		          $this->m_model->execSQL($queryB2);

          } 

          switch ($case_discount) {
         	case "diskon":

                    $query = "SET @arr_product_id = (SELECT product_id
                                                       FROM campaign 
                                                      WHERE 
                                                        STR_TO_DATE(start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
                                                        is_active = 1 and 
                                                        doctype = '".$case."' and
                                                        case_discount = 'diskon' and
                                                        CASE
								                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = outlet_id
								                          WHEN is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', outlet_id) > 0
								                        END 
								                        and
                                                        id = '".$campaign."')";

                    $queryz = "SET @arr_product_category_id = (SELECT product_category_id
		                                                       FROM campaign 
		                                                      WHERE 
		                                                        STR_TO_DATE(start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                                        is_active = 1 and 
		                                                        doctype = '".$case."' and
		                                                        case_discount = 'diskon' and
		                                                        CASE
										                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = outlet_id
										                          WHEN is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', outlet_id) > 0
										                        END 
										                        and
		                                                        id = '".$campaign."')";                                    
		                    

                    $query2 = "SELECT c.id as id, 0 as parent_id,
		                                '' as product_id, '' as product_name, '' as diskripsi, '' as price, '' as price_normal, '' as sell_price, '' as sell_price_online, '' as qty_max, '' as grand_total_min, '' as qty, '' as qty_conv_cup, '' as qty_conv_biang, '' as qty_conv_bubuk, '' as qty_conv_makanan,
		                                '' as image_media, c.id as campaign_id, c.campaign_name as campaign_name, '' as start_date, '' as end_date, c.discount_percent as discount_percent, '' as product_type, '' as non_stock, '' as Balance,
		                                '' as sold, '' as available, '' as limit_trans		 
		                                 
		                               FROM campaign c

					                   WHERE 
					                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                    c.is_active = 1 and 
		                                    c.case_discount = 'diskon' and
		                                    c.doctype = '".$case."' and
		                                    CASE
					                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
					                        END 
					                        AND
		                                    c.id = '".$campaign."'
                           

                                UNION ALL
                                
                                  SELECT * 
                                    FROM (
                                     SELECT id, parent_id,
		                                product_id,  product_name, diskripsi, price, price_normal, sell_price, sell_price_online, qty_max, grand_total_min, qty, qty_conv_cup, qty_conv_biang, qty_conv_bubuk, qty_conv_makanan,
		                                image_media, campaign_id, campaign_name, start_date, end_date, discount_percent, product_type, non_stock, Balance,
		                               ifnull(sold,0) as sold, (limit_trans - ifnull(sold,0)) as available, limit_trans

	                                  FROM(

		                                  SELECT '' as id, c.id as parent_id,
		                                    p.id as product_id, p.name as product_name, p.diskripsi, 
		                                      ((ifnull(tvcpa.up_price,0) + p.price) - (((ifnull(tvcpa.up_price,0) + p.price) * c.discount_percent) / 100)) as price,  

		                                        CASE
				                                  when '$case' = 'po' then 
                                                    (ifnull(tvcpa.up_price,0) + p.price)
				                                  when '$case' = 'so' then 
                                                     CASE
		                                             WHEN
		                                              '$shipment' = null or '$shipment' = '' then 
				                                       (ifnull(tvcpa.up_sell_price,0) + p.sell_price)  
		                                             WHEN 
		                                               '$shipment' = 'take_away' then
		                                               (ifnull(tvcpa.up_sell_price,0) + p.sell_price) 
		                                             WHEN 
		                                               '$shipment' != 'take_away' then   
				                                       (ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online)
		                                             end
                                               END as price_normal,

		                                    CASE
                                             WHEN
                                              '$shipment' = null or '$shipment' = '' then 
		                                       ((ifnull(tvcpa.up_sell_price,0) + p.sell_price) - (((ifnull(tvcpa.up_sell_price,0) + p.sell_price) * c.discount_percent) / 100))  
                                             WHEN 
                                               '$shipment' = 'take_away' then
                                               ((ifnull(tvcpa.up_sell_price,0) + p.sell_price) - (((ifnull(tvcpa.up_sell_price,0) + p.sell_price) * c.discount_percent) / 100)) 
                                             WHEN 
                                               '$shipment' != 'take_away' then   
		                                       ((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) - (((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) * c.discount_percent) / 100))
                                             end as sell_price, 

                                             ((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) - (((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) * c.discount_percent) / 100)) as sell_price_online,

		                                    c.qty_max, c.grand_total_min, 1 as qty, p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk, p.qty_conv_makanan, 
		                                           CASE
				                                     when '$case' = 'po' then concat('".root_image()."', pm.image_media) 
				                                     when '$case' = 'so' then concat('".root_image()."', pm.image_media_outlet) 
				                                   END as image_media, 
				                                     c.id as campaign_id, c.campaign_name, c.start_date, c.end_date, c.discount_percent, p.product_type, pc.non_stock,
				                                       CASE
									                    WHEN 
									                     p.product_type = 'biang teh' THEN 1000000
									                    WHEN 
									                     p.product_type = 'etc' THEN 1000000  
									                    ELSE
									                      ifnull(t.Balance,0)
									                  END as Balance, 
		                                     CASE
				                                     when '$case' = 'po' then 
					                                                   (select COUNT(distinct opoi.product_id) as sold 					
				                                      					 from outlet_purchase_order_item opoi
				                                      					  JOIN outlet_purchase_order_log opol on opol.id=opoi.po_id
																	      join campaign c on opoi.campaign_id=c.id
																	      left join actor aopolf on opol.payment_verificator_id=aopolf.id
																	   where 
																	     c.case_discount = 'diskon' and
																	     c.id = '".$campaign."' and opoi.outlet_id='".$outlet."' and
																	     CASE
												                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
												                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
												                         END
												                         and ifnull(aopolf.step,0) != 2
												                         AND 
																	     opoi.doctype = 'PO' AND opoi.reff_id = 0)

				                                     when '$case' = 'so' then 
				                                      					  (select COUNT(distinct tti.product_id) as sold 					
                                                                            from tenant_transaction_item tti
                                                                             join cash_reg cr on tti.cash_register_id=cr.id
																		     join campaign c on tti.campaign_id=c.id
																		   where 
																		     c.case_discount = 'diskon' and
																		     c.id = '".$campaign."' and cr.outlet_id='".$outlet."' and
																		     CASE
													                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
													                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
													                         END
													                         AND 
																		     tti.is_refound=0) 
													END as sold,
													c.limit_trans				     
			                                     
		                                  FROM campaign c
		                                      join product p on (FIND_IN_SET (p.product_category, @arr_product_category_id) or FIND_IN_SET (p.id, @arr_product_id))
                                              join product_media pm on pm.product_id=p.id
		                                      join product_category pc on p.product_category=pc.id
		                                      join Temp t on t.ItemCode=p.id
		                                      LEFT JOIN Temp_vcpa tvcpa on (tvcpa.product_category = p.product_category or tvcpa.product_id = p.id)

						                  WHERE 
						                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                       CASE 
						                         WHEN '$case' = 'po' then p.is_sall_to_outlet = p.is_sall_to_outlet and 
						                                                  (p.is_sall_only_promo_ro = 1 or p.is_sall_only_promo_ro = 0)
						                         WHEN '$case' = 'so' then p.is_sall_to_outlet = 1 and 
						                                                  (p.is_sall_only_promo_outlet = 1 or p.is_sall_only_promo_outlet = 0)
						                       END 
						                        AND 
						                        p.published = 1 and
		                                        c.is_active = 1 and 
		                                        c.case_discount = 'diskon' and
		                                        c.doctype = '".$case."' and
		                                        CASE
					                          	  WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                              WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
					                            END  
					                            and
		                                        c.id = '".$campaign."'
		                            ) as z
		                          ) as zz 
                                  where zz.available > 0";
				   
				   //$rs = var_dump($query2);

                                 $this->m_model->execSQL($query);
                                 $this->m_model->execSQL($queryz); 
                   $recordset =  $this->m_model->execSQL($query2)->result_array();
                   $rs = $this->buildTree($recordset, 'parent_id', 'id');
         
            break;
            case "bundling":

                    $query2 = "SELECT c.id as id, 0 as parent_id,
		                                '' as product_id, '' as product_name, '' as diskripsi, '' as price, '' as price_normal, '' as sell_price, '' as sell_price_online, '' as qty_max, '' as grand_total_min, '' as qty, '' as qty_conv_cup, '' as qty_conv_biang, '' as qty_conv_bubuk, '' as qty_conv_makanan,
		                                '' as image_media, c.id as campaign_id, c.campaign_name as campaign_name, '' as start_date, '' as end_date, c.discount_percent as discount_percent, '' as product_type, '' as non_stock, '' as Balance,
		                                '' as sold, '' as available, '' as limit_trans		 
		                                 
		                               FROM campaign c

					                   WHERE 
					                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                    c.is_active = 1 and 
		                                    c.case_discount = 'bundling' and
		                                    c.doctype = '".$case."' and
		                                    CASE
					                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
					                        END  
					                        AND
		                                    c.id = '".$campaign."'
                           

                                UNION ALL
                                
                                  SELECT * 
                                    FROM (
                                     SELECT id, parent_id,
		                                product_id,  product_name, diskripsi, price, price_normal, sell_price, sell_price_online, qty_max, grand_total_min, qty, qty_conv_cup, qty_conv_biang, qty_conv_bubuk, qty_conv_makanan, 
		                                image_media, campaign_id, campaign_name, start_date, end_date, discount_percent, product_type, non_stock, Balance,
		                               ifnull(sold,0) as sold, (limit_trans - ifnull(sold,0)) as available, limit_trans

	                                  FROM(

		                                  SELECT '' as id, c.id as parent_id,
		                                    p.id as product_id, p.name as product_name, p.diskripsi, 
                                            
                                               CASE
				                                  when cib.price = 0 then
		                                             ifnull(cib.price,0) 
                                                  when cib.price != 0 then
                                                     ifnull(tvcpa.up_price,0) + cib.price 
                                               END as price,
                                               
                                               CASE
				                                  when '$case' = 'po' then 
                                                    (ifnull(tvcpa.up_price,0) + p.price)
				                                  when '$case' = 'so' then 
                                                    CASE
		                                             WHEN
		                                              '$shipment' = null or '$shipment' = '' then 
				                                       (ifnull(tvcpa.up_sell_price,0) + p.sell_price)  
		                                             WHEN 
		                                               '$shipment' = 'take_away' then
		                                               (ifnull(tvcpa.up_sell_price,0) + p.sell_price) 
		                                             WHEN 
		                                               '$shipment' != 'take_away' then   
				                                       (ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online)
		                                             end
                                               END as price_normal,       
                                               
                                            CASE
                                             WHEN
                                              '$shipment' = null or '$shipment' = '' then    
	                                               CASE
					                                  when cib.sell_price = 0 then
			                                             ifnull(cib.sell_price,0) 
	                                                  when cib.sell_price != 0 then
	                                                     ifnull(tvcpa.up_sell_price,0) + cib.sell_price 
	                                               END  
	                                         WHEN 
                                              '$shipment' = 'take_away' then   
	                                               CASE
					                                  when cib.sell_price = 0 then
			                                             ifnull(cib.sell_price,0) 
	                                                  when cib.sell_price != 0 then
	                                                     ifnull(tvcpa.up_sell_price,0) + cib.sell_price 
	                                               END 
	                                        WHEN 
                                              '$shipment' != 'take_away' then       
	                                               CASE
					                                  when cib.sell_price_online = 0 then
			                                             ifnull(cib.sell_price_online,0) 
	                                                  when cib.sell_price_online != 0 then
	                                                     ifnull(tvcpa.up_sell_price_online,0) + cib.sell_price_online 
	                                               END     
                                            END as sell_price,     

                                                   CASE
					                                  when cib.sell_price_online = 0 then
			                                             ifnull(cib.sell_price_online,0) 
	                                                  when cib.sell_price_online != 0 then
	                                                     ifnull(tvcpa.up_sell_price_online,0) + cib.sell_price_online 
	                                               END as sell_price_online,      

		                                      c.qty_max, c.grand_total_min, cib.qty, (p.qty_conv_cup * cib.qty) as qty_conv_cup, (p.qty_conv_biang * cib.qty) as qty_conv_biang, (p.qty_conv_bubuk * cib.qty) as qty_conv_bubuk, (p.qty_conv_makanan * cib.qty) as qty_conv_makanan, CASE
				                                     when '$case' = 'po' then concat('".root_image()."', pm.image_media) when '$case' = 'so' then concat('".root_image()."', pm.image_media_outlet) END as image_media, c.id as campaign_id, c.campaign_name, c.start_date, c.end_date, c.discount_percent, p.product_type, pc.non_stock, 
				                                      CASE
									                    WHEN 
									                     p.product_type = 'biang teh' THEN 1000000
									                    WHEN 
									                     p.product_type = 'etc' THEN 1000000  
									                    ELSE
									                      ifnull(t.Balance,0)
									                  END as Balance, 
		                                     CASE
				                                     when '$case' = 'po' then 
					                                                   (select COUNT(distinct opoi.product_id) as sold 					
				                                      					 from outlet_purchase_order_item opoi
				                                      					  JOIN outlet_purchase_order_log opol on opol.id=opoi.po_id
																	      join campaign c on opoi.campaign_id=c.id
																	      left join actor aopolf on opol.payment_verificator_id=aopolf.id
																	   where 
																	     c.case_discount = 'bundling' and
																	     c.id = '".$campaign."' and opoi.outlet_id='".$outlet."' and
																	     CASE
												                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
												                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
												                         END
												                         and ifnull(aopolf.step,0) != 2
												                         AND 
																	     opoi.doctype = 'PO' AND opoi.reff_id = 0)

				                                     when '$case' = 'so' then 
				                                      					  (select COUNT(distinct tti.product_id) as sold 					
				                                      					  	from tenant_transaction_item tti
                                                                             join cash_reg cr on tti.cash_register_id=cr.id
																		     join campaign c on tti.campaign_id=c.id
																		   where 
																		     c.case_discount = 'bundling' and
																		     c.id = '".$campaign."' and cr.outlet_id='".$outlet."' and
																		     CASE
													                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
													                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
													                         END
													                         AND 
																		     tti.is_refound=0) 
													END as sold,
													c.limit_trans				     
			                                     
		                                  FROM campaign c
		                                      join campaign_item_bundling cib on cib.campaign_id=c.id
		                                      join product p on cib.product_id=p.id
		                                      join product_media pm on pm.product_id=p.id
		                                      join product_category pc on p.product_category=pc.id
		                                      left join Temp t on t.ItemCode=p.id
		                                      LEFT JOIN Temp_vcpa tvcpa on (tvcpa.product_category = p.product_category or tvcpa.product_id = p.id)

						                  WHERE 
						                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
						                       CASE 
						                         WHEN '$case' = 'po' then p.is_sall_to_outlet = p.is_sall_to_outlet and 
						                                                  (p.is_sall_only_promo_ro = 1 or p.is_sall_only_promo_ro = 0)
						                         WHEN '$case' = 'so' then p.is_sall_to_outlet = 1 and 
						                                                  (p.is_sall_only_promo_outlet = 1 or p.is_sall_only_promo_outlet = 0)
						                       END 
						                        AND 
						                        p.published = 1 and
		                                        c.is_active = 1 and 
		                                        c.case_discount = 'bundling' and
		                                        c.doctype = '".$case."' and
		                                        CASE
						                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
						                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
						                        END 
					                            and
		                                        c.id = '".$campaign."'
		                            ) as z
		                          ) as zz 
                                  where zz.available > 0";
				   
				   //$rs = var_dump($query2);

                   $recordset =  $this->m_model->execSQL($query2)->result_array();
                   $rs = $this->buildTree($recordset, 'parent_id', 'id');

            break;
            case "voucher":

                    $query = "SET @arr_product_id = (SELECT product_id
                                                       FROM campaign 
                                                      WHERE 
                                                        STR_TO_DATE(start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
                                                        is_active = 1 and 
                                                        doctype = '".$case."' and
                                                        case_discount = 'voucher' and
                                                        CASE
								                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = c.outlet_id
								                          WHEN is_assign_to_all_outlet = 0 THEN outlet_id like '%".$outlet."%'
								                        END 
								                        and
                                                        id = '".$campaign."')";

                     $query2 = "SELECT c.id as id, 0 as parent_id,
		                                '' as product_id, '' as product_name, '' as diskripsi, '' as price, '' as price_normal, '' as sell_price, '' as sell_price_online, '' as qty_max, '' as grand_total_min, '' as qty, '' as qty_conv_cup, '' as qty_conv_biang, '' as qty_conv_bubuk, '' as qty_conv_makanan,
		                                '' as image_media, c.id as campaign_id, c.campaign_name as campaign_name, '' as start_date, '' as end_date, c.discount_percent as discount_percent,
		                                '' as sold, '' as available, '' as limit_trans		 
		                                 
		                               FROM campaign c

					                   WHERE 
					                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                    c.is_active = 1 and 
		                                    c.case_discount = 'voucher' and
		                                    c.doctype = '".$case."' and
		                                    CASE
					                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
					                        END  
					                        AND
		                                    c.id = '".$campaign."'
                           
                                UNION ALL

		                           SELECT * 
		                                    FROM (
		                                     SELECT id, parent_id,
				                                product_id,  product_name, diskripsi, price, price_normal, sell_price, sell_price_online, qty_max, grand_total_min, qty, qty_conv_cup, qty_conv_biang, qty_conv_bubuk, qty_conv_makanan,
				                                image_media, campaign_id, campaign_name, start_date, end_date, discount_percent,
				                               ifnull(sold,0) as sold, (limit_trans - ifnull(sold,0)) as available, limit_trans

			                                  FROM(

				                                  SELECT '' as id, c.id as parent_id,
				                                    p.id as product_id, p.name as product_name, p.diskripsi, (p.price - ((p.price * c.discount_percent) / 100)) as price, p.price as price_normal, 

                                                  CASE
								                   WHEN
								                    '$shipment' = null or '$shipment' = '' then 
				                                       (p.sell_price - ((p.sell_price * c.discount_percent) / 100))
				                                   WHEN 
                   									'$shipment' = 'take_away' then  
                   									   (p.sell_price - ((p.sell_price * c.discount_percent) / 100))
                   								   WHEN 
                                                    '$shipment' != 'take_away' then 	  
				                                       (p.sell_price_online - ((p.sell_price_online * c.discount_percent) / 100))
				                                   END as sell_price, 
                                                    
                                                    (p.sell_price_online - ((p.sell_price_online * c.discount_percent) / 100)) as sell_price_online,

				                                    c.qty_max, c.grand_total_min, '' as qty, p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk, p.qty_conv_makanan, CASE
				                                     when '$case' = 'po' then concat('".root_image()."', pm.image_media) when '$case' = 'so' then concat('".root_image()."', pm.image_media_outlet) END as image_media, c.id as campaign_id, c.campaign_name, c.start_date, c.end_date, c.discount_percent,
				                                     CASE
						                                     when '$case' = 'po' then 
							                                                   (select COUNT(distinct opo.id) as sold 					
						                                      					 from outlet_purchase_order opo
																			      JOIN outlet_purchase_order_log opol on opol.id=opo.id
																			      join campaign c on opo.campaign_id=c.id
																			      left join actor aopolf on opol.payment_verificator_id=aopolf.id
																			   where 
																			     c.case_discount = 'voucher' and
																			     c.id = '".$campaign."' and opo.outlet_id='".$outlet."' and
																			     CASE
														                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
														                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
														                         END
														                         and ifnull(aopolf.step,0) != 2
														                         AND 
																			     opo.doctype = 'PO' AND opo.reff_id = 0)

						                                     when '$case' = 'so' then 
						                                      					  (select COUNT(distinct tto.id) as sold 					
						                                      					  	from tenant_transaction_order tto
		                                                                             join cash_reg cr on tto.cash_register_id=cr.id
																				     join campaign c on tto.campaign_id=c.id
																				   where 
																				     c.case_discount = 'voucher' and
																				     c.id = '".$campaign."' and cr.outlet_id='".$outlet."' and
																				     CASE
															                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
															                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
															                         END
															                         AND 
																				     tto.is_refound=0)  
															END as sold,
															c.limit_trans				     
					                                     
				                                  FROM campaign c
				                                      left join product p on FIND_IN_SET (p.id, @arr_product_id)
				                                      left join product_media pm on pm.product_id=p.id


								                  WHERE 
								                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
				                                        c.is_active = 1 and 
				                                        c.case_discount = 'voucher' and
				                                        c.doctype = '".$case."' and
				                                        CASE
								                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
								                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET('".$outlet."', c.outlet_id) > 0
								                        END  
								                        and
				                                        c.id = '".$campaign."'
				                            ) as z
				                          ) as zz 
		                                  where zz.available > 0";
						   
				   
				   //$rs = var_dump($query2);

                                $this->m_model->execSQL($query); 
                   $recordset =  $this->m_model->execSQL($query2)->result_array();
                   $rs = $this->buildTree($recordset, 'parent_id', 'id');

         	break;
      	  }         
           

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function tax_get()
	{
          $query = "SELECT t.*,u.first_name,u.lastname 
                    FROM tax t 
                    JOIN user u on t.create_by=u.id
                    where t.is_active = 1";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function outlet_get()
	{     
		  $user = $this->input->get('user');
          $query = "SELECT o.*,u.first_name, ur.term, m.tax_percent,
					rv.name as village_name, rd.name as district_name, rr.name as regency_name, rp.name as province_name  
					 from outlet o
					  join mitra m on o.id_mitra = m.id
					  join user u on m.id_user=u.id
					  join reg_villages rv on o.id_village=rv.id
					  join reg_districts rd on o.id_district=rd.id
					  join reg_regencies rr on rd.regency_id=rr.id 
					  join reg_provinces rp on rr.province_id=rp.id
					  join user_role ur on u.role=ur.id
					 WHERE o.published = 1 and
					  u.id = '".$user."'

				   UNION ALL  

					SELECT o.*,u.first_name, ur.term, m.tax_percent,
					rv.name as village_name, rd.name as district_name, rr.name as regency_name, rp.name as province_name  
					 from outlet o
					  join mitra m on o.id_mitra = m.id
					  join reg_villages rv on o.id_village=rv.id
					  join reg_districts rd on o.id_district=rd.id
					  join reg_regencies rr on rd.regency_id=rr.id 
					  join reg_provinces rp on rr.province_id=rp.id
                      join outlet_employee oe on oe.id_outlet=o.id
                      join user u on oe.id_user_employee=u.id
                      join user_role ur on u.role=ur.id
					 WHERE o.published = 1 and
					  oe.id_user_employee = '".$user."'";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function driver_category_get()
	{
		  $payment_method = $this->input->get('payment_method');
          $query = "SELECT * 
				     FROM driver_category
				      where
				       FIND_IN_SET ('".$payment_method."' , payment_method_id) > 0 
				       and published = 1";

          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => null,
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function warehouse_get()
	{
		  $outlet = $this->input->get('outlet');
          $query = "SELECT w.id as warehouse_id, w.warehouse_name as warehouse_name 
	               from outlet o
	                /*select * 
	                from warehouse_ploting wp*/
	               /******************mencari kecamatan warehouse ploting dengan user gudang*****************/
	                join warehouse_ploting wp on wp.id_reg_districts=o.id_district
	                join warehouse w on wp.id_warehouse=w.id
	                join user_internal ui on w.warehouse_manager_id=ui.id
	                /*join actor awp on wp.ac_sekertaris=awp.id*/
	            WHERE 
	              /*awp.step = 1 and*/ o.id='".$outlet."'";

          $rs = $this->m_model->execSQL($query)->row();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => null,
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}
  
	function payment_mitra_get()
	{ 
		  $outlet = $this->input->get('outlet');
          $query = "SELECT id, payment_method, payment_name, account_number, id_outlet, concat('".root_image()."', media) as media, media_file_type, is_active 
                    FROM payment_method_mitra 
                    where id_outlet='".$outlet."'";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function payment_tehkota_get()
	{
          $query = "SELECT pm.* 
                     FROM payment_method pm 
                     where published = 1
                      order by pm.payment_name ASC";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function cashier_get()
	{     
		  $outlet = $this->input->get('outlet');

		  $query = "SELECT distinct 
					 u.id as user_cashier_id, concat(u.first_name,'',u.lastname) as name_cashier, 
					 concat(uow.first_name,'',uow.lastname) as name_owner_outlet, o.id as outlet_id, o.outlet_address
					  from user u
					   join cash_reg cr on cr.open_by=u.id
					   join outlet o on cr.outlet_id=o.id
					   join mitra m on o.id_mitra=m.id
					   join user uow on m.id_user=uow.id
					  where o.id = '$outlet'";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function user_role_get()
	{   
		  $query = "SELECT * FROM user_role";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function user_employee_get()
	{   
		  $outlet = $this->input->get('outlet');
		  $user = $this->input->get('user');
          $parent_user = $this->input->get('parent_user');
          $query = "SELECT u.id, u.first_name, u.lastname, u.email, u.phone, 
                    ue.id as owner_id, ue.first_name as first_name_owner, ue.lastname as lastname_owner, o.id_mitra as mitra_id, o.id as outlet_id, o.outlet_address,
                    ur.term as role, concat('".root_image()."', uma.foto_profil) as foto_profil
	                 from user u
	                  left join outlet_employee oe on u.id = oe.id_user_employee
	                  left join outlet o on oe.id_outlet=o.id
	                  left join user_role ur on u.role=ur.id
	                  left join user_media_attachment uma on u.id=uma.user_id
	                  left join user ue on u.parent_user_id=ue.id
	                 where
	                 CASE
	                     WHEN '".$outlet."' != '' THEN o.id = '".$outlet."' ELSE o.id = o.id 
	                  END
	                   and
	                  CASE
	                     WHEN '".$user."' != '' THEN u.parent_user_id = '".$parent_user."' and u.id='".$user."' ELSE u.parent_user_id = '".$parent_user."' 
	                  END";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function item_category_get()
	{   
          $query = "SELECT * FROM product_category WHERE is_active = 1";
          $rs = $this->m_model->execSQL($query)->result_array();

	      if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}

	function item_get()
	{     
		  $id = $this->input->get('item_category_id');
		  $outlet = $this->input->get('outlet_id');
		  
		  $query0 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp_vcpa as 
                  select vpcpa.* 
                    from outlet o 
                     join reg_districts rd on o.id_district=rd.id
                     join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies
                   where o.id ='".$outlet."'";

          $this->m_model->execSQL($query0);

          $query = "SELECT p.id, p.product_barcode, p.file_media_barcode, p.product_category, p.product_unit, p.product_type,
	                p.name, p.diskripsi, p.published, p.is_sall_to_outlet, 
	                (ifnull(tvcpa.up_price,0) + p.price) as price, (ifnull(tvcpa.up_sell_price,0) + p.sell_price) as sell_price, 
	                (ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) as sell_price_online, p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk, p.qty_conv_makanan,
	                p.created_user_id, p.created_date, p.edited_user_id, p.edited_date, 
                    pc.product_category_name, concat('".root_image()."', pm.image_media) as image_media, 
                    concat('".root_image()."', pm.image_media_outlet) as image_media_outlet, pm.image_media_file_type 
                    FROM product p 
                    LEFT JOIN product_category pc on p.product_category = pc.id
                    LEFT JOIN product_media pm on pm.product_id = p.id 
                    LEFT JOIN Temp_vcpa tvcpa on tvcpa.product_category = p.product_category
                   WHERE p.published = 1 and p.is_sall_to_outlet = 1 and
                    CASE
                     when '$id' != '' then pc.id = '".$id."'
                     when '$id' = '' then pc.id = pc.id 
                    END";
          $rs = $this->m_model->execSQL($query)->result_array();

	      
	      if (!isset($outlet) or $outlet==''){  
	        $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];

	      }else if (!empty($rs)){  
	        $result = [
				'status'	=> true,
				'message'	=> 'data ditemukan',
				'data'      => $rs,
			]; 
	      
	      }else{
		    $result = [
				'status'	=> false,
				'message'	=> 'data tidak ditemukan',
				'data'      => [],
			];
		  }
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);
	}


//===============================================================Browse Transaction==============================================================================//
    function browse_get()
    {
            $case = $this->input->get('case');
            $user = $this->input->get('user');
            $cash_register_id = $this->input->get('cash_register_id');
            $outlet = $this->input->get('outlet');
            $firstDateSO = $this->input->get('start_date');
            $firstDate = $this->input->get('start_date').' 00:00:00';
            $lastDate = $this->input->get('end_date').' 23:59:59';
            $payment_method = $this->input->get('payment_method');
            $payment_status = $this->input->get('payment_status');    
	        switch ($case) {
			  case "po":
			    $query = "SELECT * 
			               FROM (
				               
				                SELECT * 
				                 FROM (
					              SELECT DATE_FORMAT(opo.purchase_date, '%d') as id, 0 as parent_id, '' as id_po, '' as pending_act, '' as aopolf,
					              '' as name_mitra, '' as outlet_address,  '' as outlet_village, '' as outlet_district, '' as outlet_regency, '' as outlet_province,
            					  '' as gmap_url, DATE_FORMAT(opo.purchase_date, '%Y-%m-%d %H:%i:%s') as purchase_date, '' as purchase_invoice, '' as tax_percent, '' as tax_amount, '' as discount_amount, '' as payment_amount_plus_tax, '' as payment_method, '' as warehouse_id, '' as dept, '' as courier, '' as type_courier, '' as delivery_number, '' as delivery_status,
					              '' as payment_status,  '' as campaign_name_voucher,  '' as prof_of_payment, '' as total_cash_cod, '' as total_cash, 
					                 '' as flag_web_1, '' as flag_web_2, '' as flag_web_3,  '' as show_button, '' as show_button_transfer, '' show_button_edit       		

				                      FROM outlet_purchase_order opo
				 	                   JOIN outlet_purchase_order_log opol on opol.id=opo.id
				 	                   LEFT JOIN outlet_purchase_order_attachment opoa on opo.id=opoa.id_po
									   JOIN outlet o ON opo.outlet_id = o.id
									   join mitra m on o.id_mitra = m.id
							           join reg_villages rv on o.id_village=rv.id
							           join reg_districts rd on o.id_district=rd.id
							           join reg_regencies rr on rd.regency_id=rr.id 
							           join reg_provinces rp on rr.province_id=rp.id
									   left JOIN user u ON opo.id_user=u.id
									   JOIN payment_method pm ON opo.payment_method_id = pm.id
				 	                   left join actor aopolf on opol.payment_verificator_id=aopolf.id
			                           left join campaign cc on cc.id = opo.campaign_id
			                           left join user_internal ui on opol.shipper_id=ui.id
		                                where
	                                       opo.doctype = 'PO' and opo.outlet_id = '".$outlet."'
	                                       /*
	                                       CASE
				                             WHEN '$outlet' != '' THEN opo.outlet_id = '$outlet' ELSE opo.outlet_id=opo.outlet_id 
				                           END
				                           */ 
				                          AND
				                          CASE
				                             WHEN ifnull(u.id,0) != 0 THEN
		                                       opo.id_user in (SELECT id AS id FROM user where parent_user_id= '".$user."' 
		                                                        UNION 
		                                                        SELECT parent_user_id AS id FROM user where id= '".$user."' 
		                                                        UNION 
		                                                        SELECT '".$user."' AS id) 
                                              ELSE 
                                               opo.id_user = opo.id_user
                                          END      
	                                       AND
		                                  STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
		                                   CASE
			                                 WHEN '".$payment_method."' = 'cod' THEN pm.payment_method = 'COD'
			                                 WHEN '".$payment_method."' = 'cod_term' THEN pm.payment_method = 'COD_TERM'
			                                 WHEN '".$payment_method."' = 'transfer' THEN pm.payment_method = 'TRANSFER'
			                                 ELSE pm.payment_method = pm.payment_method
			                               END
		                                    AND
			                               CASE
			                                 WHEN '".$payment_status."' = 'pending' THEN ifnull(aopolf.step,0) = 0
			                                 WHEN '".$payment_status."' = 'lunas' THEN ifnull(aopolf.step,0) = 1
			                                 WHEN '".$payment_status."' = 'reject' THEN ifnull(aopolf.step,0) = 2
			                                 WHEN '".$payment_status."' = 'return' THEN ifnull(opol.pending_act,0) = 6
			                                 ELSE opol.payment_verificator_id = opol.payment_verificator_id
			                               END
			                    ) as y           
			                    group by y.id

	                    UNION ALL           

		                      SELECT '' as id, DATE_FORMAT(opo.purchase_date, '%d') as parent_id, opo.id as id_po, ifnull(opol.pending_act,0) as pending_act, 
		                      ifnull(aopolf.step,0) as aopolf,
				              concat(u.first_name,'',u.lastname) as name_mitra, o.outlet_address,  rv.name as outlet_village, rd.name as outlet_district, 
				              rr.name as outlet_regency, rp.name as outlet_province, o.gmap_url, DATE_FORMAT(opo.purchase_date, '%Y-%m-%d %H:%i:%s') as purchase_date, opo.purchase_invoice, opo.tax_percent, opo.tax_amount, opo.discount_amount, opo.payment_amount_plus_tax, pm.payment_method, opo.warehouse_id, 
				              ifnull(ui.dept,0) as dept, ui.user as courier, d.dept_name as type_courier, opo.delivery_number,
				              case  
	                           
	                           when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 0 and pm.payment_method = 'TRANSFER' and opoa.prof_of_payment is null then 'SEGERA LAKUKAN UPLOAD BUKTI TRANSFER'
	                           when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 0 and pm.payment_method = 'TRANSFER' and opoa.prof_of_payment is not null  then CONCAT('DALAM PROSES FINANCE (sudah upload bukti transfer | CATATAN : ', opol.payment_note ,' )'  )
	                           when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 1 then 'DISETUJUI FINANCE, DALAM PROSES LOGISTIK'
                               when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 2 then concat('DITOLAK FINANCE (', opol.payment_verificator_note, ')')
                               
                               when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 0 and (pm.payment_method = 'COD' or pm.payment_method = 'COD_TERM') then 'DALAM PROSES LOGISTIK'
	                           when ifnull(opol.pending_act,0) = 1 then 'DALAM PROSES LOGISTIK'
	                           when ifnull(opol.pending_act,0) = 2 and ifnull(d.dept_name,0) = 'Driver' then concat('SIAP DIKIRIM OLEH ', ui.user)
							   when ifnull(opol.pending_act,0) = 2 and ifnull(d.dept_name,0) = 'Driver External' then concat('DIKIRIM OLEH ', ui.user)
							   when ifnull(opol.pending_act,0) = 2 and ifnull(d.dept_name,0) = 'Driver Ambil Ditempat' then concat('SIAP DIAMBIL ', ui.user)
	                           when ifnull(opol.pending_act,0) = 3 then concat('PROSES PENGIRIMAN OLEH ', ui.user)
                               when ifnull(opol.pending_act,0) = 4 then concat(ui.user, ' SELESAI MENGANTAR')
	                           when ifnull(opol.pending_act,0) = 5 and ifnull(aopolf.step,0) = 1 then 'SELESAI'
	                           when ifnull(opol.pending_act,0) = 5 and ifnull(aopolf.step,0) = 0 and opoa.prof_of_payment is null then CONCAT('SELESAI (silahkan upload bukti transfer jika pembayaran dilakukan secara transfer)')
	                               when ifnull(opol.pending_act,0) = 5 and ifnull(aopolf.step,0) = 0 and opoa.prof_of_payment is not null then CONCAT('SELESAI (sudah upload bukti transfer | CATATAN : ', opol.payment_note ,' )'  )
	                           when ifnull(opol.pending_act,0) = 6 then concat('RETUR | CATATAN : ', opopr.purchase_note)
	                          end as delivery_status,
				              case 
	                           when ifnull(aopolf.step,0) = 0 and ifnull(opol.pending_act,0) != 6 then 'MENUNGGU'
	                           when ifnull(aopolf.step,0) = 0 and ifnull(opol.pending_act,0) = 6 then 'RETUR'
	                           when ifnull(aopolf.step,0) = 1 then 'LUNAS'
	                           when ifnull(aopolf.step,0) = 2 then 'DITOLAK'
	                          end as payment_status, cc.campaign_name as campaign_name_voucher, 
	                           concat('".root_image()."', opoa.prof_of_payment) as prof_of_payment, ifnull(opoa.total_cash,0) as total_cash_cod, ifnull(opoa.total_cash,0) as total_cash, 
	                                case
										when (pm.payment_method = 'TRANSFER' or pm.payment_method = 'COD' or pm.payment_method = 'COD_TERM') and ifnull(aopolf.step,0) = 0 then
										   'pembelian'         
									end as flag_web_1,

									case
										when (pm.payment_method = 'TRANSFER' or pm.payment_method = 'COD' or pm.payment_method = 'COD_TERM') and ifnull(aopolf.step,0) = 0 then
										   'pembayaran'         
									end as flag_web_2,

	                                case
					                    when ui.dept = 18 and opol.pending_act = 2 and ifnull(aopolf.step,0) != 2 then
											  'pelacakan'
										when ui.dept = 15 /*and pm.payment_method = 'TRANSFER'*/ and opol.pending_act = 2 and  ifnull(aopolf.step,0) != 2 then 
										      'pelacakan'	  
										when ui.dept = 7 and pm.payment_method = 'TRANSFER' and opol.pending_act = 4 and  ifnull(aopolf.step,0) != 2 then
										      'pelacakan'
										when ui.dept = 7 and (pm.payment_method = 'COD' or pm.payment_method = 'COD_TERM') and ifnull(opoa.total_cash,0) > 0 and (opol.pending_act = 3 or opol.pending_act = 4) and  ifnull(aopolf.step,0) != 2 then
										      'pelacakan'
										else    
										   	  'pelacakan'
									end as flag_web_3,

	                                case
					                    when ui.dept = 18 and opol.pending_act = 2 and ifnull(aopolf.step,0) != 2 then
											  'true'
										when ui.dept = 15 /*and pm.payment_method = 'TRANSFER'*/ and opol.pending_act = 2 and  ifnull(aopolf.step,0) != 2 then 
										      'true'	  
										when ui.dept = 7 and pm.payment_method = 'TRANSFER' and opol.po_shipped_date is not null and opol.pending_act = 4 and  ifnull(aopolf.step,0) != 2 then
										      'true'
										when ui.dept = 7 and (pm.payment_method = 'COD' or pm.payment_method = 'COD_TERM') and opol.po_shipped_date is not null and (opol.pending_act = 3 or opol.pending_act = 4) and  ifnull(aopolf.step,0) != 2 then
										   'true'
										else
										   'false'
									 end as show_button, /*button terima barang*/
									 case 
			                            when pm.payment_method = 'TRANSFER' and /*opoa.prof_of_payment is null and*/ ifnull(aopolf.step,0) = 0 and ifnull(ta.type,0) = 0 then
			                                  'true' 
			                            when ((pm.payment_method = 'COD' /*and ifnull(opoa.total_cash,0) = 0*/) or (pm.payment_method = 'COD_TERM')) and /*opoa.prof_of_payment is null and*/ ifnull(aopolf.step,0) = 0 and ifnull(ta.type,0) = 0 and ifnull(opol.pending_act,0) = 5 then
			                                  'true'
	                                    else
	                                          'false' 
	                                 end as show_button_transfer,
	                                 case 
			                            when ifnull(opol.pending_act,0) = 0 and opoa.prof_of_payment is null then
			                                  'true'
	                                    else
	                                          'false' 
	                                 end as show_button_edit  

			                      FROM outlet_purchase_order opo
			 	                   JOIN outlet_purchase_order_log opol on opol.id=opo.id
								   LEFT JOIN outlet_purchase_order_attachment opoa on opo.id=opoa.id_po
								   JOIN outlet o ON opo.outlet_id = o.id
								   join mitra m on o.id_mitra = m.id
						           join reg_villages rv on o.id_village=rv.id
						           join reg_districts rd on o.id_district=rd.id
						           join reg_regencies rr on rd.regency_id=rr.id 
						           join reg_provinces rp on rr.province_id=rp.id
								   left JOIN user u ON opo.id_user=u.id
								   JOIN payment_method pm ON opo.payment_method_id = pm.id
			 	                   left join user_internal ui on opol.shipper_id=ui.id
			 	                   left join department d on ui.dept=d.id
			 	                   left join actor aopolf on opol.payment_verificator_id=aopolf.id
			 	                   left join campaign cc on cc.id = opo.campaign_id
			 	                   left join taccountinout ta on opo.id=ta.type and ta.is_active=1
			 	                   left join outlet_purchase_order opopr on opo.id=opopr.reff_id
	                                where
	                                    opo.doctype = 'PO' and opo.outlet_id = '".$outlet."'
	                                       /*
	                                       CASE
				                             WHEN '$outlet' != '' THEN opo.outlet_id = '$outlet' ELSE opo.outlet_id=opo.outlet_id 
				                           END
				                           */ 
				                         AND 

				                         CASE
				                             WHEN ifnull(u.id,0) != 0 THEN
		                                       opo.id_user in (SELECT id AS id FROM user where parent_user_id= '".$user."' 
		                                                        UNION 
		                                                        SELECT parent_user_id AS id FROM user where id= '".$user."' 
		                                                        UNION 
		                                                        SELECT '".$user."' AS id) 
                                              ELSE 
                                               opo.id_user = opo.id_user
                                          END      
	                                     AND
	                                     STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate' AND
	                                   CASE
		                                 WHEN '".$payment_method."' = 'cod' THEN pm.payment_method = 'COD'
		                                 WHEN '".$payment_method."' = 'cod_term' THEN pm.payment_method = 'COD_TERM'
		                                 WHEN '".$payment_method."' = 'transfer' THEN pm.payment_method = 'TRANSFER'
		                                 ELSE pm.payment_method = pm.payment_method
		                               END
	                                    AND
		                               CASE
		                                 WHEN '".$payment_status."' = 'pending' THEN ifnull(aopolf.step,0) = 0
		                                 WHEN '".$payment_status."' = 'lunas' THEN ifnull(aopolf.step,0) = 1
		                                 WHEN '".$payment_status."' = 'reject' THEN ifnull(aopolf.step,0) = 2
		                                 WHEN '".$payment_status."' = 'return' THEN ifnull(opol.pending_act,0) = 6
		                                 ELSE opol.payment_verificator_id = opol.payment_verificator_id
		                               END
		                ) as z 
		                ORDER by z.purchase_date DESC"; 
		                               
                	$recordset =  $this->m_model->execSQL($query)->result_array();
 	                $rs = $this->buildTree($recordset, 'parent_id', 'id');               
               
                break;
			  case "so":
			    $query = "SELECT tto.id as so_id, tto.*,pmm.payment_name,tti.index, tti.product_id, p.product_type, tti.bundling_qty, tti.quantity, tti.price, tti.total_price, tti.campaign_id as campaign_id_detail, tti.discount_percent as discount_percent_detail, tti.case_discount as case_discount_detail, c.campaign_name, cc.campaign_name as campaign_name_voucher, tti.additional_note,
			        cr.*,o.*,p.name as product_name, u.first_name, u.lastname, ur.term 
			              FROM tenant_transaction_order tto
			               JOIN tenant_transaction_item tti on tti.id = tto.id
			               JOIN product p ON tti.product_id = p.id
			               join cash_reg cr on cr.id= tto.cash_register_id
			               join outlet o on cr.outlet_id=o.id
			               join user u on cr.open_by = u.id
			               join user_role ur on u.role = ur.id
			               left join payment_method_mitra pmm on tto.payment_method = pmm.id
			               left join campaign c on c.id = tti.campaign_id
			               left join campaign cc on cc.id = tto.campaign_id
                            where 
                               CASE
	                             WHEN '".$user."' != '' THEN cr.open_by = '".$user."' ELSE cr.open_by=cr.open_by 
	                           END
	                           AND
                               CASE
	                             WHEN '".$outlet."' != '' THEN tto.outlet_id = '".$outlet."' ELSE tto.outlet_id=tto.outlet_id 
	                           END
	                           AND
	                           CASE
	                             WHEN '".$cash_register_id."' != '' THEN tto.cash_register_id = '".$cash_register_id."' ELSE tto.cash_register_id=tto.cash_register_id 
	                           END
	                           AND
	                           CASE  
		                                 WHEN '".$payment_method."' = 'cash' THEN pmm.payment_method = 'cash'
                                         WHEN '".$payment_method."' = 'edc_qris' THEN pmm.payment_method = 'edc_qris'
                                         WHEN '".$payment_method."' = 'edc_debit' THEN pmm.payment_method = 'edc_debit'
                                         WHEN '".$payment_method."' = 'sticker_qris' THEN pmm.payment_method = 'sticker_qris'
		                                 ELSE pmm.payment_method = pmm.payment_method
		                               END
		                       AND        
	                           CASE
	                             WHEN '".$end_date."' = '' THEN STR_TO_DATE(tto.transaction_date, '%Y-%m-%d') LIKE '%$firstDateSO%'
	                             WHEN '".$end_date."' != '' THEN STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') >= '$firstDate' AND STR_TO_DATE(tto.transaction_date, '%Y-%m-%d %H:%i:%s') <= '$lastDate'
	                           END
	                          "; 
		
			        $rs =  $this->m_model->execSQL($query)->result_array();
 	            
 	            break;
			   case "pm":
			    	$query = "SELECT pmm.id, pmm.payment_method, pmm.payment_name, pmm.account_number, pmm.id_outlet, concat('".root_image()."', pmm.media) as media, is_active 
					      FROM payment_method_mitra pmm
					        join outlet o on pmm.id_outlet=o.id
							join mitra m on o.id_mitra=m.id
					       where pmm.id_outlet= '".$outlet."' and m.id_user = '".$user."'"; 
		
			        $rs =  $this->m_model->execSQL($query)->result_array();
 	      
			    break;
			   case "io":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes 
						        FROM titemtransferoutlet it
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id 
						       where b.id= '".$outlet."' and it.DocType='IO' and it.Void = 0"; 
		
			        $rs =  $this->m_model->execSQL($query)->result_array();
 	      
			    break;
			   case "ii":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes 
						        FROM titemtransferoutlet it
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id 
						       where c.id= '".$outlet."' and it.DocType='II' and it.Void = 0"; 
		
			        $rs =  $this->m_model->execSQL($query)->result_array();
 	      
			    break;  
			}
	      
		    if (!empty($rs)){  
		        $result = [
					'status'	=> true,
					'message'	=> 'data ditemukan',
					'data'      => $rs,
				]; 
		      
		    }else{
			    $result = [
					'status'	=> false,
					'message'	=> 'data tidak ditemukan',
					'data'      => [],
				];
			}
	  	   
	  	   //echo json_encode($recordset);
	  	  $this->response($result, REST_Controller::HTTP_OK);	     
    }


    function find_get()
    {

				               
 	       $case = $this->input->get('case');  
 	       $id = $this->input->get('id');    
	        switch ($case) {
			  case "po":
			    $query = "SELECT * 
			              FROM (
				            SELECT opo.id as id, 0 as parent_id, o.id as outlet_id, o.outlet_address,  rv.name as outlet_village, rd.name as outlet_district, 
				              rr.name as outlet_regency, rp.name as outlet_province, o.gmap_url, DATE_FORMAT(opo.purchase_date, '%d-%m-%Y') as purchase_date,
				              DATE_FORMAT(opo.purchase_date, '%d-%m-%Y %H:%i:%s') as purchase_datetime, ifnull(aopolf.step,0) as aopolf, opo.payment_method_id, opo.purchase_invoice, opo.payment_amount, opo.payment_amount_plus_tax, opo.shipping_amount, opo.tax_amount, opo.discount_percent as discount_percent_voucher, opo.discount_amount, opo.tax_percent, pm.payment_method, opo.warehouse_id, ui.user as courier, d.dept_name as type_courier, opol.driver_category_id, dc.name as driver_category_name, opo.delivery_number, opo.purchase_note, opol.payment_verificator_note, opol.payment_verification_date, opol.po_verification_date, opol.po_shipping_date, opol.po_shipped_date, opol.id_user_received, ifnull(concat(ur.first_name,' ',ur.lastname), opol.id_user_received) as name_user_received, opol.po_received_date, ifnull(opol.pending_act,0) as pending_act, pm.payment_name, pm.account_number, opoa.prof_of_payment, ifnull(opoa.total_cash,0) as total_cash_cod, cc.id as campaign_id, '' as campaign_name, cc.campaign_name as campaign_name_voucher, cc.case_discount,
			                  case ifnull(aopolf.step,0) 
	                          when 0 then 'PENDING'
	                          when 1 then 'LUNAS'
	                          when 2 then 'REJECT'
	                          end as payment_status, '' as product_id, '' as product_name, '' as product_type, '' as qty, '' as qty_conv_cup, '' as qty_conv_biang, '' as qty_conv_bubuk, '' as qty_conv_makanan,  '' as price, '' as total_price,
	                           '' as discount_percent,
	                             case    
		                           when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 0 and pm.payment_method = 'TRANSFER' and opoa.prof_of_payment is null then 'SEGERA LAKUKAN UPLOAD BUKTI TRANSFER'
		                           when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 0 and pm.payment_method = 'TRANSFER' and opoa.prof_of_payment is not null  then CONCAT('DALAM PROSES FINANCE (sudah upload bukti transfer | CATATAN : ', opol.payment_note ,' )'  )
		                           when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 1 then 'DISETUJUI FINANCE, DALAM PROSES LOGISTIK'
	                               when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 2 then concat('DITOLAK FINANCE (', opol.payment_verificator_note, ')')
	                               
	                               when ifnull(opol.pending_act,0) = 0 and ifnull(aopolf.step,0) = 0 and (pm.payment_method = 'COD' or pm.payment_method = 'COD_TERM') then 'DALAM PROSES LOGISTIK'
		                           when ifnull(opol.pending_act,0) = 1 then 'DALAM PROSES LOGISTIK'
		                           when ifnull(opol.pending_act,0) = 2 and ifnull(d.dept_name,0) = 'Driver' then concat('SIAP DIKIRIM OLEH ', ui.user)
								   when ifnull(opol.pending_act,0) = 2 and ifnull(d.dept_name,0) = 'Driver External' then concat('DIKIRIM OLEH ', ui.user)
								   when ifnull(opol.pending_act,0) = 2 and ifnull(d.dept_name,0) = 'Driver Ambil Ditempat' then concat('SIAP DIAMBIL ', ui.user)
		                           when ifnull(opol.pending_act,0) = 3 then concat('PROSES PENGIRIMAN OLEH ', ui.user)
	                               when ifnull(opol.pending_act,0) = 4 then concat(ui.user, ' SELESAI MENGANTAR')
		                           when ifnull(opol.pending_act,0) = 5 and ifnull(aopolf.step,0) = 1 then 'SELESAI'
	                               when ifnull(opol.pending_act,0) = 5 and ifnull(aopolf.step,0) = 0 and opoa.prof_of_payment is null then CONCAT('SELESAI (silahkan upload bukti transfer jika pembayaran dilakukan secara transfer)')
	                               when ifnull(opol.pending_act,0) = 5 and ifnull(aopolf.step,0) = 0 and opoa.prof_of_payment is not null then CONCAT('SELESAI (sudah upload bukti transfer | CATATAN : ', opol.payment_note ,' )'  )
		                           when ifnull(opol.pending_act,0) = 6 then concat('RETUR | CATATAN : ', opopr.purchase_note)
		                          end as delivery_status,
	                              case
					                    when ui.dept = 18 and opol.pending_act = 2 and ifnull(aopolf.step,0) != 2 then
											  'true'
										when ui.dept = 15 /*and pm.payment_method = 'TRANSFER'*/ and opol.pending_act = 2 and  ifnull(aopolf.step,0) != 2 then 
										      'true'	  
										when ui.dept = 7 and pm.payment_method = 'TRANSFER' and opol.po_shipped_date is not null and opol.pending_act = 4 and  ifnull(aopolf.step,0) != 2 then
										      'true'
										when ui.dept = 7 and (pm.payment_method = 'COD' or pm.payment_method = 'COD_TERM') and opol.po_shipped_date is not null and (opol.pending_act = 3 or opol.pending_act = 4) and  ifnull(aopolf.step,0) != 2 then
										   'true'
										else
										   'false'
								  end as show_button, /*button terima barang*/
								  case 
			                            when pm.payment_method = 'TRANSFER' and /*opoa.prof_of_payment is null and*/ ifnull(aopolf.step,0) = 0 and ifnull(ta.type,0) = 0 then
			                                  'true' 
			                            when ((pm.payment_method = 'COD' /*and ifnull(opoa.total_cash,0) = 0*/) or (pm.payment_method = 'COD_TERM')) and /*opoa.prof_of_payment is null and*/ ifnull(aopolf.step,0) = 0 and ifnull(ta.type,0) = 0 and ifnull(opol.pending_act,0) = 5 then
			                                  'true'
	                                    else
	                                          'false' 
	                              end as show_button_transfer,
	                              case 
			                            when ifnull(opol.pending_act,0) = 0 and opoa.prof_of_payment is null then
			                                  'true'
	                                    else
	                                          'false' 
	                                 end as show_button_edit        

			                      FROM outlet_purchase_order opo
			 	                   JOIN outlet_purchase_order_log opol on opol.id=opo.id
			 	                   LEFT JOIN outlet_purchase_order_attachment opoa on opo.id=opoa.id_po
								   JOIN outlet o ON opo.outlet_id = o.id
								   join mitra m on o.id_mitra = m.id
						           join reg_villages rv on o.id_village=rv.id
						           join reg_districts rd on o.id_district=rd.id
						           join reg_regencies rr on rd.regency_id=rr.id 
						           join reg_provinces rp on rr.province_id=rp.id
								   left JOIN user u ON opo.id_user = u.id
								   JOIN payment_method pm ON opo.payment_method_id = pm.id
								   left join user_internal ui on opol.shipper_id=ui.id
								   left join driver_category dc on opol.driver_category_id=dc.id
								   left join department d on ui.dept=d.id
			 	                   left join actor aopolf on opol.payment_verificator_id=aopolf.id
			 	                   left join campaign cc on cc.id = opo.campaign_id
			 	                   left JOIN user ur ON opol.id_user_received = ur.id
			 	                   left join taccountinout ta on opo.id=ta.type and ta.is_active=1
			 	                   left join outlet_purchase_order opopr on opo.id=opopr.reff_id
			 	               where opo.id='".$id."'
			 	            
			 	            UNION ALL
			 	            
			 	              SELECT '' as id, opo.id as parent_id, '' as outlet_id, '' as outlet_address,  '' as outlet_village, '' as outlet_district, '' as outlet_regency, '' as outlet_province,
            					  '' as gmap_url, '' as purchase_date, '' as purchase_datetime, '' as aopolf, '' as payment_method_id, '' as purchase_invoice, '' as payment_amount, '' as payment_amount_plus_tax, '' as shipping_amount, '' as tax_amount, '' as discount_percent_voucher, '' as discount_amount, '' as tax_percent, '' as payment_method, '' as warehouse_id, '' as courier, '' as type_courier, '' as driver_category_id, '' as driver_category_name, '' as delivery_number, '' as  purchase_note, '' as payment_verificator_note, '' as payment_verification_date, '' as po_verification_date, '' as po_shipping_date, '' as po_shipped_date, '' as id_user_received, '' as name_user_received, '' as po_received_date, '' as pending_act, '' as payment_name, '' as account_number, '' as prof_of_payment, '' as total_cash_cod, c.id as campaign_id,
            					  c.campaign_name, '' as campaign_name_voucher, c.case_discount,
			                  '' as payment_status, p.id as product_id, p.name as product_name, p.product_type, opoi.qty, opoi.qty_conv_cup, opoi.qty_conv_biang, opoi.qty_conv_bubuk, opoi.qty_conv_makanan, opoi.price, opoi.total_price, opoi.discount_percent, '' as delivery_status, '' as show_button, '' as show_button_transfer, '' as show_button_edit

			                    FROM outlet_purchase_order opo
	                             JOIN outlet_purchase_order_item opoi on opoi.po_id = opo.id
	                             JOIN product p on opoi.product_id = p.id
	                             left join campaign c on c.id = opoi.campaign_id
			                     left join campaign cc on cc.id = opo.campaign_id
	                           where opo.id='".$id."'
	                       ) as y";   

                	$recordset =  $this->m_model->execSQL($query)->result_array();
 	                $rs = $this->buildTree($recordset, 'parent_id', 'id');             

			    break;
			  case "so":
			    $query = "SELECT tto.id as so_id, tto.*,tti.index, tti.product_id, tti.bundling_qty, tti.quantity, tti.price, tti.total_price, tti.campaign_id as campaign_id_detail, tti.discount_percent as discount_percent_detail, tti.case_discount as case_discount_detail, c.campaign_name, cc.campaign_name as campaign_name_voucher, tti.additional_note,cr.*,o.*,p.name as product_name, p.product_type, u.first_name, u.lastname, ur.term 
			              FROM tenant_transaction_order tto
			               JOIN tenant_transaction_item tti on tti.id = tto.id
			               JOIN product p ON tti.product_id = p.id
			               join cash_reg cr on cr.id= tto.cash_register_id
			               join outlet o on cr.outlet_id=o.id
			               join user u on cr.open_by = u.id
			               join user_role ur on u.role = ur.id
			               left join campaign c on c.id = tti.campaign_id
			               left join campaign cc on cc.id = tto.campaign_id
                          where tto.id = '".$id."'";
			     
			        $rs =  $this->m_model->execSQL($query)->result_array();

			  
			    break;
			  case "pm":
			    $query = "SELECT id, payment_method, payment_name, account_number, id_outlet, concat('".root_image()."', media) as media FROM payment_method_mitra 
                          where id='".$id."'"; 
		
			        $rs =  $this->m_model->execSQL($query)->result_array();
 	      
			    break; 
			  case "io":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes, p.name as product_name, itd.Qty as qty 
						        FROM titemtransferoutlet it
						         LEFT JOIN titemtransferoutletdtl itd on it.id=itd.DocID
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id
	  	                         JOIN product p ON itd.ItemID = p.id 
						       where it.DocType='IO' and it.Void = 0 and it.id='".$id."'"; 
		
			        $rs =  $this->m_model->execSQL($query)->result_array();
 	      
			    break;
			   case "ii":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes, p.name as product_name, itd.Qty as qty 
						        FROM titemtransferoutlet it
						         LEFT JOIN titemtransferoutletdtl itd on it.id=itd.DocID
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id
	  	                         JOIN product p ON itd.ItemID = p.id 
						       where it.DocType='II' and it.Void = 0 and it.id='".$id."'"; 
		
			        $rs =  $this->m_model->execSQL($query)->result_array();
 	      
			    break;     
			}
	      
		    if (!empty($rs)){  
		        $result = [
					'status'	=> true,
					'message'	=> 'data ditemukan',
					'data'      => $rs,
				]; 
		      
		    }else{
			    $result = [
					'status'	=> false,
					'message'	=> 'data tidak ditemukan',
					'data'      => [],
				];
			}
	  	  
	  	  $this->response($result, REST_Controller::HTTP_OK);	     
    }
	
}
