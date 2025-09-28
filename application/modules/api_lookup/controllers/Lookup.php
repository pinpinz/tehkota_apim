<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Lookup extends REST_Controller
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

    function log_get()
	{     
		  $user = $this->input->get('user');
          $firstDate = $this->input->get('start_date').' 00:00:00';
          $lastDate = $this->input->get('end_date').' 23:59:59';

          $difference  = date_diff(date_create($firstDate), date_create($lastDate));
        
       	  $status = false;
          if ( $difference->days <= 3 && $firstDate != '' && $lastDate != '') {
             $status = true;
          }else{
             $status = false;
          }

        if ($status == true) { 
          $query = "SELECT l.id,l.datestamp,l.activity,concat(ui.first_name,' ',ui.lastname) as user 
              FROM tlog_mitra l
               join user ui on l.user_id=ui.id
              WHERE STR_TO_DATE(l.datestamp, '%Y-%m-%d') >= ?
			     AND STR_TO_DATE(l.datestamp, '%Y-%m-%d') <= ?
			     AND ui.id = ?    
              ORDER BY datestamp DESC";
         
          $bindings = [$firstDate, $lastDate, $user];
          $rs = $this->m_model->execSQL($query, $bindings)->result_array();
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
				'message'	=> 'data tidak ditemukan / jarak tanggal tidak lebih dari 3 hari',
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
	                 ifnull(cr.close_by,0) = 0 and
	                  CASE
	                    WHEN ? != '' THEN cr.open_by = ? ELSE cr.open_by=cr.open_by 
	                  END
	                   AND 
	                  CASE
	                   WHEN ? != '' THEN cr.outlet_id = ? ELSE cr.outlet_id=cr.outlet_id 
	                  END";

			$bindings = [$user, $user, $outlet, $outlet];
			$rs = $this->m_model->execSQL($query, $bindings)->result_array();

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
	                        doctype = ? and
	                        CASE
	                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = outlet_id
	                          WHEN is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, outlet_id) > 0
	                        END
	                        ";
				          
        $bindings = [$case, $outlet];
        $rs = $this->m_model->execSQL($query, $bindings)->result_array();
            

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
		  $case = safeStr($this->input->get('case'));

          $case_or = $this->input->get('case'); 
          $case_discount = $this->input->get('case_discount');
          $outlet = $this->input->get('outlet');
          $campaign = $this->input->get('campaign');
          
          $shipment = safeStr($this->input->get('shipment'));

          $lastDate = date('Y-m-d H:i:s');

          if ($case_or == "so"){
              
	          $query0 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp_vcpa as 
	                  select vpcpa.* 
	                    from outlet o 
	                     join reg_districts rd on o.id_district=rd.id
	                     join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies
	                   where o.id = ?";

	          $this->m_model->execSQL($query0, [$outlet]);

          		 $cmbWarehouse = $outlet;

			     $queryB2 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as
			                  SELECT * 
			                   FROM outlet_product_stock 
			                    WHERE Outlet = ?"; 

			     $this->m_model->execSQL($queryB2, [$cmbWarehouse]);

          }else if ($case_or == "po"){

	          $query0 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp_vcpa as 
	                  select vpcpa.* 
	                    from outlet o 
	                     join reg_districts rd on o.id_district=rd.id
	                     join v_product_category_price_area vpcpa on rd.regency_id=vpcpa.id_reg_regencies
	                   where o.id =?";

	          $this->m_model->execSQL($query0, [$outlet]);          	

	         $queryz = "SELECT w.id as warehouse_id, w.warehouse_name as warehouse_name 
		               from outlet o
		                /*select * 
		                from warehouse_ploting wp*/
		               /******************mencari kecamatan warehouse ploting dengan user gudang*****************/
		                join warehouse_ploting wp on wp.id_reg_districts=o.id_district
		                join warehouse w on wp.id_warehouse=w.id
		                join user_internal ui on w.warehouse_manager_id=ui.id
		                /*join actor awp on wp.ac_sekertaris=awp.id*/
	                   WHERE 
	                    /*awp.step = 1 and*/ o.id=?";

	         $rs = $this->m_model->execSQL($queryz, [$outlet])->row();
             $cmbWarehouse = $rs->warehouse_id;

		     $queryB2 = "CREATE TEMPORARY TABLE IF NOT EXISTS Temp as
		                  SELECT * 
		                   FROM warehouse_product_stock 
		                    WHERE Warehouse = ? ";
		               
		     $this->m_model->execSQL($queryB2, [$cmbWarehouse]);

          } 

          switch ($case_discount) {
         	case "diskon":

                    $query = "SET @arr_product_id = (SELECT product_id
                                                       FROM campaign 
                                                      WHERE 
                                                        STR_TO_DATE(start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
                                                        is_active = 1 and 
                                                        doctype = ? and
                                                        case_discount = 'diskon' and
                                                        CASE
								                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = outlet_id
								                          WHEN is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, outlet_id) > 0
								                        END 
								                        and
                                                        id = ?)";

                    $queryz = "SET @arr_product_category_id = (SELECT product_category_id
		                                                       FROM campaign 
		                                                      WHERE 
		                                                        STR_TO_DATE(start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                                        is_active = 1 and 
		                                                        doctype = ? and
		                                                        case_discount = 'diskon' and
		                                                        CASE
										                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = outlet_id
										                          WHEN is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, outlet_id) > 0
										                        END 
										                        and
		                                                        id = ?)";                                    
		                    

                    $query2 = "SELECT c.id as id, 0 as parent_id,
		                                '' as product_id, '' as product_name, '' as diskripsi, '' as price, '' as price_normal, '' as sell_price, '' as sell_price_online, '' as qty_max, '' as grand_total_min, '' as qty, '' as qty_conv_cup, '' as qty_conv_biang, '' as qty_conv_bubuk, '' as qty_conv_makanan,
		                                '' as image_media, c.id as campaign_id, c.campaign_name as campaign_name, '' as start_date, '' as end_date, c.discount_percent as discount_percent, '' as product_type, '' as non_stock, '' as Balance,
		                                '' as sold, '' as available, '' as limit_trans		 
		                                 
		                               FROM campaign c

					                   WHERE 
					                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                    c.is_active = 1 and 
		                                    c.case_discount = 'diskon' and
		                                    c.doctype = ? and
		                                    CASE
					                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
					                        END 
					                        AND
		                                    c.id = ?
                           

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
				                                  when $case = 'po' then 
                                                    (ifnull(tvcpa.up_price,0) + p.price)
				                                  when $case = 'so' then 
                                                     CASE
		                                             WHEN
		                                              $shipment = null or $shipment = '' then 
				                                       (ifnull(tvcpa.up_sell_price,0) + p.sell_price)  
		                                             WHEN 
		                                               $shipment = 'take_away' then
		                                               (ifnull(tvcpa.up_sell_price,0) + p.sell_price) 
		                                             WHEN 
		                                               $shipment != 'take_away' then   
				                                       (ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online)
		                                             end
                                               END as price_normal,

		                                    CASE
                                             WHEN
                                              $shipment = null or $shipment = '' then 
		                                       ((ifnull(tvcpa.up_sell_price,0) + p.sell_price) - (((ifnull(tvcpa.up_sell_price,0) + p.sell_price) * c.discount_percent) / 100))  
                                             WHEN 
                                               $shipment = 'take_away' then
                                               ((ifnull(tvcpa.up_sell_price,0) + p.sell_price) - (((ifnull(tvcpa.up_sell_price,0) + p.sell_price) * c.discount_percent) / 100)) 
                                             WHEN 
                                               $shipment != 'take_away' then   
		                                       ((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) - (((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) * c.discount_percent) / 100))
                                             end as sell_price, 

                                             ((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) - (((ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online) * c.discount_percent) / 100)) as sell_price_online,

		                                    c.qty_max, c.grand_total_min, 1 as qty, p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk, p.qty_conv_makanan, 
		                                           CASE
				                                     when $case = 'po' then concat('".root_image()."', pm.image_media) 
				                                     when $case = 'so' then concat('".root_image()."', pm.image_media_outlet) 
				                                   END as image_media, 
				                                     c.id as campaign_id, c.campaign_name, c.start_date, c.end_date, c.discount_percent, p.product_type, pc.non_stock,
				                                      CASE 
				                                       when $case = 'po' then 
                                                         ifnull(t.Balance,0)
                                                       when $case = 'so' then
					                                       CASE
										                    WHEN 
										                     p.product_type = 'biang teh' THEN 1000000
										                    WHEN 
										                     p.product_type = 'etc' THEN 1000000  
										                    ELSE
										                      ifnull(t.Balance,0)
										                  END 
                                                       END
									                  as Balance, 
		                                     CASE
				                                     when $case = 'po' then 
					                                                   (select COUNT(distinct opoi.po_id) as sold 					
				                                      					 from outlet_purchase_order_item opoi
				                                      					  JOIN outlet_purchase_order_log opol on opol.id=opoi.po_id
																	      join campaign c on opoi.campaign_id=c.id
																	      left join actor aopolf on opol.payment_verificator_id=aopolf.id
																	   where 
																	     c.case_discount = 'diskon' and
																	     c.id = ? and opoi.outlet_id=? and
																	     CASE
												                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
												                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
												                         END
												                         and ifnull(aopolf.step,0) != 2
												                         AND 
																	     opoi.doctype = 'PO' AND opoi.reff_id = 0)

				                                     when $case = 'so' then 
				                                      					  (select COUNT(distinct tti.id) as sold 					
                                                                            from tenant_transaction_item tti
                                                                             join cash_reg cr on tti.cash_register_id=cr.id
																		     join campaign c on tti.campaign_id=c.id  
																		   where 
																		     c.case_discount = 'diskon' and
																		     c.id = ? and cr.outlet_id=? and
																		     CASE
													                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
													                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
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
						                         WHEN ? = 'po' then p.is_sall_to_outlet = p.is_sall_to_outlet and 
						                                                  (p.is_sall_only_promo_ro = 1 or p.is_sall_only_promo_ro = 0)
						                         WHEN ? = 'so' then p.is_sall_to_outlet = 1 and 
						                                                  (p.is_sall_only_promo_outlet = 1 or p.is_sall_only_promo_outlet = 0)
						                       END 
						                        AND 
						                        p.published = 1 and
		                                        c.is_active = 1 and 
		                                        c.case_discount = 'diskon' and
		                                        c.doctype = ? and
		                                        CASE
					                          	  WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                              WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
					                            END  
					                            and
		                                        c.id = ?
		                            ) as z
		                          ) as zz 
                                  where zz.available > 0";
				   
				  
                   $bindings = [
								 $case_or, $outlet, $campaign,
								 $campaign, $outlet, $outlet, // po
								 $campaign, $outlet, $outlet, // so
								 $case_or, $case_or,
								 $case_or, $outlet, $campaign
								];

                                 $this->m_model->execSQL($query, [$case_or, $outlet, $campaign]);
                                 $this->m_model->execSQL($queryz, [$case_or, $outlet, $campaign]); 
                   $recordset =  $this->m_model->execSQL($query2, $bindings)->result_array();
                   $rs = $this->buildTree($recordset, 'parent_id', 'id');

				   // $final_sql = get_interpolated_query($this->db, $query2, $bindings);
         
            break;
            case "bundling":

                    $query2 = "SELECT c.id as id, 0 as parent_id,
		                                '' as product_id, '' as product_name, '' as diskripsi, '' as price, '' as price_normal, '' as sell_price, '' as sell_price_online, '' as qty_max, '' as grand_total_min, '' as qty, '' as qty_conv_cup, '' as qty_conv_biang, '' as qty_conv_bubuk, '' as qty_conv_makanan,
		                                '' as image_media, c.id as campaign_id, c.campaign_name as campaign_name, '' as start_date, '' as end_date, c.discount_percent as discount_percent, '' as product_type, '' as non_stock, '' as Balance,
		                                '' as sold, '' as available, '' as limit_trans, '' as is_product_bundle		 
		                                 
		                               FROM campaign c

					                   WHERE 
					                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                    c.is_active = 1 and 
		                                    c.case_discount = 'bundling' and
		                                    c.doctype = ? and
		                                    CASE
					                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
					                        END  
					                        AND
		                                    c.id = ?
                           

                                UNION ALL
                                
                                  SELECT * 
                                    FROM (
                                     SELECT id, parent_id,
		                                product_id,  product_name, diskripsi, price, price_normal, sell_price, sell_price_online, qty_max, grand_total_min, qty, qty_conv_cup, qty_conv_biang, qty_conv_bubuk, qty_conv_makanan, 
		                                image_media, campaign_id, campaign_name, start_date, end_date, discount_percent, product_type, non_stock, Balance,
		                               ifnull(sold,0) as sold, (limit_trans - ifnull(sold,0)) as available, limit_trans, is_product_bundle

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
				                                  when $case = 'po' then 
                                                    (ifnull(tvcpa.up_price,0) + p.price)
				                                  when $case = 'so' then 
                                                    CASE
		                                             WHEN
		                                              $shipment = null or $shipment = '' then 
				                                       (ifnull(tvcpa.up_sell_price,0) + p.sell_price)  
		                                             WHEN 
		                                               $shipment = 'take_away' then
		                                               (ifnull(tvcpa.up_sell_price,0) + p.sell_price) 
		                                             WHEN 
		                                               $shipment != 'take_away' then   
				                                       (ifnull(tvcpa.up_sell_price_online,0) + p.sell_price_online)
		                                             end
                                               END as price_normal,       
                                               
                                            CASE
                                             WHEN
                                              $shipment = null or $shipment = '' then    
	                                               CASE
					                                  when cib.sell_price = 0 then
			                                             ifnull(cib.sell_price,0) 
	                                                  when cib.sell_price != 0 then
	                                                     ifnull(tvcpa.up_sell_price,0) + cib.sell_price 
	                                               END  
	                                         WHEN 
                                              $shipment = 'take_away' then   
	                                               CASE
					                                  when cib.sell_price = 0 then
			                                             ifnull(cib.sell_price,0) 
	                                                  when cib.sell_price != 0 then
	                                                     ifnull(tvcpa.up_sell_price,0) + cib.sell_price 
	                                               END 
	                                        WHEN 
                                              $shipment != 'take_away' then       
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
				                                     when $case = 'po' then concat('".root_image()."', pm.image_media) when $case = 'so' then concat('".root_image()."', pm.image_media_outlet) END as image_media, c.id as campaign_id, c.campaign_name, c.start_date, c.end_date, c.discount_percent, p.product_type, pc.non_stock, 
				                                       CASE 
				                                       when $case = 'po' then 
                                                         ifnull(t.Balance,0)
                                                       when $case = 'so' then
					                                       CASE
										                    WHEN 
										                     p.product_type = 'biang teh' THEN 1000000
										                    WHEN 
										                     p.product_type = 'etc' THEN 1000000  
										                    ELSE
										                      ifnull(t.Balance,0)
										                  END 
                                                       END
									                  as Balance, 
		                                     CASE
				                                     when $case = 'po' then 
				                                                       (select COUNT(distinct opoi.po_id) as sold 					
				                                      					 from outlet_purchase_order_item opoi
				                                      					  JOIN outlet_purchase_order_log opol on opol.id=opoi.po_id
																	      join campaign c on opoi.campaign_id=c.id
																	      left join actor aopolf on opol.payment_verificator_id=aopolf.id
																	   where 
																	     c.case_discount = 'bundling' and
																	     c.id = ? and opoi.outlet_id=? and
																	     CASE
												                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
												                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
												                         END
												                         and ifnull(aopolf.step,0) != 2
												                         AND 
																	     opoi.doctype = 'PO' AND opoi.reff_id = 0)

				                                     when $case = 'so' then 
																		  (select COUNT(distinct tti.id) as sold 					
                                                                            from tenant_transaction_item tti
                                                                             join cash_reg cr on tti.cash_register_id=cr.id
																		     join campaign c on tti.campaign_id=c.id  
																		   where 
																		     c.case_discount = 'bundling' and
																		     c.id = ? and cr.outlet_id=? and
																		     CASE
													                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
													                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
													                         END
													                         AND 
																		     tti.is_refound=0) 
													END as sold,
													c.limit_trans,

                                                    CASE 
										             WHEN cib.sell_price = 0 OR cib.sell_price_online = 0 THEN 'true'
											         WHEN MIN(CASE WHEN cib.sell_price = 0 OR cib.sell_price_online = 0 THEN 1 END) 
											             OVER () IS NULL   -- artinya tidak ada satupun row yg harga = 0
											             AND ROW_NUMBER() OVER (ORDER BY cib.id) = 1 
											         THEN 'true'
											         ELSE 'false'
												    END AS is_product_bundle		     
			                                     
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
						                         WHEN ? = 'po' then p.is_sall_to_outlet = p.is_sall_to_outlet and 
						                                                  (p.is_sall_only_promo_ro = 1 or p.is_sall_only_promo_ro = 0)
						                         WHEN ? = 'so' then p.is_sall_to_outlet = 1 and 
						                                                  (p.is_sall_only_promo_outlet = 1 or p.is_sall_only_promo_outlet = 0)
						                       END 
						                        AND 
						                        p.published = 1 and
		                                        c.is_active = 1 and 
		                                        c.case_discount = 'bundling' and
		                                        c.doctype = ? and
		                                        CASE
						                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
						                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
						                        END 
					                            and
		                                        c.id = ?
		                            ) as z
		                          ) as zz 
                                  where zz.available > 0";
				   
                   $bindings = [
								 $case_or, $outlet, $campaign,
								 $campaign, $outlet, $outlet, // po
								 $campaign, $outlet, $outlet, // so
								 $case_or, $case_or,
								 $case_or, $outlet, $campaign
								];

                   $recordset =  $this->m_model->execSQL($query2, $bindings)->result_array();
                   $rs = $this->buildTree($recordset, 'parent_id', 'id');

            break;
            case "voucher":

                    $query = "SET @arr_product_id = (SELECT product_id
                                                       FROM campaign 
                                                      WHERE 
                                                        STR_TO_DATE(start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
                                                        is_active = 1 and 
                                                        doctype = ? and
                                                        case_discount = 'voucher' and
                                                        CASE
								                          WHEN is_assign_to_all_outlet = 1 THEN outlet_id = c.outlet_id
								                          WHEN is_assign_to_all_outlet = 0 THEN outlet_id LIKE CONCAT('%', ?, '%'))
								                        END 
								                        and
                                                        id = ?)";

                     $query2 = "SELECT c.id as id, 0 as parent_id,
		                                '' as product_id, '' as product_name, '' as diskripsi, '' as price, '' as price_normal, '' as sell_price, '' as sell_price_online, '' as qty_max, '' as grand_total_min, '' as qty, '' as qty_conv_cup, '' as qty_conv_biang, '' as qty_conv_bubuk, '' as qty_conv_makanan,
		                                '' as image_media, c.id as campaign_id, c.campaign_name as campaign_name, '' as start_date, '' as end_date, c.discount_percent as discount_percent,
		                                '' as sold, '' as available, '' as limit_trans		 
		                                 
		                               FROM campaign c

					                   WHERE 
					                        STR_TO_DATE(c.start_date, '%Y-%m-%d %H:%i:%s') <= NOW() AND STR_TO_DATE(c.end_date, '%Y-%m-%d %H:%i:%s') >= NOW() and
		                                    c.is_active = 1 and 
		                                    c.case_discount = 'voucher' and
		                                    c.doctype = ? and
		                                    CASE
					                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
					                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
					                        END  
					                        AND
		                                    c.id = ?
                           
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
								                    $shipment = null or $shipment = '' then 
				                                       (p.sell_price - ((p.sell_price * c.discount_percent) / 100))
				                                   WHEN 
                   									$shipment = 'take_away' then  
                   									   (p.sell_price - ((p.sell_price * c.discount_percent) / 100))
                   								   WHEN 
                                                    $shipment != 'take_away' then 	  
				                                       (p.sell_price_online - ((p.sell_price_online * c.discount_percent) / 100))
				                                   END as sell_price, 
                                                    
                                                    (p.sell_price_online - ((p.sell_price_online * c.discount_percent) / 100)) as sell_price_online,

				                                    c.qty_max, c.grand_total_min, '' as qty, p.qty_conv_cup, p.qty_conv_biang, p.qty_conv_bubuk, p.qty_conv_makanan, CASE
				                                     when $case = 'po' then concat('".root_image()."', pm.image_media) when $case = 'so' then concat('".root_image()."', pm.image_media_outlet) END as image_media, c.id as campaign_id, c.campaign_name, c.start_date, c.end_date, c.discount_percent,
				                                     CASE
						                                     when $case = 'po' then 
							                                                   (select COUNT(distinct opo.id) as sold 					
						                                      					 from outlet_purchase_order opo
																			      JOIN outlet_purchase_order_log opol on opol.id=opo.id
																			      join campaign c on opo.campaign_id=c.id
																			      left join actor aopolf on opol.payment_verificator_id=aopolf.id
																			   where 
																			     c.case_discount = 'voucher' and
																			     c.id = ? and opo.outlet_id=? and
																			     CASE
														                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
														                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
														                         END
														                         and ifnull(aopolf.step,0) != 2
														                         AND 
																			     opo.doctype = 'PO' AND opo.reff_id = 0)

						                                     when $case = 'so' then 
						                                      					  (select COUNT(distinct tto.id) as sold 					
						                                      					  	from tenant_transaction_order tto
		                                                                             join cash_reg cr on tto.cash_register_id=cr.id
																				     join campaign c on tto.campaign_id=c.id
																				   where 
																				     c.case_discount = 'voucher' and
																				     c.id = ? and cr.outlet_id=? and
																				     CASE
															                           WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
															                           WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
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
				                                        c.doctype = ? and
				                                        CASE
								                          WHEN c.is_assign_to_all_outlet = 1 THEN c.outlet_id = c.outlet_id
								                          WHEN c.is_assign_to_all_outlet = 0 THEN FIND_IN_SET(?, c.outlet_id) > 0
								                        END  
								                        and
				                                        c.id = ?
				                            ) as z
				                          ) as zz 
		                                  where zz.available > 0";
														   
				   
				   // $rs = var_dump($query2);

                    $bindings = [
								 $case_or, $outlet, $campaign,
								 $campaign, $outlet, $outlet, // po
								 $campaign, $outlet, $outlet, // so
								 $case_or, $outlet, $campaign
								];

                                 $this->m_model->execSQL($query, [$case_or, $outlet, $campaign]); 
                   $recordset =  $this->m_model->execSQL($query2, $bindings)->result_array();
                   $rs = $this->buildTree($recordset, 'parent_id', 'id');

         	break;
      	  }         
           
          $sql5 = "DROP TABLE Temp";
          $this->m_model->execSQL($sql5);

          $sql6 = "DROP TABLE Temp_vcpa";
          $this->m_model->execSQL($sql6);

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
	  	  
	  	  // var_dump($final_sql);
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
					  u.id = ?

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
					  oe.id_user_employee = ?";

          $rs = $this->m_model->execSQL($query,[$user, $user])->result_array();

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
				       FIND_IN_SET (? , payment_method_id) > 0 
				       and published = 1";

          $rs = $this->m_model->execSQL($query, [$payment_method])->result_array();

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
	              /*awp.step = 1 and*/ o.id=?";

          $rs = $this->m_model->execSQL($query, [$outlet])->row();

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
                    where id_outlet=?";
          $rs = $this->m_model->execSQL($query, [$outlet])->result_array();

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
					  where o.id = ?";
          $rs = $this->m_model->execSQL($query,[$outlet])->result_array();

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
	                     WHEN ? != '' THEN o.id = ? ELSE o.id = o.id 
	                  END
	                   and
	                  CASE
	                     WHEN ? != '' THEN u.parent_user_id = ? and u.id = ? ELSE u.parent_user_id = ? 
	                  END";
          $rs = $this->m_model->execSQL($query, [$outlet, $outlet, $user, $parent_user, $user, $parent_user])->result_array();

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
                   where o.id =?";

          $this->m_model->execSQL($query0, [$outlet]);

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
                     when ? != '' then pc.id = ?
                     when ? = '' then pc.id = pc.id 
                    END";
          $rs = $this->m_model->execSQL($query, [$id, $id, $id])->result_array();

	      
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
            $firstDateSO = trim($this->input->get('start_date') ?? '');
            
            if ($firstDateSO !== '') {
              $firstDateSO1 = $firstDateSO.' 00:00:00';
            }

            if ($firstDateSO !== '') {
              $firstDateSO2 = $firstDateSO.' 23:59:59';
            }
            
            $firstDate = $this->input->get('start_date').' 00:00:00';
            $lastDate = $this->input->get('end_date').' 23:59:59';
            
            $endDate = trim($this->input->get('end_date') ?? '');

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
	                                       opo.doctype = 'PO' and opo.outlet_id = ?
	                                      
				                          AND
				                          CASE
				                             WHEN ifnull(u.id,0) != 0 THEN
		                                       opo.id_user in (SELECT id AS id FROM user where parent_user_id= ? 
		                                                        UNION 
		                                                        SELECT parent_user_id AS id FROM user where id= ?
		                                                        UNION 
		                                                        SELECT ? AS id) 
                                              ELSE 
                                               opo.id_user = opo.id_user
                                          END      
	                                       AND
		                                  STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= ? AND
		                                   CASE
			                                 WHEN ? = 'cod' THEN pm.payment_method = 'COD'
			                                 WHEN ? = 'cod_term' THEN pm.payment_method = 'COD_TERM'
			                                 WHEN ? = 'transfer' THEN pm.payment_method = 'TRANSFER'
			                                 ELSE pm.payment_method = pm.payment_method
			                               END
		                                    AND
			                               CASE
			                                 WHEN ? = 'pending' THEN ifnull(aopolf.step,0) = 0
			                                 WHEN ? = 'lunas' THEN ifnull(aopolf.step,0) = 1
			                                 WHEN ? = 'reject' THEN ifnull(aopolf.step,0) = 2
			                                 WHEN ? = 'return' THEN ifnull(opol.pending_act,0) = 6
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
	                                    opo.doctype = 'PO' and opo.outlet_id = ?
	                                       
				                         AND 

				                         CASE
				                             WHEN ifnull(u.id,0) != 0 THEN
		                                       opo.id_user in (SELECT id AS id FROM user where parent_user_id= ? 
		                                                        UNION 
		                                                        SELECT parent_user_id AS id FROM user where id= ? 
		                                                        UNION 
		                                                        SELECT ? AS id) 
                                              ELSE 
                                               opo.id_user = opo.id_user
                                          END      
	                                     AND
	                                     STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') >= ? AND STR_TO_DATE(opo.purchase_date, '%Y-%m-%d %H:%i:%s') <= ? AND
	                                   CASE
		                                 WHEN ? = 'cod' THEN pm.payment_method = 'COD'
		                                 WHEN ? = 'cod_term' THEN pm.payment_method = 'COD_TERM'
		                                 WHEN ? = 'transfer' THEN pm.payment_method = 'TRANSFER'
		                                 ELSE pm.payment_method = pm.payment_method
		                               END
	                                    AND
		                               CASE
		                                 WHEN ? = 'pending' THEN ifnull(aopolf.step,0) = 0
		                                 WHEN ? = 'lunas' THEN ifnull(aopolf.step,0) = 1
		                                 WHEN ? = 'reject' THEN ifnull(aopolf.step,0) = 2
		                                 WHEN ? = 'return' THEN ifnull(opol.pending_act,0) = 6
		                                 ELSE opol.payment_verificator_id = opol.payment_verificator_id
		                               END
		                ) as z 
		                ORDER by z.purchase_date DESC
							";
		            
		            $bindings = [
							    // Subquery 1
							    $outlet, $user, $user, $user, 
							    $firstDate, $lastDate, 
							    $payment_method, $payment_method, $payment_method,
							    $payment_status, $payment_status, $payment_status, $payment_status,

							    // Subquery 2
							    $outlet, $user, $user, $user, 
							    $firstDate, $lastDate, 
							    $payment_method, $payment_method, $payment_method,
							    $payment_status, $payment_status, $payment_status, $payment_status
							];

                	$recordset =  $this->m_model->execSQL($query, $bindings)->result_array();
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
                           WHERE
							    -- filter user (jika ada)
							    (? = '' OR cr.open_by = ?)

							    -- filter outlet (jika ada)
							    AND (? = '' OR tto.outlet_id = ?)

							    -- filter cash register (jika ada)
							    AND (? = '' OR tto.cash_register_id = ?)

							    -- filter payment method
							    AND (
							        ? = '' 
							        OR ? = 'all' 
							        OR pmm.payment_method = ?
							    )

							    -- filter tanggal
							    AND (
							        (? = '' 
							            AND tto.transaction_date >= ? 
							            AND tto.transaction_date <= ?)
							        OR (? != '' 
							            AND tto.transaction_date >= ? 
							            AND tto.transaction_date <= ?)
							    )"; 
		            
		            $bindings = [
					    $user, $user,                               // filter user
					    $outlet, $outlet,                           // filter outlet
					    $cash_register_id, $cash_register_id,       // filter cash register
					    $payment_method, $payment_method, $payment_method, // filter payment
					    $endDate, $firstDateSO1, $firstDateSO2, // tanggal mode 1
					    $endDate, $firstDate, $lastDate            // tanggal mode 2
					];

			        $rs =  $this->m_model->execSQL($query, $bindings)->result_array();

			        // $final_sql = get_interpolated_query($this->db, $query, $bindings);
 	            
 	            break;
			   case "pm":
			    	$query = "SELECT pmm.id, pmm.payment_method, pmm.payment_name, pmm.account_number, pmm.id_outlet, concat('".root_image()."', pmm.media) as media, is_active 
					      FROM payment_method_mitra pmm
					        join outlet o on pmm.id_outlet=o.id
							join mitra m on o.id_mitra=m.id
					       where pmm.id_outlet= ? and m.id_user = ?"; 
		
			        $rs =  $this->m_model->execSQL($query, [$outlet, $user])->result_array();
 	      
			    break;
			   case "io":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes 
						        FROM titemtransferoutlet it
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id 
						       where b.id= ? and it.DocType='IO' and it.Void = 0
						        -- filter tanggal
							    AND (
							        (? = '' and ? = '' 
							            AND it.Date >= concat(curdate() + interval -31 day,' 00:00:00') 
							            AND it.Date <= now() )
							        OR (? != '' and ? != '' 
							            AND it.Date  >= ? 
							            AND it.Date <= ?)
							    )"; 
		
			        $rs =  $this->m_model->execSQL($query, [$outlet, $firstDateSO, $endDate, $firstDateSO, $endDate, $firstDate, $lastDate])->result_array();
 	      
			    break;
			   case "ii":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes 
						        FROM titemtransferoutlet it
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id 
						       where c.id= ? and it.DocType='II' and it.Void = 0
						       -- filter tanggal
							    AND (
							        (? = '' and ? = '' 
							            AND it.Date >= concat(curdate() + interval -31 day,' 00:00:00') 
							            AND it.Date <= now() )
							        OR (? != '' and ? != '' 
							            AND it.Date  >= ? 
							            AND it.Date <= ?)
							    )"; 
		
			        $rs =  $this->m_model->execSQL($query, [$outlet, $firstDateSO, $endDate, $firstDateSO, $endDate, $firstDate, $lastDate])->result_array();
			        // $final_sql = get_interpolated_query($this->db, $query, [$outlet, $firstDateSO, $endDate, $firstDateSO, $endDate, $firstDate, $lastDate]);
 	      
			    break;
			   case "do":
			    	$query = "SELECT ia.id, ia.Number as number_transaction, ia.Doctype as doctype, ia.Date as date, 
				               b.outlet_address as outlet_address, ia.Notes as notes 
						        FROM titemadjustment ia
						         LEFT JOIN outlet b ON ia.WarehouseID = b.id 
						       where b.id= ? and ia.DocType='DO' and ia.Void = 0
						       -- filter tanggal
							    AND (
							        (? = '' and ? = '' 
							            AND ia.Date >= concat(curdate() + interval -31 day,' 00:00:00') 
							            AND ia.Date <= now() )
							        OR (? != '' and ? != '' 
							            AND ia.Date  >= ? 
							            AND ia.Date <= ?)
							    )"; 
		
			        $rs =  $this->m_model->execSQL($query, [$outlet, $firstDateSO, $endDate, $firstDateSO, $endDate, $firstDate, $lastDate])->result_array();
 	      
			    break;
			   case "di":
			    	$query = "SELECT ia.id, ia.Number as number_transaction, ia.Doctype as doctype, ia.Date as date, 
				               b.outlet_address as outlet_address, ia.Notes as notes 
						        FROM titemadjustment ia
						         LEFT JOIN outlet b ON ia.WarehouseID = b.id 
						       where b.id= ? and ia.DocType='DI' and ia.Void = 0
						       -- filter tanggal
							    AND (
							        (? = '' and ? = '' 
							            AND ia.Date >= concat(curdate() + interval -31 day,' 00:00:00') 
							            AND ia.Date <= now() )
							        OR (? != '' and ? != '' 
							            AND ia.Date  >= ? 
							            AND ia.Date <= ?)
							    )"; 
		
			        $rs =  $this->m_model->execSQL($query, [$outlet, $firstDateSO, $endDate, $firstDateSO, $endDate, $firstDate, $lastDate])->result_array();
 	      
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
	  	   
	  	   // var_dump($final_sql);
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
	                           '' as discount_percent, '' as purchase_note_item,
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
			 	               where opo.id=?
			 	            
			 	            UNION ALL
			 	            
			 	              SELECT '' as id, opo.id as parent_id, '' as outlet_id, '' as outlet_address,  '' as outlet_village, '' as outlet_district, '' as outlet_regency, '' as outlet_province,
            					  '' as gmap_url, '' as purchase_date, '' as purchase_datetime, '' as aopolf, '' as payment_method_id, '' as purchase_invoice, '' as payment_amount, '' as payment_amount_plus_tax, '' as shipping_amount, '' as tax_amount, '' as discount_percent_voucher, '' as discount_amount, '' as tax_percent, '' as payment_method, '' as warehouse_id, '' as courier, '' as type_courier, '' as driver_category_id, '' as driver_category_name, '' as delivery_number, '' as  purchase_note, '' as payment_verificator_note, '' as payment_verification_date, '' as po_verification_date, '' as po_shipping_date, '' as po_shipped_date, '' as id_user_received, '' as name_user_received, '' as po_received_date, '' as pending_act, '' as payment_name, '' as account_number, '' as prof_of_payment, '' as total_cash_cod, c.id as campaign_id,
            					  c.campaign_name, '' as campaign_name_voucher, c.case_discount,
			                  '' as payment_status, p.id as product_id, p.name as product_name, p.product_type, opoi.qty, opoi.qty_conv_cup, opoi.qty_conv_biang, opoi.qty_conv_bubuk, opoi.qty_conv_makanan, opoi.price, opoi.total_price, opoi.discount_percent, opoi.purchase_note_item, '' as delivery_status, '' as show_button, '' as show_button_transfer, '' as show_button_edit

			                    FROM outlet_purchase_order opo
	                             JOIN outlet_purchase_order_item opoi on opoi.po_id = opo.id
	                             JOIN product p on opoi.product_id = p.id
	                             left join campaign c on c.id = opoi.campaign_id
			                     left join campaign cc on cc.id = opo.campaign_id
	                           where opo.id=?
	                       ) as y";   

                	$recordset =  $this->m_model->execSQL($query, [$id, $id])->result_array();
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
                          where tto.id = ?";
			     
			        $rs =  $this->m_model->execSQL($query, [$id])->result_array();

			  
			    break;
			  case "pm":
			    $query = "SELECT id, payment_method, payment_name, account_number, id_outlet, concat('".root_image()."', media) as media FROM payment_method_mitra 
                          where id=?"; 
		
			        $rs =  $this->m_model->execSQL($query, [$id])->result_array();
 	      
			    break; 
			  case "io":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes, p.name as product_name, itd.Qty as qty 
						        FROM titemtransferoutlet it
						         LEFT JOIN titemtransferoutletdtl itd on it.id=itd.DocID
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id
	  	                         JOIN product p ON itd.ItemID = p.id 
						       where it.DocType='IO' and it.Void = 0 and it.id=?"; 
		
			        $rs =  $this->m_model->execSQL($query, [$id])->result_array();
 	      
			    break;
			   case "ii":
			    	$query = "SELECT it.id, it.Number as number_transaction, it.Doctype as doctype, it.Date as date, 
				               b.outlet_address as outlet_address_src, c.outlet_address as outlet_address_dst, it.Notes as notes, p.name as product_name, itd.Qty as qty 
						        FROM titemtransferoutlet it
						         LEFT JOIN titemtransferoutletdtl itd on it.id=itd.DocID
						         LEFT JOIN outlet b ON it.SrcWarehouseID = b.id 
	  	                         LEFT JOIN outlet c ON it.DstWarehouseID = c.id
	  	                         JOIN product p ON itd.ItemID = p.id 
						       where it.DocType='II' and it.Void = 0 and it.id=?"; 
		
			        $rs =  $this->m_model->execSQL($query, [$id])->result_array();
 	      
			    break; 
			   case "do":
			    	$query = "SELECT ia.id, ia.Number as number_transaction, ia.Doctype as doctype, ia.Date as date, 
				               b.outlet_address as outlet_address, ia.Notes as notes, p.name as product_name, iad.Qty as qty 
						        FROM titemadjustment ia
						         LEFT JOIN titemadjustmentdtl iad on ia.id=iad.DocID
						         LEFT JOIN outlet b ON ia.WarehouseID = b.id
	  	                         JOIN product p ON iad.ItemID = p.id 
						       where ia.DocType='DO' and ia.Void = 0 and ia.id=?"; 
		
			        $rs =  $this->m_model->execSQL($query, [$id])->result_array();
 	      
			    break;
			   case "di":
			    	$query = "SELECT ia.id, ia.Number as number_transaction, ia.Doctype as doctype, ia.Date as date, 
				               b.outlet_address as outlet_address, ia.Notes as notes, p.name as product_name, iad.Qty as qty 
						        FROM titemadjustment ia
						         LEFT JOIN titemadjustmentdtl iad on ia.id=iad.DocID
						         LEFT JOIN outlet b ON ia.WarehouseID = b.id
	  	                         JOIN product p ON iad.ItemID = p.id 
						       where ia.DocType='DI' and ia.Void = 0 and ia.id=?"; 
		
			        $rs =  $this->m_model->execSQL($query, [$id])->result_array();
 	      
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
