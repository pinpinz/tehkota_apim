<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Purchase extends REST_Controller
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

    function getItem_get($warehouse_id,$outlet_id)
    {
      //ini untuk mengambil data array RAW
      $myurl = base_url().'/lookup/stock_cek/warehouse?warehouse='.$warehouse_id.'&product=&product_category_id=&outlet_id='.$outlet_id.'&is_sall_only_promo=1&is_additional=1';
      $bearer_token = $this->input->get_request_header('Authorization');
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

      return ($result);
    }

    function cekStockFirst_post($field_data,$warehouse_id,$payment_method_id)
    {
      //ini untuk mengambil data array RAW
      $myurl = base_url()."lookup/stock_cek/warehouse/po?warehouse=$warehouse_id&payment_method=$payment_method_id";
      $bearer_token = $this->input->get_request_header('Authorization');
      $body = json_encode($field_data);
      
      $ch = curl_init();
      curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: '.$bearer_token,
        'accept: application/json',
        'content-type: application/json',
      ));
      curl_setopt($ch, CURLOPT_URL, $myurl);
      curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
      curl_setopt($ch, CURLOPT_TIMEOUT, 30);

      $result = curl_exec($ch);
      curl_close($ch);

      return ($result);
    }


	function num2alpha($n) 
	{
	    $r = '';
	    while( $n > 0 ) {
	        $r = chr( ($n-1) % 26 + 0x41 ) . $r;
	        $n = floor( ($n-1) / 26 );
	    }
	    return $r;
	} 


	function add_post()
	{       
		    $calc_stock = false;
		    $web_maintenance = false;
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['outlet_id', 'user_id', 'payment_method_id', 'warehouse_id', /*'driver_category_id', 'shipping_amount', 'payment_amount',*/ 'detail'];
           
            $this->db->trans_begin(); 
	
			     	$row_unix         = $field_data['row_unix'];
			     	$outlet_id        = $field_data['outlet_id'];
			        $user_id          = $field_data['user_id'];
					$payment_method_id= $field_data['payment_method_id'];
					$purchase_date    = date('Y-m-d H:i:s');   //ubahformatTgl(date($field_data['purchase_date'])); //.' '.date('H:i:s');
					$warehouse_id 	  = $field_data['warehouse_id'];
					$campaign_id_voucher = $field_data['campaign_id'];
					$discount_percent_voucher = $field_data['discount_percent'];
					$case_discount_voucher    = $field_data['case_discount'];
					$purchase_note    = $this->db->escape_str($field_data['purchase_note']);
					$driver_category_id       = $field_data['driver_category_id'];
					$shipping_amount  = $field_data['shipping_amount'];
					// $payment_amount   = $field_data['payment_amount'];
					$payment_amount   = 0;
					$reminder_id      = $field_data['reminder_id'];
					$doctype          = 'PO';
					$basestock        =  -1;
					
					$length_unix = (int)(strlen($row_unix));
					$ver_app = (int)(substr($row_unix, (strlen($row_unix)-3), 3));
               
					$find_1 = strpos($row_unix,'-',0) + 1;
					$find_2 = strpos(substr($row_unix,(strpos($row_unix,'-',0) + 1), strlen($row_unix)),'-',0);
                    
                    $cek_app_web = (substr($row_unix, (strlen($row_unix)-3), 3));
                    $length_unix_web =  strpos(substr($row_unix,(strpos($row_unix,'-',0) + 1), strlen($row_unix)),'-',0);
					$ver_app_web = (int) (str_replace('.', '',  substr($row_unix, $find_1, $find_2)));
                    
					foreach ($field_name as $kf => $vf) {
					 	if (empty($field_data[$vf])) {
						    $is_valid = false;

							$status	  = false;
							$field	  = $field_name[$kf];
							$message  = $field_name[$kf] . " Tidak Boleh Kosong";
							$data     = [];
						}
					}
           
                    if ( (empty($warehouse_id) or $warehouse_id == ''  or $warehouse_id == 0) and $outlet_id != 0 ){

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
						              /*awp.step = 1 and*/ o.id='".$outlet_id."'";

				          	$rs = $this->m_model->execSQL($query)->row();
                            
                            if (!empty($rs)) {
                                $is_valid = true;
                                
                                $warehouse_id = $rs->warehouse_id;

                            }else{	

                		        $is_valid = false;
					
								$status	  = false;
								$field	  = '';
								$message  = " Outlet Anda Belum Memiliki Warehouse, kemungkinan mash Bug, Silahkan Belanja RO di website tehkota.co.id";
								$data     = [];
                            }
	                }else{
	                    if ($cek_app_web != 'web'){ 
		                    if ($length_unix == 16) {
								if ($ver_app >= 142) {
							        if ($calc_stock == false){
		                             $is_valid = true;
								    }else if ($calc_stock == true){	
								     $is_valid = false;
									
									 $status	  = false;
									 $field	  = '';
									 $message  = "maaf ulangi beberapa saat lagi sedang proses kalkulasi stock";
									 $data     = [];
								    }     
			                    }else{
			                    	$is_valid = false;
									
									$status	  = false;
									$field	  = '';
									$message  = " app ver ".$ver_app.", Mohon Update Aplikasi Terbaru Jika Belum ada Versi Terbaru Silahkan Belanja RO di website tehkota.co.id";
									$data     = [];
			                    }
		                    }else{
		                            $is_valid = false;
									
									$status	  = false;
									$field	  = '';
									$message  = " app ver Anda masih lama, Mohon Update Aplikasi Terbaru";
									$data     = [];	
		                    }
	                	}else if ($cek_app_web == 'web'){
	                		    if ($ver_app_web >= 140) {
								    if ($calc_stock == false){
		                             if ($web_maintenance == false){
		                                 $is_valid = true;
                                      }else{
                                         $is_valid = false;
									
										 $status	  = false;
										 $field	  = '';
										 $message  = "maaf aplikasi web sedang under maintenance silahkan belanja di APK android";
										 $data     = []; 	
                                      }
								    }else if ($calc_stock == true){	
								     $is_valid = false;
									
									 $status	  = false;
									 $field	  = '';
									 $message  = "maaf ulangi beberapa saat lagi sedang proses kalkulasi stock";
									 $data     = [];
								    }  
			                    }else{
			                        $is_valid = false;
						
									$status	  = false;
									$field	  = '';
									$message  = " app ver website ".$ver_app_web.", belum update mohon untuk hard refresh tekan Shift+Crtl+R..";
									$data     = [];
			                    }
	                	}
	                }	

                    //================================Merubah Array Detail include parent and child=========================================//
		                $rsgetItem = $this->getItem_get($warehouse_id,$outlet_id);
		                $arrgetItem = json_decode($rsgetItem);                       
	                    
	                    //================================menentukan item=========================================//
	                    foreach ($field_data['detail'] as $listdtl){
		                    foreach ($arrgetItem->data as $listgi) {
		                        if ( ($listdtl['product_id'] == $listgi->id) ) {
                                    
                                    	$detail_cart[] = [
			                                'product_id'          => $listgi->id,
									        'bundling_qty'        => $listdtl["bundling_qty"],
									        'qty'                 => $listdtl["qty"],
									        'price'               => $listdtl["price"],
									        'total_price'         => 0,
									        'campaign_id'         => $listdtl["campaign_id"],
									        'discount_percent' 	  => $listdtl["discount_percent"],
									        'case_discount' 	  => $listdtl["case_discount"], 
									        'purchase_note_item'  => $listdtl["purchase_note_item"],
									        'product_type' 		  => $listgi->product_type,
									        'product_name' 		  => $listgi->name,
									        'Balance' 		      => $listgi->Balance,
								        ];       
		                      	}else if ( ($listdtl['product_id'] == $listgi->parent_id) ) {
                                    
                                    	$detail_cart[] = [
			                                'product_id'          => $listgi->id,
									        'bundling_qty'        => $listdtl["bundling_qty"],
									        'qty'                 => $listdtl["qty"],
									        'price'               => $listgi->price,
									        'total_price'         => 0,
									        'campaign_id'         => $listdtl["campaign_id"],
									        'discount_percent' 	  => $listdtl["discount_percent"],
									        'case_discount' 	  => $listdtl["case_discount"], 
									        'purchase_note_item'  => $listdtl["purchase_note_item"],
									        'product_type' 		  => $listgi->product_type,
									        'product_name' 		  => $listgi->name,
									        'Balance' 		      => $listgi->Balance,
								        ];       
		                      	}
		                    } 
		                }
                    //=====================================================================================// 
                  
                    $field_data['detail'] = $detail_cart;

                    // $message = [$field_data['detail']];

		            if ($is_valid == true) {
	            	        $rs = $this->cekStockFirst_post($field_data,$warehouse_id,$payment_method_id);
					        $rsCekStock = json_decode($rs);
							            
							if ($rsCekStock->status == false){					          
					            	$status = false;
				             
				                  foreach ($rsCekStock->data as $arr) {
				                	$amessage = $amessage.', '.$arr->message;
				                  }
				                    $message = 'This Failed, '.$rsCekStock->message_campaign.', '.$amessage;
				                	$data = $rsCekStock->data;

							}else if ($rsCekStock->status == true){

									$query0 = "SELECT u.id 
										           FROM user u 
									               where u.id = '".$user_id."'";
				                 	$rs0 = $this->m_model->execSQL($query0)->row();

								if (empty($rs0)) {
								            	
			            		        $status = false;
					            		$message = 'Mohon maaf tidak dapat input data, id user anda tidak terdaftar'; 
					            		$data = [];


								}else if (!empty($rs0)){

										$query00 = "SELECT opo.* 
											           FROM outlet_purchase_order opo
											            JOIN outlet_purchase_order_log opol on opol.id=opo.id
											            left join actor aopolf on opol.payment_verificator_id=aopolf.id 
										               where /*opo.row_unix = '$row_unix' and*/ opo.outlet_id = '".$outlet_id."' 
										                
										                             and opo.warehouse_id='".$warehouse_id."'
										                             and opo.payment_amount = '".$field_data['payment_amount']."'
										                             and STR_TO_DATE(opo.purchase_date, '%Y-%m-%d') = CURDATE()
										                             and opo.payment_method_id = '".$payment_method_id."'
										                             and ifnull(aopolf.step,0) != 2
										                             and ifnull(pending_act,0) != 6
										                             /*
										                             and opo.id = (SELECT max(opo.id) as id 
																				    FROM outlet_purchase_order opo
																				    LEFT JOIN outlet_purchase_order_log opol on opol.id=opo.id 
																				    LEFT JOIN actor aopolf on opol.payment_verificator_id=aopolf.id
																				   where ifnull(aopolf.step,0) != 2)
																	 */";
					                 	$rs00 = $this->m_model->execSQL($query00)->row();

									if (!empty($rs00)) {
								            	
					            		        $status = false;
							            		$message = 'Data Sudah Pernah Diinputkan Sebelumnya Pada Outlet ID='.$outlet_id.' Dengan Total Rp. '.number_format($rs00->payment_amount,0,",",".").' Untuk Hari Ini, Silahkan Dicek Kembali..'; 
							            		$data = [];

						            }else if (empty($rs00)){		

							                $query000 = "SELECT count(*) as outstanding
														  FROM outlet_purchase_order opo
														    JOIN outlet_purchase_order_log opol on opol.id=opo.id
														    join payment_method pm on opo.payment_method_id=pm.id
														    left join actor aopolf on opol.payment_verificator_id=aopolf.id
														     where opo.doctype = 'PO' AND opo.reff_id = 0 and 
														         ifnull(aopolf.step,0) = 0 AND pm.payment_method = 'COD_TERM' AND opo.outlet_id = '".$outlet_id."'";
		                                    $rs000 = $this->m_model->execSQL($query000)->row();

										if ($rs000->outstanding > 0) {
									            	
						            		        $status = false;
								            		$message = 'Mohon Maaf Masih Ada Hutang COD TERM Pada Outlet ID='.$outlet_id.' Selesaikan Dulu Pembayarannya'; 
								            		$data = [];

							            }else if ($rs000->outstanding == 0) {

										        $querycekBK = "SELECT count(*) as outstanding, opo.purchase_invoice, opo.purchase_date
																  FROM outlet_purchase_order opo
																    JOIN outlet_purchase_order_log opol on opol.id=opo.id
																    join payment_method pm on opo.payment_method_id=pm.id
																    left join actor aopolf on opol.payment_verificator_id=aopolf.id
		                                                            left join outlet_purchase_order_attachment opoa on opoa.id_po=opo.id
																     where opo.doctype = 'PO' AND opo.reff_id = 0 and 
														                ifnull(aopolf.step,0) = 0 AND opoa.prof_of_payment is null AND pm.payment_method = 'TRANSFER' 
														                AND opo.outlet_id='".$outlet_id."'";
			                                    $rscekBK = $this->m_model->execSQL($querycekBK)->row();

											if ($rscekBK->outstanding > 0) {
										            	
							            		        $status = false;
									            		$message = 'Mohon maaf selesaikan dulu RO Transfer sebelumnya dengan upload bukti transfer terlebih dahulu, nomor :'.$rscekBK->purchase_invoice.' Tanggal :'.$rscekBK->purchase_date; 
	 								            		$data = [];

	                                        }else if ($rscekBK->outstanding == 0) {
										            //    $query0000 = "SELECT * FROM payment_method where id='".$payment_method_id."'";
					                                //    $rs0000 = $this->m_model->execSQL($query0000)->row();
			                                                
			                                        //        foreach ($field_data['detail'] as $list) {
			                                        //        	if (!empty($list['campaign_id']) != 0){
			                                        //        		 $is_campaign = true;
			                                        //        		 break;
			                                        //        	}else{
			                                        //                 $is_campaign = false; 
			                                        //        	}
			                                        //        }

													//if ($rs0000->payment_method != 'TRANSFER' and ($is_campaign == true or !empty($campaign_id_voucher) != 0) ) {

			                                        //            $status = false;
											        //    		$message = 'Mohon Maaf Promo Hanya Berlaku Pada Pembayaran Transfer Saja...'; 
											        //    		$data = [];
			                                        
			                                        //}else{

														if ((date('H:i') >= start_time_po()) and (date('H:i') <= end_time_po()))  { 
												            
												            $query1 = "INSERT INTO outlet_purchase_order 
												                     (row_unix, doctype, basestock, outlet_id, id_user, payment_method_id, purchase_date, warehouse_id, campaign_id, discount_percent, case_discount, purchase_note, shipping_amount, reminder_id) VALUES
												                     ('".$row_unix."', '".$doctype."', '".$basestock."', '".$outlet_id."', '".$user_id."', '".$payment_method_id."', '".$purchase_date."', '".$warehouse_id."', 
												                      '".$campaign_id_voucher."', '".$discount_percent_voucher."', '".$case_discount_voucher."', '".$purchase_note."', '".$shipping_amount."', 
												                      '".$reminder_id."')";   
												            $this->m_model->execSQL($query1);
			                                                
			                                                $query2 = "SELECT opo.id, opo.warehouse_id, m.tax_percent FROM outlet_purchase_order opo
												                       LEFT JOIN outlet o on opo.outlet_id=o.id
												                       LEFT JOIN mitra m on o.id_mitra=m.id
												                       WHERE opo.id = (SELECT MAX(id) as id FROM outlet_purchase_order)";   
												            $rs2 = $this->m_model->execSQL($query2)->row();

												            $id = $rs2->id;
												            $warehouse_id = $rs2->warehouse_id;
												            $tax_percent = $rs2->tax_percent;
			                                                
			                                                //==========================detail===================================//
												          	if (!empty($field_data['detail'])){ 
													            foreach ($field_data['detail'] as $list) {
													            	
													            	$product_id = $list['product_id'];
													            	$qty = $list['qty'];
													            	$price = $list['price'];
													            	$campaign_id 	  = $list['campaign_id'];
																	$discount_percent = $list['discount_percent'];
																	$case_discount    = $list['case_discount'];
													            	$purchase_note_item = $this->db->escape_str($list['purchase_note_item']);

													            	if (!empty($list['bundling_qty'])){
			                                                          $bundling_qty = $list['bundling_qty'];
			                                                        }else{
			                                                          $bundling_qty = 0;	
			                                                        } 

													            	if ($case_discount == 'bundling' and $bundling_qty > 0) {
			                                                          $total_price = ($bundling_qty * $price);
			                                                        }else if ($case_discount != 'bundling') {
			                                                          $total_price = ($qty * $price);
			                                                        }else{
			                                                          $total_price = $list['total_price'];	
			                                                        }

			                                                        $payment_amount +=  $total_price;

			                                                        //=============================================================//
																	$query3 = "SELECT * FROM product where id='".$product_id."'";   
												            		$rs3 = $this->m_model->execSQL($query3)->row();
			                                                        
			                                                        $product_type = $rs3->product_type;

												           			$qty_conv_cup = ($qty * $rs3->qty_conv_cup);
												                    $qty_conv_biang = ($qty * $rs3->qty_conv_biang);
												                    $qty_conv_bubuk = ($qty * $rs3->qty_conv_bubuk);
												                    $qty_conv_makanan = ($qty * $rs3->qty_conv_makanan);
												                    //=============================================================//

													            	$query4 = "INSERT INTO outlet_purchase_order_item 
												                              (po_id, purchase_date, outlet_id, doctype, basestock, product_id, bundling_qty, qty, qty_conv_cup, qty_conv_biang, qty_conv_bubuk, qty_conv_makanan, price, total_price, campaign_id, discount_percent, case_discount, purchase_note_item) VALUES
												                              ('".$id."', '".$purchase_date."','".$outlet_id."', '".$doctype."', '".$basestock."', '".$product_id."', '".$bundling_qty."', '".$qty."', '".$qty_conv_cup."', '".$qty_conv_biang."', '".$qty_conv_bubuk."', '".$qty_conv_makanan."', '".$price."', 
												                               '".$total_price."', 
												                               '".$campaign_id."', '".$discount_percent."', '".$case_discount."', '".$purchase_note_item."')";  
												                    $this->m_model->execSQL($query4);	

												                    //=======================update stock===========================//
													                foreach ($rsCekStock->data as $listcs) {
                                                                       if ($list['product_id'] == $listcs->product_id) {
                                                                       	     
                                                                       	    $updateStock = ($listcs->Balance - $qty);
                                                                            $Balance_last_in = date('Y-m-d H:i:s'); 

	                                                                        $queryopsd = "DELETE FROM warehouse_product_stock
	                                                                                       WHERE ItemCode = '".$listcs->product_id."' and Warehouse = '".$warehouse_id."'";      
													                        $this->m_model->execSQL($queryopsd);

	                                                                        $queryops = "INSERT INTO warehouse_product_stock
													                              (ItemCode, ItemName, Warehouse, Balance, Balance_last_in) VALUES
													                              ('".$listcs->product_id."', '".$listcs->product_name."', '".$warehouse_id."', '".$updateStock."', '".$Balance_last_in."')";   
													                        $this->m_model->execSQL($queryops);
                                                                       } 	
																	}
                                                                    //=======================update stock===========================//

													            }
												           	}
						                                    //==========================detail===================================//

						                                   	if ($case_discount_voucher == 'voucher'){
						                                    	 $discount_amount = ($payment_amount * $discount_percent_voucher) / 100; 
						                                  	}else{
						                                  		 $discount_amount = 0;
						                                  	} 

												            $tax_amount = ($payment_amount * $tax_percent) / 100;
												            $payment_amount_plus_tax = (($payment_amount + $tax_amount) - $discount_amount) + $shipping_amount;   
												            $logical_number_invoice = 'PO-'.$this->num2alpha($warehouse_id).'-'.time();

												            $query5 = "UPDATE outlet_purchase_order SET purchase_invoice='".$logical_number_invoice."',
												                      tax_percent='".$tax_percent."', tax_amount='".$tax_amount."', discount_amount='".$discount_amount."', payment_amount='".$payment_amount."', payment_amount_plus_tax='".$payment_amount_plus_tax."'
												                      WHERE id='".$id."'";   
												            $this->m_model->execSQL($query5);

												           	$query6 = "INSERT INTO outlet_purchase_order_log 
												                     (id) VALUES
												                     ('".$id."')";   
												            $this->m_model->execSQL($query6);
			                                              
												            $query7 = "INSERT INTO outlet_purchase_order_attachment 
												                     (id_po) VALUES
												                     ('".$id."')";   
												            $this->m_model->execSQL($query7); 
						                                  
						                                  	$query8 = "UPDATE outlet_purchase_order_log SET driver_category_id='".$driver_category_id."'
												                        WHERE id='".$id."'";   
												            $this->m_model->execSQL($query8);

						                                //kirim pesan email ke gudang wilayah//    
						                                   // disabled dulu mempengaruhi lemot 18-02-2025 //
						                                   // $st = $this->sendmail_po($id);
						                                //kirim pesan email ke gudang wilayah//

												       //=======================INSERT LOG=================================// 
													    $queryLog1 = "SELECT concat(concat('PO Add => | purchase_date: ',opo.purchase_date,' / purchase_invoice: ',opo.purchase_invoice,' / outlet_id: ',opo.outlet_id),' / campaign_id: ',ifnull(opo.campaign_id,0),' / case_discount: ',ifnull(opo.case_discount,''),' ',group_concat('product_id: ',ifnull(opoi.product_id,0),' / product_name: ',ifnull(p.name,0),' / qty: ',ifnull(opoi.qty,0),' / price: ',ifnull(opoi.price,0),' / total_price: ',ifnull(opoi.total_price,0),' / campaign_id: ',ifnull(opoi.campaign_id,0),' / case_discount: ',ifnull(opoi.case_discount,''))) as activity
											              from outlet_purchase_order opo
											               left join outlet_purchase_order_item opoi on opoi.po_id=opo.id
											               left join product p on opoi.product_id=p.id
											              where opo.id = '$id'";

												        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
												        $activity = $rs_activity->activity;

												        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
												                     ('".$user_id."', '".$id."', 'outlet_purchase_order', '".$purchase_date."', '".$activity."')";
												                     $this->m_model->execSQL($queryLog2);
												       //=======================INSERT LOG=================================//

									          	    	    $status = true;
										            		$message ='Success Input Data';
										            		$data[] = [
										            			        'po_id' => $id,
										            	                'purchase_date' => $purchase_date,
										            	                'purchase_invoice' => $logical_number_invoice,
										            	                'send_mail_status' => $st,
										            	              ];
										            	}else{
															$status = false;
										            		$message ='This Failed, Input PO must time in 07:00 - 15:00';
										            		$data = [];
										            	} 
										            //}	
										    }        	
							            }	             
	                                }
	                            }    
	            	    	}         
          	    	}

            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE) {
            	$e = $this->db->error();
            	$result = [
					'status'	=> false,
					'message'	=> 'Error Database Silahkan Periksa Inputan Anda',
					'data'      => [],
				];

				$this->response($result, REST_Controller::HTTP_BAD_REQUEST);
                //if something went wrong, rollback everything
                $this->db->trans_rollback();
                return FALSE;
            } else {
                $result = [
					'status'	=> $status,
					'message'	=> $message,
					'data'      => $data,
				];
		        if ($status == false){
                 $this->response($result, REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                }else{
		         $this->response($result, REST_Controller::HTTP_OK);
		        }
                //if everything went right, commit the data to the database
                $this->db->trans_commit();
            }    
            
	}

	function edit_post()
	{

            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['outlet_id', 'user_id', 'payment_method_id', 'warehouse_id', /*'driver_category_id', 'shipping_amount', 'payment_amount',*/ 'detail'];
               
            $this->db->trans_begin(); 

	            	$id               = $field_data['id'];
			     	$outlet_id        = $field_data['outlet_id'];
			        $user_id          = $field_data['user_id'];
					$payment_method_id= $field_data['payment_method_id'];
					$purchase_date_edit= date('Y-m-d H:i:s');
					$warehouse_id 	  = $field_data['warehouse_id'];
					$campaign_id_voucher = $field_data['campaign_id'];
					$discount_percent_voucher = $field_data['discount_percent'];
					$case_discount_voucher    = $field_data['case_discount'];
					$purchase_note    = $this->db->escape_str($field_data['purchase_note']);
					$driver_category_id       = $field_data['driver_category_id'];
					$shipping_amount  = $field_data['shipping_amount'];					
					// $payment_amount   = $field_data['payment_amount'];
					$payment_amount   = 0;
					$reminder_id      = $field_data['reminder_id'];
					$doctype          = 'PO';
					$basestock        =  -1;

					foreach ($field_name as $kf => $vf) {
					 	if (empty($field_data[$vf])) {
						    $is_valid = false;

							$status	  = false;
							$field	  = $field_name[$kf];
							$message  = $field_name[$kf] . " Tidak Boleh Kosong";
							$data     = [];
						}
					}

                    if ( (empty($warehouse_id) or $warehouse_id == ''  or $warehouse_id == 0) and $outlet_id != 0 ){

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
						              /*awp.step = 1 and*/ o.id='".$outlet_id."'";

				          	$rs = $this->m_model->execSQL($query)->row();
                            
                            if (!empty($rs)) {
                                $is_valid = true;
                                
                                $warehouse_id = $rs->warehouse_id;

                            }else{	

                		        $is_valid = false;
					
								$status	  = false;
								$field	  = '';
								$message  = " Outlet Anda Belum Memiliki Warehouse, kemungkinan mash Bug, Silahkan Belanja RO di website tehkota.co.id";
								$data     = [];
                            }
                    }
                    
                    //================================Merubah Array Detail include cup or bowl=========================================//
		                $rsgetItem = $this->getItem_get($warehouse_id,$outlet_id);
		                $arrgetItem = json_decode($rsgetItem);                       
	                    
	                    //================================menentukan item=========================================//
	                    foreach ($field_data['detail'] as $listdtl){
		                    foreach ($arrgetItem->data as $listgi) {
		                        if ( ($listdtl['product_id'] == $listgi->id) ) {
                                    
                                    	$detail_cart[] = [
			                                'product_id'          => $listgi->id,
									        'bundling_qty'        => $listdtl["bundling_qty"],
									        'qty'                 => $listdtl["qty"],
									        'price'               => $listdtl["price"],
									        'total_price'         => 0,
									        'campaign_id'         => $listdtl["campaign_id"],
									        'discount_percent' 	  => $listdtl["discount_percent"],
									        'case_discount' 	  => $listdtl["case_discount"], 
									        'purchase_note_item'  => $listdtl["purchase_note_item"],
									        'product_type' 		  => $listgi->product_type,
									        'product_name' 		  => $listgi->name,
									        'Balance' 		      => $listgi->Balance,
								        ];       
		                      	}else if ( ($listdtl['product_id'] == $listgi->parent_id) ) {
                                    
                                    	$detail_cart[] = [
			                                'product_id'          => $listgi->id,
									        'bundling_qty'        => $listdtl["bundling_qty"],
									        'qty'                 => $listdtl["qty"],
									        'price'               => $listgi->price,
									        'total_price'         => 0,
									        'campaign_id'         => $listdtl["campaign_id"],
									        'discount_percent' 	  => $listdtl["discount_percent"],
									        'case_discount' 	  => $listdtl["case_discount"], 
									        'purchase_note_item'  => $listdtl["purchase_note_item"],
									        'product_type' 		  => $listgi->product_type,
									        'product_name' 		  => $listgi->name,
									        'Balance' 		      => $listgi->Balance,
								        ];       
		                      	}
		                    } 
		                }
                    //=====================================================================================// 
                  
                    $field_data['detail'] = $detail_cart;

                    // $message = [$field_data['detail']];            

		            if ($is_valid == true) {
	            	        $rs = $this->cekStockFirst_post($field_data,$warehouse_id,$payment_method_id);
					        $rsCekStock = json_decode($rs);
							            
							if ($rsCekStock->status == false){					          
					            	$status = false;
				                  
				                  foreach ($rsCekStock->data as $arr) {
				                	$amessage = $amessage.', '.$arr->message;
				                  }
				                    $message = 'This Failed, '.$rsCekStock->message_campaign.', '.$amessage;
				                	$data = $rsCekStock->data;

							}else if ($rsCekStock->status == true){
							
									$query00 = "SELECT opo.purchase_date 
									                       FROM outlet_purchase_order opo
									                       WHERE opo.id = '".$id."'";
				                 	$rs00 = $this->m_model->execSQL($query00)->row();

				                 	$purchase_date = $rs00->purchase_date;

								if (empty($rs00)) {
								            	
			            		        $status = false;
					            		$message = 'Mohon maaf nomor id transaksi tidak ada / salah'; 
					            		$data = [];


								}else if (!empty($rs00)){

										$query0 = "SELECT u.id 
											           FROM user u 
										               where u.id = '".$user_id."'";
					                 	$rs0 = $this->m_model->execSQL($query0)->row();

									if (empty($rs0)) {
									            	
				            		        $status = false;
						            		$message = 'Mohon maaf tidak dapat input data, id user anda tidak terdaftar'; 
						            		$data = [];


									}else if (!empty($rs0)){

						                //$query0000 = "SELECT * FROM payment_method where id='".$payment_method_id."'";
		                                //$rs0000 = $this->m_model->execSQL($query0000)->row();

		                                //    foreach ($field_data['detail'] as $list) {
		                                //        	if (!empty($list['campaign_id']) != 0){
		                                //        		 $is_campaign = true;
		                                //        		 break;
		                                //        	}else{
		                                //                 $is_campaign = false; 
		                                //        	}
		                                //        }

										//if ($rs0000->payment_method != 'TRANSFER' and ($is_campaign == true or !empty($campaign_id_voucher) != 0) ) {

		                                //            $status = false;
								        //    		$message = 'Mohon Maaf Promo Hanya Berlaku Pada Pembayaran Transfer Saja...'; 
								        //    		$data = [];
			                            
			                            //}else{

											if ((date('H:i') >= start_time_po()) and (date('H:i') <= end_time_po()))  {

										            $query00 = "SELECT ifnull(opol.pending_act,0) as pending_act, ifnull(opoa.prof_of_payment,0) as prof_of_payment 
										                        FROM outlet_purchase_order_log opol
										                        LEFT JOIN outlet_purchase_order_attachment opoa on opol.id=opoa.id_po
															     where opol.id = '".$id."'";   
													
													$rs00 = $this->m_model->execSQL($query00)->row();

											    if ($rs00->pending_act != 0 && $rs00->prof_of_payment != 0) {
				                                
				                                    $status = false;
								            		$message ='This Failed, PO sudah di proses tidak dapat di edit';
								            		$data = [];
											    
											    }else{	   
                                                            //==========================update stok=========================================//
											    	        $queryt = "SELECT *
											                           FROM outlet_purchase_order_item
											                           WHERE po_id = '".$id."'";
														    $rst = $this->m_model->execSQL($queryt)->result_array();
														          
														        foreach ($rst as $list) {
                                                               	    
                                                               	    $q1 = "SELECT * FROM warehouse_product_stock
												                           WHERE ItemCode = '".$list['product_id']."' and Warehouse = '".$warehouse_id."'";
												                    $listcs = $this->m_model->execSQL($q1)->row();

                                                               	    $updateStock = ($listcs->Balance + $list['qty']);
                                                                    $Balance_last_in = date('Y-m-d H:i:s'); 

                                                                    $queryopsd = "DELETE FROM warehouse_product_stock
                                                                                   WHERE ItemCode = '".$list['product_id']."' and Warehouse = '".$warehouse_id."'";      
											                        $this->m_model->execSQL($queryopsd);

                                                                    $queryops = "INSERT INTO warehouse_product_stock
											                              (ItemCode, ItemName, Warehouse, Balance, Balance_last_in) VALUES
											                              ('".$list['product_id']."', '', '".$warehouse_id."', '".$updateStock."', '".$Balance_last_in."')";   
											                        $this->m_model->execSQL($queryops);
                                                                
                                                                } 	
                                                            //=======================update stock===========================//

													            
												            $query1 = "DELETE FROM outlet_purchase_order_item   
												                       WHERE `index` in (SELECT `index` FROM outlet_purchase_order_item WHERE po_id = '".$id."')";   
												            $this->m_model->execSQL($query1);

			                                                //==========================detail===================================//
												          	if (!empty($field_data['detail'])){ 
													            foreach ($field_data['detail'] as $list) {
													            	
													            	$product_id = $list['product_id'];
													            	$qty = $list['qty'];
													            	$price = $list['price'];
													            	$campaign_id 	  = $list['campaign_id'];
																	$discount_percent = $list['discount_percent'];
																	$case_discount    = $list['case_discount'];
													            	$purchase_note_item = $this->db->escape_str($list['purchase_note_item']);
			                                                        
			                                                        if (!empty($list['bundling_qty'])){
			                                                          $bundling_qty = $list['bundling_qty'];
			                                                        }else{
			                                                          $bundling_qty = 0;	
			                                                        } 

													            	if ($case_discount == 'bundling' and $bundling_qty > 0) {
			                                                          $total_price = ($bundling_qty * $price);
			                                                        }else if ($case_discount != 'bundling') {
			                                                          $total_price = ($qty * $price);
			                                                        }else{
			                                                          $total_price = $list['total_price'];	
			                                                        }

			                                                        $payment_amount +=  $total_price;

																	//=============================================================//
																	$query3 = "SELECT * FROM product where id='".$product_id."'";   
												            		$rs3 = $this->m_model->execSQL($query3)->row();

												            		$product_type = $rs3->product_type;

												           			$qty_conv_cup = ($qty * $rs3->qty_conv_cup);
												                    $qty_conv_biang = ($qty * $rs3->qty_conv_biang);
												                    $qty_conv_bubuk = ($qty * $rs3->qty_conv_bubuk);
												                    $qty_conv_makanan = ($qty * $rs3->qty_conv_makanan);
												                    //=============================================================//

													            	$query4 = "INSERT INTO outlet_purchase_order_item 
											                                   (po_id, purchase_date, outlet_id, doctype, basestock, product_id, bundling_qty, qty, qty_conv_cup, qty_conv_biang, qty_conv_bubuk, qty_conv_makanan, price, total_price, purchase_note_item) VALUES
											                                   ('".$id."', '".$purchase_date."', '".$outlet_id."', '".$doctype."', '".$basestock."', '".$product_id."', '".$bundling_qty."', '".$qty."', '".$qty_conv_cup."', '".$qty_conv_biang."', '".$qty_conv_bubuk."', '".$qty_conv_makanan."', '".$price."', 
											                                    '".$total_price."', '".$purchase_note_item."')";   
												                    $this->m_model->execSQL($query4);

												                    //=======================update stock===========================//
													                foreach ($rsCekStock->data as $listcs) {
                                                                       if ($list['product_id'] == $listcs->product_id) {
                                                                       	     
                                                                       	    $updateStock = ($listcs->Balance - $qty);
                                                                            $Balance_last_in = date('Y-m-d H:i:s'); 

	                                                                        $queryopsd = "DELETE FROM warehouse_product_stock
	                                                                                       WHERE ItemCode = '".$listcs->product_id."' and Warehouse = '".$warehouse_id."'";      
													                        $this->m_model->execSQL($queryopsd);

	                                                                        $queryops = "INSERT INTO warehouse_product_stock
													                              (ItemCode, ItemName, Warehouse, Balance, Balance_last_in) VALUES
													                              ('".$listcs->product_id."', '".$listcs->product_name."', '".$warehouse_id."', '".$updateStock."', '".$Balance_last_in."')";   
													                        $this->m_model->execSQL($queryops);
                                                                       } 	
																	}
                                                                    //=======================update stock===========================//
													            
													            }
												           	}
			                                                //==========================detail===================================//

															$query5 = "SELECT opo.id, opo.warehouse_id, m.tax_percent FROM outlet_purchase_order opo
												                       LEFT JOIN outlet o on opo.outlet_id=o.id
												                       LEFT JOIN mitra m on o.id_mitra=m.id
												                       WHERE opo.id = '".$id."'";   
												            $rs5 = $this->m_model->execSQL($query5)->row();

												            $tax_percent = $rs5->tax_percent;

												            if ($case_discount_voucher == 'voucher'){
						                                    	 $discount_amount = ($payment_amount * $discount_percent_voucher) / 100; 
						                                  	}else{
						                                  		 $discount_amount = 0;
						                                  	} 
						                                    
						                                    $tax_amount = ($payment_amount * $tax_percent) / 100;
												            $payment_amount_plus_tax = (($payment_amount + $tax_amount) - $discount_amount) + $shipping_amount; 

												            $query6 = "UPDATE outlet_purchase_order SET 
												                      doctype='".$doctype."', basestock='".$basestock."', 
												                      outlet_id='".$outlet_id."', id_user='".$user_id."', payment_method_id='".$payment_method_id."', 
												                      purchase_date_edit='".$purchase_date_edit."',
												                      warehouse_id='".$warehouse_id."',
												                      campaign_id='".$campaign_id_voucher."',
												                      discount_percent='".$discount_percent_voucher."',
												                      case_discount='".$case_discount_voucher."', 
												                      purchase_note='".$purchase_note."',
												                      shipping_amount='".$shipping_amount."',  
												                      payment_amount='".$payment_amount."', 
												                      reminder_id='".$reminder_id."',
												                      tax_percent='".$tax_percent."', tax_amount='".$tax_amount."', discount_amount='".$discount_amount."', 
												                      payment_amount_plus_tax='".$payment_amount_plus_tax."'
												                      WHERE id='".$id."'";   
												            $this->m_model->execSQL($query6);

												            $query7 = "UPDATE outlet_purchase_order_log SET 
												                        driver_category_id='".$driver_category_id."'
												                        WHERE id='".$id."'";   
												            $this->m_model->execSQL($query7);

													        //kirim pesan email ke gudang wilayah//    
							                                // disabled dulu mempengaruhi lemot 03-08-2025 //
							                                 // $st = $this->sendmail_po($id);
							                                //kirim pesan email ke gudang wilayah//
								                          
								                           //=======================INSERT LOG=================================// 
														    $queryLog1 = "SELECT concat(concat('PO Edit => | purchase_date: ',opo.purchase_date,' / purchase_invoice: ',opo.purchase_invoice,' / outlet_id: ',opo.outlet_id),' / campaign_id: ',ifnull(opo.campaign_id,0),' / case_discount: ',ifnull(opo.case_discount,''),' ',group_concat('product_id: ',ifnull(opoi.product_id,0),' / product_name: ',ifnull(p.name,0),' / qty: ',ifnull(opoi.qty,0),' / price: ',ifnull(opoi.price,0),' / total_price: ',ifnull(opoi.total_price,0),' / campaign_id: ',ifnull(opoi.campaign_id,0),' / case_discount: ',ifnull(opoi.case_discount,''))) as activity
												              from outlet_purchase_order opo
												               left join outlet_purchase_order_item opoi on opoi.po_id=opo.id
												               left join product p on opoi.product_id=p.id
												              where opo.id = '$id'";

													        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
													        $activity = $rs_activity->activity;

													        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
													                     ('".$user_id."', '".$id."', 'outlet_purchase_order', '".$purchase_date_edit."', '".$activity."')";
													                     $this->m_model->execSQL($queryLog2);
													       //=======================INSERT LOG=================================//

													        $status = true;
										            		$message ='Success Update Data'; 
										            		$data[] = [
										            			       'po_id' => $id
										            			      ];  	
			                                    }

							            	}else{
												$status = false;
							            		$message ='This Failed, Input PO must time in 07:00 - 15:00';
							            		$data = [];
							            	}   				            	
					            	    //}
					            	}		      
					            }
					        }    		  
	                }
		           	
            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE) {
            	$e = $this->db->error();
            	$result = [
					'status'	=> false,
					'message'	=> 'Error Database Silahkan Periksa Inputan Anda',
					'data'      => [],
				];

				$this->response($result, REST_Controller::HTTP_BAD_REQUEST);
                //if something went wrong, rollback everything
                $this->db->trans_rollback();
                return FALSE;
            } else {
                $result = [
					'status'	=> $status,
					'message'	=> $message,
					'data'      => $data,
				];
		        if ($status == false){
                 $this->response($result, REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                }else{
		         $this->response($result, REST_Controller::HTTP_OK);
		        }
                //if everything went right, commit the data to the database
                $this->db->trans_commit();
            }    

	}


    function sendmail_po($id)
    {
    	$query = "SELECT opo.id, o.id as outlet_id, o.outlet_address, opo.purchase_date, concat(u.first_name,'',u.lastname) as name_mitra, u.origin_address, 
    	          u.phone, u.email as email_mitra, ui.email as email_warehouse, ui.email2 as email_warehouse2,
    	          opo.purchase_invoice, opo.purchase_note, w.warehouse_name, w.warehouse_address, p.name as product_name, p.product_unit, p.product_type, opoi.purchase_note_item, 
    	          opoi.qty, opoi.qty_conv_cup, opoi.qty_conv_biang, opoi.qty_conv_bubuk, opoi.price, opoi.total_price, opoi.case_discount, opoi.discount_percent, opo.tax_percent, 
    	          opo.tax_amount, 
    	          opo.discount_percent as discount_percent_voucher, 
    	          opo.discount_amount, 
    	          opo.payment_amount, 
    	          opo.shipping_amount,
                  opo.payment_amount_plus_tax, pm.payment_method, 
                  case ifnull(pm.payment_method,0) 
                   when 1 then 'Proses COD'
                   else 'Menunggu Verifikasi Pembayaran'
                   end as payment_status

                 from outlet_purchase_order opo
                  join outlet_purchase_order_item opoi on opo.id=opoi.po_id
                  join product p on opoi.product_id=p.id
                  join outlet o on opo.outlet_id=o.id
                  join mitra m on o.id_mitra=m.id
                  join user u on m.id_user=u.id 
                  join payment_method pm on opo.payment_method_id=pm.id

                  join warehouse w on opo.warehouse_id=w.id
                  join user_internal ui on w.warehouse_manager_id=ui.id

                 where opo.id = '".$id."'";
    	
    	$rs = $this->m_model->execSQL($query)->result_array();
		
		if ($rs[0]['payment_method'] == 'COD') {
          	$body_views = 'v_invoice_po_cod_unpaid';
        }else {
          	$body_views = 'v_invoice_po_tf_unpaid';	
        }

		$data = [
			'destination'	 => $rs[0]['email_mitra'],
			'destination_cc' => $rs[0]['email_warehouse'],
			'destination_cc2' => $rs[0]['email_warehouse2'],
			'subject'		 => 'Purchase Order',
			'body'			 => $body_views,
			'data' 			 => $rs,
		];

		return Modules::run('helper/Send_mail/send_mail_invoice', $data);
    }

    
    function confirm_item_sended_post()
	{
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['po_id', 'user_id'];
            
            $po_id            = $field_data['po_id'];
            $user_id          = $field_data['user_id'];
            $po_received_date = date('Y-m-d H:i:s');
           

            $this->db->trans_begin(); 

					foreach ($field_name as $kf => $vf) {
						if (trim($field_data[$vf]) == '') {
						    $is_valid = false;

							$status	  = false;
							$field	  = $field_name[$kf];
							$message  = $field_name[$kf] . " Tidak Boleh Kosong";
							$data     = [];
						}
					}

		            if ($is_valid == true) {
	 				    	$query1 = "SELECT opol.* 
	 				    	            FROM outlet_purchase_order_log opol 
	 				    	            join outlet_purchase_order opo on opol.id=opo.id
	 				    	            JOIN payment_method pm on opo.payment_method_id=pm.id 
	 				    	            join outlet o on opo.outlet_id=o.id
	 				    	            join mitra m on o.id_mitra=m.id
	 				    	            join user u on 
                                         case
                                            when ifnull(u.parent_user_id,0) = 0 then m.id_user=u.id
                                            when ifnull(u.parent_user_id,0) != 0 then m.id_user=u.parent_user_id
	 				    	             end
                                        join user_role ur on u.role=ur.id
	 				    	            left join user_internal ui on opol.shipper_id=ui.id 
	 				    	            left join outlet_purchase_order_attachment opoa on opoa.id_po=opo.id
	 				    	            left join actor aopolf on opol.payment_verificator_id=aopolf.id
									 where 
                                      CASE 
                                        WHEN ui.dept = 18 THEN ifnull(opol.pending_act,0) = 2 and ifnull(aopolf.step,0) != 2
					                    WHEN ui.dept = 15 /*AND pm.payment_method = 'TRANSFER'*/ THEN ifnull(opol.pending_act,0) = 2 and ifnull(aopolf.step,0) != 2
					                    WHEN ui.dept = 7  AND pm.payment_method = 'TRANSFER' THEN ifnull(opol.pending_act,0) = 4 and ifnull(aopolf.step,0) != 2
					                    WHEN ui.dept = 7  AND (pm.payment_method = 'COD' OR pm.payment_method = 'COD_TERM') /*AND ifnull(opoa.total_cash,0) > 0*/ THEN (ifnull(opol.pending_act,0) = 3 and ifnull(aopolf.step,0) != 2) or (ifnull(opol.pending_act,0) = 4 and ifnull(aopolf.step,0) != 2)
					                  END 
	 				    	           and opo.doctype='PO' and opol.id='".$po_id."' and 
									  CASE
                                            when ur.id=1 then u.id='".$user_id."'
                                            when ur.id=2 then u.id='".$user_id."'
									  END"; 
		                 	$rs1 = $this->m_model->execSQL($query1)->row();

			                if (empty($rs1)){
			                 		$status  = false;
			                 		$field	 = '';
					            	$message = 'Failed, periksa inputan anda, pastikan user id anda adalah owner/spv mitra';
					            	$data[]    = [
                                                  'po_id' => $po_id,
					            	             ];
			                
					        }else {    	             

						            $query2 = "UPDATE outlet_purchase_order_log SET pending_act = 5, po_received_date='".$po_received_date."', id_user_received='".$user_id."'
						            		   WHERE id='".$po_id."'";   
						            $this->m_model->execSQL($query2);
						            
						            //==========================update stok=========================================//
							          $query0 = "SELECT opoi.outlet_id, opoi.product_id,            
							                                      case when opoi.qty_conv_cup > 0 then opoi.qty_conv_cup 
							                                       when opoi.qty_conv_bubuk > 0 then opoi.qty_conv_bubuk
							                                       when opoi.qty_conv_biang > 0 then opoi.qty_conv_biang
							                                       when opoi.qty_conv_makanan > 0 then opoi.qty_conv_makanan
							                                       else 0 end as Qty
							                    FROM outlet_purchase_order_item opoi 
							                      WHERE opoi.po_id='$po_id'";
							          $rs = $this->m_model->execSQL($query0)->result_array();
							          
							          foreach ($rs as $list) {
							              
							            $q1 = "SELECT * FROM outlet_product_stock
							                    WHERE ItemCode = '".$list['product_id']."' and Outlet = '".$list['outlet_id']."'";
							            $listcs = $this->m_model->execSQL($q1)->row();

							            $updateStock = ($listcs->Balance + $list['Qty']);
							            $Balance_last_in = date('Y-m-d H:i:s');

							            $queryopsd = "DELETE FROM outlet_product_stock
							                           WHERE ItemCode = '".$list['product_id']."' and Outlet = '".$list['outlet_id']."'";      
							            $this->m_model->execSQL($queryopsd);

							            $queryops = "INSERT INTO outlet_product_stock 
							                  (ItemCode, ItemName, Outlet, Balance, Balance_last_in) VALUES
							                  ('".$list['product_id']."', '', '".$list['outlet_id']."', '".$updateStock."', '".$Balance_last_in."')";
							            $this->m_model->execSQL($queryops);      
							          
							          } 
							        //==========================update stok=========================================//


									//=======================INSERT LOG=================================// 
								    $queryLog1 = "SELECT concat(concat('PO TERIMA BARANG => | purchase_date: ',opo.purchase_date,' / purchase_invoice: ',opo.purchase_invoice,' / outlet_id: ',opo.outlet_id),' / campaign_id: ',ifnull(opo.campaign_id,0),' / case_discount: ',ifnull(opo.case_discount,''),' ',group_concat('product_id: ',ifnull(opoi.product_id,0),' / product_name: ',ifnull(p.name,0),' / qty: ',ifnull(opoi.qty,0),' / price: ',ifnull(opoi.price,0),' / total_price: ',ifnull(opoi.total_price,0),' / campaign_id: ',ifnull(opoi.campaign_id,0),' / case_discount: ',ifnull(opoi.case_discount,''))) as activity
						              from outlet_purchase_order opo
						               left join outlet_purchase_order_item opoi on opoi.po_id=opo.id
						               left join product p on opoi.product_id=p.id
						              where opo.id = '$po_id'";

							        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
							        $activity = $rs_activity->activity;

							        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
							                     ('".$user_id."', '".$po_id."', 'outlet_purchase_order', '".$po_received_date."', '".$activity."')";
							                     $this->m_model->execSQL($queryLog2);
							       //=======================INSERT LOG=================================//

			          	    	    $status  = true;
				            		$field	 = '';
				            		$message ='Success Input Data';
				            		$data[]  = [
                                                 'po_id' => $po_id,
					            	           ];

			            	}	
          	    	}

            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE) {
            	$e = $this->db->error();
            	$result = [
					'status'	=> false,
					'field'	    => '',
					'message'	=> 'Error Database Silahkan Periksa Inputan Anda',
					'data'      => [],
				];

				$this->response($result, REST_Controller::HTTP_BAD_REQUEST);
                //if something went wrong, rollback everything
                $this->db->trans_rollback();
                return FALSE;
            } else {
                $result = [
					'status'	=> $status,
					'field'		=> $field,
					'message'	=> $message,
					'data'      => $data,
				];
		        if ($status == false){
                 $this->response($result, REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                }else{
		         $this->response($result, REST_Controller::HTTP_OK);
		        }
                //if everything went right, commit the data to the database
                $this->db->trans_commit();
            }    
	}

	function check_po_term_get()
	{     
		  $outlet_id = $this->input->get('outlet');

          $query = "SELECT count(*) as outstanding
					 FROM outlet_purchase_order opo
					    JOIN outlet_purchase_order_log opol on opol.id=opo.id
					    join payment_method pm on opo.payment_method_id=pm.id
					    left join actor aopolf on opol.payment_verificator_id=aopolf.id
					 where opo.doctype = 'PO' AND opo.reff_id = 0 and 
					   ifnull(aopolf.step,0) = 0 AND pm.payment_method = 'COD_TERM' 
					   AND opo.outlet_id = '".$outlet_id."'";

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

}
