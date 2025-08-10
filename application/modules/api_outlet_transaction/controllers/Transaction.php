<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Transaction extends REST_Controller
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

    function getItem_get($outlet_id)
    {
      //ini untuk mengambil data array RAW
      $myurl = base_url().'/lookup/stock_cek/outlet?outlet='.$outlet_id.'&product=&product_category_id=&search=&shipment=';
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

    function cekStockFirst_post($field_data)
    {
      //ini untuk mengambil data array RAW
      $myurl = base_url().'lookup/stock_cek/outlet/so';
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
      // curl_setopt($ch, CURLOPT_TIMEOUT, 30);

      $result = curl_exec($ch);
      curl_close($ch);

      return ($result);
    }

    function findSO_get($id)
    {

      $myurl = base_url().'transaction/find?case=so&id='.$id.'';
      $bearer_token = $this->input->get_request_header('Authorization');
      //$body = json_encode($field_data);
      
      $ch = curl_init();
      curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: '.$bearer_token,
        'accept: application/json',
        'content-type: application/json',
      ));
      curl_setopt($ch, CURLOPT_URL, $myurl);
      curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      //curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
      // curl_setopt($ch, CURLOPT_TIMEOUT, 30);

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
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['row_unix', 'cash_register_id', 'outlet_id', 'payment_method_id', 'user_id', 'shipment', /*'tax_amount_online', 'fee_courier_online',
    	                   'payment_amount',*/ 'user_payment_amount', 'detail']; /*campaign_id opsional dulu*/
           
            $this->db->trans_begin(); 

                    $row_unix         = $field_data['row_unix'];
			     	$cash_register_id = $field_data['cash_register_id'];
			     	$outlet_id 		  = $field_data['outlet_id'];
                    $payment_method_id= $field_data['payment_method_id'];
                    $user_id          = $field_data['user_id'];
					$campaign_id_voucher      = $field_data['campaign_id'];
					$discount_percent_voucher = $field_data['discount_percent'];
					$case_discount_voucher    = $field_data['case_discount'];
					$transaction_date = date('Y-m-d H:i:s'); //ubahformatTgl(date($field_data['transaction_date'])); //.' '.date('H:i:s');
					$shipment		  = $field_data['shipment'];
					$tax_amount_online= $field_data['tax_amount_online'];
					$fee_courier_online= $field_data['fee_courier_online'];
					// $payment_amount   = $field_data['payment_amount'];
					$payment_amount   = 0;
					$user_payment_amount   = $field_data['user_payment_amount'];
					$transaction_note = $field_data['transaction_note'];
                    
                    $length_unix = (int)(strlen($row_unix));
					$ver_app = (int)(substr($row_unix, (strlen($row_unix)-3), 3));

					foreach ($field_name as $kf => $vf) {
					 	if (empty($field_data[$vf])) {
						    $is_valid = false;

							$status	  = false;
							$field	  = $field_name[$kf];
							$message  = $field_name[$kf] . " Tidak Boleh Kosong";
							$data     = [];
						}
					}
                 
					if ($length_unix == 16) {
						if ($ver_app >= 139) {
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
							$message  = " app ver ".$ver_app.", Mohon Update Aplikasi Terbaru ver ".($ver_app + 1)." atau versi diatasnya";
							$data     = [];
	                    }
                    }else{
                            $is_valid = false;
							
							$status	  = false;
							$field	  = '';
							$message  = " app ver Anda masih lama, Mohon Update Aplikasi Terbaru";
							$data     = [];	
                    }   

                    //================================Merubah Array Detail include cup or bowl=========================================//
		                $rsgetItem = $this->getItem_get($outlet_id);
		                $arrgetItem = json_decode($rsgetItem);                       
	                    
	                    //================================menentukan item=========================================//
	                    foreach ($field_data['detail'] as $listdtl){
		                    foreach ($arrgetItem->data as $listgi) {
		                        if ( ($listgi->product_type == 'bubuk' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'biang teh' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'mie' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'makanan' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'etc' && $listdtl['product_id'] == $listgi->id) ) {
                                    
                                    	$detail_cart[] = [
			                                'product_id'          => $listdtl["product_id"],
									        'bundling_qty'        => $listdtl["bundling_qty"],
									        'qty'                 => $listdtl["qty"],
									        'price'               => $listdtl["price"],
									        'total_price'         => $listdtl["total_price"],
									        'campaign_id'         => $listdtl["campaign_id"],
									        'discount_percent' 	  => $listdtl["discount_percent"],
									        'case_discount' 	  => $listdtl["case_discount"], 
									        'note_item'	 		  => $listdtl["note_item"],
									        'product_type' 		  => $listgi->product_type,
									        'product_name' 		  => $listgi->name,
									        'Balance' 		      => $listgi->Balance,
								        ];       
		                      	}

		                      	if ( ($listgi->product_type == 'bubuk' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'biang teh' && $listdtl['product_id'] == $listgi->id) ) {
		                                $sum_qty_bubuk_biang += $listdtl["qty"];   
		                      	}

		                      	if ( ($listgi->product_type == 'mie' && $listdtl['product_id'] == $listgi->id) ) {
		                                $sum_qty_mie += $listdtl["qty"];   
		                      	}
		                    } 
		                }

	                    if ($sum_qty_bubuk_biang == null){
	                    	$sum_qty_bubuk_biang = 0;
	                    }
	                    if ($sum_qty_mie == null){
	                    	$sum_qty_mie = 0;
	                    } 
		                //==============================menentukan item=========================================//

		                    //================================menentukan cup=========================================//
		                    if ($sum_qty_bubuk_biang > 0){
			                    foreach ($arrgetItem->data as $listgi) {
	                                if ( ($listgi->product_type == 'cup') ) {
						                if ($listgi->Balance >= $sum_qty_bubuk_biang){
					                	  	$detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_bubuk_biang,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];       
					                     break;
					                    }else if ( ($listgi->Balance < $sum_qty_bubuk_biang) and ($listgi->Balance > 0) ){
					                        $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $listgi->Balance,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];
                                            
                                             $sum_qty_bubuk_biang = ($sum_qty_bubuk_biang - $listgi->Balance);

									    }else if ( ($listgi->Balance > $sum_qty_bubuk_biang) and ($listgi->Balance > 0) ){
					                         $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_bubuk_biang,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];    
					                    }
					                }
					            }
	                            foreach ($detail_cart as $listdc) {
	                              if ($listdc['product_type'] == 'cup') {
	                              	$sum_qty_cup += $listdc['qty'];
	                              }
	                            }
                            }
				            //================================menentukan cup=========================================//

				            //================================menentukan bowl=========================================//
		                    if ($sum_qty_mie > 0){
			                    foreach ($arrgetItem->data as $listgi) {
	                                if ( ($listgi->product_type == 'bowl') ) {
						                if ($listgi->Balance >= $sum_qty_mie){
					                	  	 $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_mie,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];       
					                     break;
					                    }else if ( ($listgi->Balance < $sum_qty_mie) and ($listgi->Balance > 0) ){
					                        $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $listgi->Balance,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];
                                            
                                             $sum_qty_mie = ($sum_qty_mie - $listgi->Balance);

									    }else if ( ($listgi->Balance > $sum_qty_mie) and ($listgi->Balance > 0) ){
					                         $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_mie,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];    
					                    }
					                }
					            }
					            
					            foreach ($detail_cart as $listdc) {
	                              if ($listdc['product_type'] == 'bowl') {
	                              	$sum_qty_bowl += $listdc['qty'];
	                              }
	                            }
                        	}
				            //================================menentukan bowl=========================================//
                      
                      	if ($sum_qty_cup == null){
	                    	$sum_qty_cup = 0;
	                    }
	                    if ($sum_qty_bowl == null){
	                    	$sum_qty_bowl = 0;
	                    } 
				    //================================Merubah Array Detail include cup or bowl=========================================//            

                    //=====================================================================================//
                    if ($sum_qty_bubuk_biang > $sum_qty_cup){
                     	$is_valid2 = false;
								
						$status	  = false;
						$field	  = '';
						$message  = "Sisa Cup Tidak Cukup";
						$data     = [];	
                    }else if ($sum_qty_mie > $sum_qty_bowl){
                     	$is_valid2 = false;
								
						$status	  = false;
						$field	  = '';
						$message  = "Sisa Bowl Tidak Cukup";
						$data     = [];
					}else{
					    $is_valid2 = true;	
					}	
                    //=====================================================================================// 
                  
                    $field_data['detail'] = $detail_cart;

                    // $message = [$field_data['detail'], $sum_qty_bubuk_biang, $sum_qty_mie, $sum_qty_cup, $sum_qty_bowl, $message, $is_valid2];

		            if ($is_valid == true and $is_valid2 == true) {
		                $rs = $this->cekStockFirst_post($field_data);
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

										$query00 = "SELECT tto.* 
										           FROM tenant_transaction_order tto 
										           LEFT JOIN cash_reg cr on tto.cash_register_id = cr.id
			                                       LEFT JOIN user u on cr.close_by=u.id
			                                       LEFT JOIN outlet o on cr.outlet_id=o.id
							                       LEFT JOIN mitra m on o.id_mitra=m.id
									               where tto.row_unix = '".$row_unix."' and cr.id = '".$cash_register_id."' 
									                             and cr.outlet_id='".$outlet_id."' 
									                             and tto.payment_method='".$payment_method_id."' 
									                             and tto.id = (SELECT max(id) as id FROM tenant_transaction_order WHERE is_refound=0)"; 
					                 	$rs00 = $this->m_model->execSQL($query00)->row();

									if (!empty($rs00)) {
								            	
					            		        $status = false;
							            		$message = 'Data Sudah Pernah Diinputkan Sebelumnya Pada Outlet ID='.$outlet_id; 
							            		$data = [];

						            }else if (empty($rs00)){		 
											
													$query0 = "SELECT cr.*, m.tax_percent, u.first_name FROM cash_reg cr
						                                       LEFT JOIN user u on cr.close_by=u.id
						                                       LEFT JOIN outlet o on cr.outlet_id=o.id
										                       LEFT JOIN mitra m on o.id_mitra=m.id
												               where cr.id = '".$cash_register_id."' and cr.outlet_id='".$outlet_id."'"; 
								                 	$rs0 = $this->m_model->execSQL($query0)->row();

								            	if (empty($rs0)) {
								            	
								            		        $status = false;
										            		$message = 'Cash Register Tidak Ditemukan Pada Outlet ID='.$outlet_id; 
										            		$data = [];
						                        
						                        }else if ($rs0->close_by != null) { 
								            	
								            		        $status = false;
										            		$message = 'Cash Register '.$rs0->id.' Sudah ter Close Pada User id ' .$rs0->close_by.', Nama '.$rs0->first_name; 
										            		$data = [];

									            }else if ($rs0->close_by == null) { 
                                                        //===============Hapus transaksi mulai dari 4 bulan terakhir tiap 4 bulannya bukan dihitung hari ini======//
                                                            $q1b = "DELETE FROM tenant_transaction_order_clonning
										                                WHERE `id` in (select `id` from tenant_transaction_order_clonning 
		                                                                       WHERE (YEAR(transaction_date) < YEAR(DATE_SUB(CURDATE(), INTERVAL 4 MONTH)))
																			      OR (
																					YEAR(transaction_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL 4 MONTH))
																					AND MONTH(transaction_date) <= MONTH(DATE_SUB(CURDATE(), INTERVAL 4 MONTH))
																				  ))";   
										                    $this->m_model->execSQL($q1b);

                                                            $q2b = "DELETE FROM tenant_transaction_item_clonning
										                                WHERE `index` in (select `index` from tenant_transaction_item_clonning 
	                                                                           WHERE (YEAR(transaction_date) < YEAR(DATE_SUB(CURDATE(), INTERVAL 4 MONTH)))
																			      OR (
																					YEAR(transaction_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL 4 MONTH))
																					AND MONTH(transaction_date) <= MONTH(DATE_SUB(CURDATE(), INTERVAL 4 MONTH))
																				  ))";   
										                    $this->m_model->execSQL($q2b);
                                                        //===============Hapus transaksi mulai dari 4 bulan terakhir tiap 4 bulannya bukan dihitung hari ini======//



												            $query1 = "INSERT INTO tenant_transaction_order 
												                     (row_unix, cash_register_id, outlet_id, payment_method, created_by, campaign_id, discount_percent, case_discount, transaction_date, shipment, tax_amount_online, fee_courier_online, user_payment_amount, transaction_note) VALUES
												                     ('".$row_unix."', '".$cash_register_id."', '".$outlet_id."', '".$payment_method_id."', '".$user_id."', '".$campaign_id_voucher."', '".$discount_percent_voucher."', '".$case_discount_voucher."', '".$transaction_date."',
												                       '".$shipment."', '".$tax_amount_online."', '".$fee_courier_online."', 
												                       '".$user_payment_amount."', '".$transaction_note."')";   
												            $this->m_model->execSQL($query1);

												            $query1b = "INSERT INTO tenant_transaction_order_clonning 
												                     (row_unix, cash_register_id, outlet_id, payment_method, created_by, campaign_id, discount_percent, case_discount, transaction_date, shipment, tax_amount_online, fee_courier_online, user_payment_amount, transaction_note) VALUES
												                     ('".$row_unix."', '".$cash_register_id."', '".$outlet_id."', '".$payment_method_id."', '".$user_id."', '".$campaign_id_voucher."', '".$discount_percent_voucher."', '".$case_discount_voucher."', '".$transaction_date."',
												                       '".$shipment."', '".$tax_amount_online."', '".$fee_courier_online."', 
												                       '".$user_payment_amount."', '".$transaction_note."')";   
												            $this->m_model->execSQL($query1b);

											           	    $query2 = "SELECT tto.id, cr.outlet_id, m.tax_percent FROM tenant_transaction_order tto
												                       LEFT JOIN cash_reg cr on tto.cash_register_id=cr.id
												                       LEFT JOIN outlet o on cr.outlet_id=o.id
												                       LEFT JOIN mitra m on o.id_mitra=m.id
												                       WHERE tto.id = (SELECT MAX(id) as id FROM tenant_transaction_order)";   
												            $rs2 = $this->m_model->execSQL($query2)->row();

												            $id = $rs2->id;
												            $outlet_id = $rs2->outlet_id;
												            $tax_percent = $rs2->tax_percent;												            
                                                            $logical_number_invoice =  $outlet_id.date('Ymd').$id; //'SO-'.$this->num2alpha($outlet_id).'-'.time();

                                                            //==========================detail===================================//
												          	if (!empty($field_data['detail'])){ 
													            foreach ($field_data['detail'] as $list) {
													            	
													            	$product_id = $list['product_id'];
													            	$qty = $list['qty'];
													            	$price = $list['price'];
													            	$campaign_id 	  = $list['campaign_id'];
																	$discount_percent = $list['discount_percent'];
																	$case_discount    = $list['case_discount'];
													            	$note_item = $list['note_item'];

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

													            	$query3 = "INSERT INTO tenant_transaction_item 
												                              (id, cash_register_id, transaction_date, payment_method, invoice_num, product_id, bundling_qty, quantity, price, total_price, campaign_id, discount_percent, case_discount, additional_note) VALUES
												                              ('".$id."', '".$cash_register_id."', '".$transaction_date."', '".$payment_method_id."', '".$logical_number_invoice."', '".$product_id."', '".$bundling_qty."', '".$qty."', '".$price."', '".$total_price."',  
												                               '".$campaign_id."', '".$discount_percent."', '".$case_discount."', '".$note_item."')";   
												                    $this->m_model->execSQL($query3);

												                    $query3b = "INSERT INTO tenant_transaction_item_clonning 
												                              (id, cash_register_id, transaction_date, payment_method, invoice_num, product_id, bundling_qty, quantity, price, total_price, campaign_id, discount_percent, case_discount, additional_note) VALUES
												                              ('".$id."', '".$cash_register_id."', '".$transaction_date."', '".$payment_method_id."', '".$logical_number_invoice."', '".$product_id."', '".$bundling_qty."', '".$qty."', '".$price."', '".$total_price."',  
												                               '".$campaign_id."', '".$discount_percent."', '".$case_discount."', '".$note_item."')";   
												                    $this->m_model->execSQL($query3b);
													                
                                                                    
                                                                    //=======================update stock===========================//
													                foreach ($rsCekStock->data as $listcs) {
                                                                       if ($list['product_id'] == $listcs->product_id) {
                                                                       	     
                                                                       	    $updateStock = ($listcs->Balance - $qty);
                                                                            $Balance_last_in = date('Y-m-d H:i:s'); 

	                                                                        $queryopsd = "DELETE FROM outlet_product_stock
	                                                                                       WHERE ItemCode = '".$listcs->product_id."' and Outlet = '".$outlet_id."'";      
													                        $this->m_model->execSQL($queryopsd);

	                                                                        $queryops = "INSERT INTO outlet_product_stock 
													                              (ItemCode, ItemName, Outlet, Balance, Balance_last_in) VALUES
													                              ('".$listcs->product_id."', '".$listcs->product_name."', '".$outlet_id."', '".$updateStock."', '".$Balance_last_in."')";   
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
												            $payment_amount_plus_tax = ($payment_amount + $tax_amount + $tax_amount_online + $fee_courier_online) - $discount_amount;    
												            

												            $query4 = "UPDATE tenant_transaction_order SET invoice_num='".$logical_number_invoice."',
						                                               tax_percent='".$tax_percent."', tax_amount='".$tax_amount."', discount_amount='".$discount_amount."',
						                                               payment_amount='".$payment_amount."', payment_amount_plus_tax='".$payment_amount_plus_tax."' 
												                       WHERE id='".$id."'";   
												            $this->m_model->execSQL($query4);

												            $query4b = "UPDATE tenant_transaction_order_clonning SET invoice_num='".$logical_number_invoice."',
						                                               tax_percent='".$tax_percent."', tax_amount='".$tax_amount."', discount_amount='".$discount_amount."',
						                                               payment_amount='".$payment_amount."', payment_amount_plus_tax='".$payment_amount_plus_tax."' 
												                       WHERE id='".$id."'";   
												            $this->m_model->execSQL($query4b);

									        			    $status = true;
										            		$message ='Success Input Data';
									            		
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
                $rsFindSO = $this->findSO_get($id);
			    $dataFindSO = json_decode($rsFindSO);

			    if ($status == false){
			     $result = [
					'status'	=> $status,
					'message'	=> $message,
					'data'      => $data,
				 ];	
                 $this->response($result, REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                }else{
                 $result = [
					'status'	=> $status,
					'message'	=> $message,
					'data'      => $dataFindSO->data,
				 ];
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
    	    $field_name = ['id', 'cash_register_id', 'outlet_id', 'payment_method_id', 'user_id', 'shipment', /*'tax_amount_online', 'fee_courier_online',
    	                   'payment_amount',*/ 'user_payment_amount', 'detail']; /*campaign_id opsional dulu*/
               
            $this->db->trans_begin(); 

                    $id               = $field_data['id'];
			     	$cash_register_id = $field_data['cash_register_id'];
			     	$outlet_id 		  = $field_data['outlet_id'];
                    $payment_method_id= $field_data['payment_method_id'];
                    $user_id          = $field_data['user_id'];
                    $campaign_id_voucher      = $field_data['campaign_id'];
					$discount_percent_voucher = $field_data['discount_percent'];
					$case_discount_voucher    = $field_data['case_discount'];
					$shipment		  = $field_data['shipment'];
					$tax_amount_online= $field_data['tax_amount_online'];
					$fee_courier_online= $field_data['fee_courier_online'];
					// $payment_amount   = $field_data['payment_amount'];
					$payment_amount   = 0;
					$user_payment_amount   = $field_data['user_payment_amount'];
					$transaction_note = $field_data['transaction_note'];

					foreach ($field_name as $kf => $vf) {
					 	if (empty($field_data[$vf])) {
						    $is_valid = false;

							$status	  = false;
							$field	  = $field_name[$kf];
							$message  = $field_name[$kf] . " Tidak Boleh Kosong";
							$data     = [];
						}
					}

                    //================================Merubah Array Detail include cup or bowl=========================================//
		                $rsgetItem = $this->getItem_get($outlet_id);
		                $arrgetItem = json_decode($rsgetItem);                       
	                    
	                    //================================menentukan item=========================================//
	                    foreach ($field_data['detail'] as $listdtl){
		                    foreach ($arrgetItem->data as $listgi) {
		                        if ( ($listgi->product_type == 'bubuk' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'biang teh' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'mie' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'makanan' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'etc' && $listdtl['product_id'] == $listgi->id) ) {
                                    
                                    	$detail_cart[] = [
			                                'product_id'          => $listdtl["product_id"],
									        'bundling_qty'        => $listdtl["bundling_qty"],
									        'qty'                 => $listdtl["qty"],
									        'price'               => $listdtl["price"],
									        'total_price'         => $listdtl["total_price"],
									        'campaign_id'         => $listdtl["campaign_id"],
									        'discount_percent' 	  => $listdtl["discount_percent"],
									        'case_discount' 	  => $listdtl["case_discount"], 
									        'note_item'	 		  => $listdtl["note_item"],
									        'product_type' 		  => $listgi->product_type,
									        'product_name' 		  => $listgi->name,
									        'Balance' 		      => $listgi->Balance,
								        ];       
		                      	}

		                      	if ( ($listgi->product_type == 'bubuk' && $listdtl['product_id'] == $listgi->id) || ($listgi->product_type == 'biang teh' && $listdtl['product_id'] == $listgi->id) ) {
		                                $sum_qty_bubuk_biang += $listdtl["qty"];   
		                      	}

		                      	if ( ($listgi->product_type == 'mie' && $listdtl['product_id'] == $listgi->id) ) {
		                                $sum_qty_mie += $listdtl["qty"];   
		                      	}
		                    } 
		                }

	                    if ($sum_qty_bubuk_biang == null){
	                    	$sum_qty_bubuk_biang = 0;
	                    }
	                    if ($sum_qty_mie == null){
	                    	$sum_qty_mie = 0;
	                    } 
		                //==============================menentukan item=========================================//

		                    //================================menentukan cup=========================================//
		                    if ($sum_qty_bubuk_biang > 0){
			                    foreach ($arrgetItem->data as $listgi) {
	                                if ( ($listgi->product_type == 'cup') ) {
						                if ($listgi->Balance >= $sum_qty_bubuk_biang){
					                	  	$detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_bubuk_biang,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];       
					                     break;
					                    }else if ( ($listgi->Balance < $sum_qty_bubuk_biang) and ($listgi->Balance > 0) ){
					                        $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $listgi->Balance,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];
                                            
                                             $sum_qty_bubuk_biang = ($sum_qty_bubuk_biang - $listgi->Balance);

									    }else if ( ($listgi->Balance > $sum_qty_bubuk_biang) and ($listgi->Balance > 0) ){
					                         $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_bubuk_biang,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];    
					                    }
					                }
					            }
	                            foreach ($detail_cart as $listdc) {
	                              if ($listdc['product_type'] == 'cup') {
	                              	$sum_qty_cup += $listdc['qty'];
	                              }
	                            }
                            }
				            //================================menentukan cup=========================================//

				            //================================menentukan bowl=========================================//
		                    if ($sum_qty_mie > 0){
			                    foreach ($arrgetItem->data as $listgi) {
	                                if ( ($listgi->product_type == 'bowl') ) {
						                if ($listgi->Balance >= $sum_qty_mie){
					                	  	 $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_mie,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];       
					                     break;
					                    }else if ( ($listgi->Balance < $sum_qty_mie) and ($listgi->Balance > 0) ){
					                        $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $listgi->Balance,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];
                                            
                                             $sum_qty_mie = ($sum_qty_mie - $listgi->Balance);

									    }else if ( ($listgi->Balance > $sum_qty_mie) and ($listgi->Balance > 0) ){
					                         $detail_cart[] = [
				                                'product_id'          => $listgi->id,
										        'bundling_qty'        => 0,
										        'qty'                 => $sum_qty_mie,
										        'price'               => 0,
										        'total_price'         => 0,
										        'campaign_id'         => 0,
										        'discount_percent' 	  => 0,
										        'case_discount' 	  => '', 
										        'note_item'	 		  => '',
										        'product_type' 		  => $listgi->product_type,
										        'product_name' 		  => $listgi->name,
										        'Balance' 		      => $listgi->Balance,
									        ];    
					                    }
					                }
					            }
					            
					            foreach ($detail_cart as $listdc) {
	                              if ($listdc['product_type'] == 'bowl') {
	                              	$sum_qty_bowl += $listdc['qty'];
	                              }
	                            }
                        	}
				            //================================menentukan bowl=========================================//
                      
                      	if ($sum_qty_cup == null){
	                    	$sum_qty_cup = 0;
	                    }
	                    if ($sum_qty_bowl == null){
	                    	$sum_qty_bowl = 0;
	                    } 
				    //================================Merubah Array Detail include cup or bowl=========================================//            

                    //=====================================================================================//
                    if ($sum_qty_bubuk_biang > $sum_qty_cup){
                     	$is_valid2 = false;
								
						$status	  = false;
						$field	  = '';
						$message  = "Sisa Cup Tidak Cukup";
						$data     = [];	
                    }else if ($sum_qty_mie > $sum_qty_bowl){
                     	$is_valid2 = false;
								
						$status	  = false;
						$field	  = '';
						$message  = "Sisa Bowl Tidak Cukup";
						$data     = [];
					}else{
					    $is_valid2 = true;	
					}	
                    //=====================================================================================// 
                  
                    $field_data['detail'] = $detail_cart;

                    // $message = [$field_data['detail'], $sum_qty_bubuk_biang, $sum_qty_mie, $sum_qty_cup, $sum_qty_bowl, $message, $is_valid2];

		            if ($is_valid == true and $is_valid2 == true) {
		                $rs = $this->cekStockFirst_post($field_data);
				        $rsCekStock = json_decode($rs);
							            
					        if ($rsCekStock->status == false){					          
				                 	$status = false;
				           
				                  foreach ($rsCekStock->data as $arr) {
				                	$amessage = $amessage.', '.$arr->message;
				                  }
				                    $message = 'This Failed, '.$rsCekStock->message_campaign.', '.$amessage;
				                	$data = $rsCekStock->data;

				         	}else if ($rsCekStock->status == true){

				       				$query000 = "SELECT tto.transaction_date FROM tenant_transaction_order tto
									                       LEFT JOIN cash_reg cr on tto.cash_register_id=cr.id
									                       LEFT JOIN outlet o on cr.outlet_id=o.id
									                       LEFT JOIN mitra m on o.id_mitra=m.id
									                       WHERE tto.id = $id";   
						            $rs000 = $this->m_model->execSQL($query000)->row();

						            $transaction_date = $rs000->transaction_date;

								if (empty($rs000)) {
								            	
			            		        $status = false;
					            		$message = 'Mohon maaf nomor id transaksi tidak ada / salah'; 
					            		$data = [];


								}else if (!empty($rs000)){

										$query00 = "SELECT u.id 
											           FROM user u 
										               where u.id = '".$user_id."'";
					                 	$rs00 = $this->m_model->execSQL($query00)->row();

									if (empty($rs00)) {
									            	
				            		        $status = false;
						            		$message = 'Mohon maaf tidak dapat input data, id user anda tidak terdaftar'; 
						            		$data = [];


									}else if (!empty($rs00)){

						            	    $query0 = "SELECT cr.*, m.tax_percent, u.first_name, tto.invoice_num 
						            	               FROM cash_reg cr
				                                       LEFT JOIN user u on cr.close_by=u.id
				                                       LEFT JOIN outlet o on cr.outlet_id=o.id
								                       LEFT JOIN mitra m on o.id_mitra=m.id
								                       JOIN tenant_transaction_order tto on tto.cash_register_id=cr.id
										               where cr.id = '".$cash_register_id."' and cr.outlet_id='".$outlet_id."' and
										                     tto.id = '".$id."' and tto.is_refound = 0 and cr.close_by is null"; 
										               //ketika sudah tutup casir maka sudah tidak bisa edit transaksi karena yang bisa edit hanya cas reg yang add data// 
										    $rs0 = $this->m_model->execSQL($query0)->row();
										    $logical_number_invoice = $rs0->invoice_num;                

						            	if (empty($rs0)) {
						            	
						            		        $status = false;
								            		$message = 'Cash Register Tidak Ditemukan Pada Outlet ID='.$outlet_id.', Pastikan ID Cash Register Sesuai Yang Add data, Serta Transaction  Tidak Pernah Di Refound'; 
								            		$data = [];
				                        
				                        }else if ($rs0->close_by != null) { 
						            	
						            		        $status = false;
								            		$message = 'Cash Register '.$rs0->id.' Sudah ter Close Pada User id ' .$rs0->close_by.', Nama '.$rs0->first_name; 
								            		$data = [];

							            }else if ($rs0->close_by == null) { 
								       				//==========================update stok=========================================//
											          $queryt = "SELECT *
											                      FROM tenant_transaction_item 
											                      WHERE id = '".$id."'";
											          $rst = $this->m_model->execSQL($queryt)->result_array();
											          
											          foreach ($rst as $list) {
											              
											            $q1 = "SELECT * FROM outlet_product_stock
											                    WHERE ItemCode = '".$list['product_id']."' and Outlet = '".$outlet_id."'";
											            $listcs = $this->m_model->execSQL($q1)->row();

											            $updateStock = ($listcs->Balance + $list['quantity']);
											            $Balance_last_in = date('Y-m-d H:i:s');

											            $queryopsd = "DELETE FROM outlet_product_stock
											                           WHERE ItemCode = '".$list['product_id']."' and Outlet = '".$outlet_id."'";      
											            $this->m_model->execSQL($queryopsd);

											            $queryops = "INSERT INTO outlet_product_stock 
											                  (ItemCode, ItemName, Outlet, Balance, Balance_last_in) VALUES
											                  ('".$list['product_id']."', '', '".$outlet_id."', '".$updateStock."', '".$Balance_last_in."')";
											            $$this->m_model->execSQL($queryops);      
											          
											          } 
											        //==========================update stok=========================================//

										            $query1 = "DELETE FROM tenant_transaction_item
										                       WHERE `index` in (SELECT `index` FROM tenant_transaction_item WHERE id = '".$id."')";   
										            $this->m_model->execSQL($query1);

										            $query1b = "DELETE FROM tenant_transaction_item_clonning
										                       WHERE `index` in (SELECT `index` FROM tenant_transaction_item_clonning WHERE id = '".$id."')";   
										            $this->m_model->execSQL($query1b);
	                                                
	                                                //==========================detail===================================//
										          	if (!empty($field_data['detail'])){ 
											            foreach ($field_data['detail'] as $list) {
											            	
											            	$product_id = $list['product_id'];
											            	$qty = $list['qty'];
											            	$price = $list['price'];
											            	$campaign_id 	  = $list['campaign_id'];
															$discount_percent = $list['discount_percent'];
															$case_discount    = $list['case_discount'];
											            	$note_item = $list['note_item'];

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

											            	$query2 = "INSERT INTO tenant_transaction_item 
										                              (id, cash_register_id, transaction_date, payment_method, invoice_num, product_id, bundling_qty, quantity, price, total_price, campaign_id, discount_percent, case_discount, additional_note) VALUES
										                              ('".$id."', '".$cash_register_id."', '".$transaction_date."', '".$payment_method_id."', '".$logical_number_invoice."', '".$product_id."', '".$bundling_qty."', 
										                               '".$qty."', '".$price."',  
										                               '".$total_price."', '".$campaign_id."', '".$discount_percent."', '".$case_discount."','".$note_item."')";  
										                    $this->m_model->execSQL($query2);

										                    $query2b = "INSERT INTO tenant_transaction_item_clonning 
										                              (id, cash_register_id, transaction_date, payment_method, invoice_num, product_id, bundling_qty, quantity, price, total_price, campaign_id, discount_percent, case_discount, additional_note) VALUES
										                              ('".$id."', '".$cash_register_id."', '".$transaction_date."', '".$payment_method_id."', '".$logical_number_invoice."', '".$product_id."', '".$bundling_qty."', 
										                               '".$qty."', '".$price."',  
										                               '".$total_price."', '".$campaign_id."', '".$discount_percent."', '".$case_discount."','".$note_item."')";  
										                    $this->m_model->execSQL($query2b);

	                                                        //=======================update stock===========================//
											                foreach ($rsCekStock->data as $listcs) {
                                                               if ($list['product_id'] == $listcs->product_id) {
                                                               	     
                                                               	    $updateStock = ($listcs->Balance - $qty);
                                                                    $Balance_last_in = date('Y-m-d H:i:s'); 

                                                                    $queryopsd = "DELETE FROM outlet_product_stock
                                                                                   WHERE ItemCode = '".$listcs->product_id."' and Outlet = '".$outlet_id."'";      
											                        $this->m_model->execSQL($queryopsd);

                                                                    $queryops = "INSERT INTO outlet_product_stock 
											                              (ItemCode, ItemName, Outlet, Balance, Balance_last_in) VALUES
											                              ('".$listcs->product_id."', '".$listcs->product_name."', '".$outlet_id."', '".$updateStock."', '".$Balance_last_in."')";   
											                        $this->m_model->execSQL($queryops);
                                                               } 	
															}
                                                            //=======================update stock===========================//
											            
											            }
										           	}
	                                                //==========================detail===================================//

												    $tax_percent = $rs0->tax_percent;

								                 	if ($rs0->case_discount_voucher == 'voucher'){
			                                    		 $discount_amount = ($payment_amount * $rs0->discount_percent_voucher) / 100; 
			                                  		}else{
			                                  			 $discount_amount = 0;
			                                  		}

									            	$tax_amount = ($payment_amount * $tax_percent) / 100;
									            	$payment_amount_plus_tax = ($payment_amount + $tax_amount + $tax_amount_online + $fee_courier_online) - $discount_amount; 

										            $query3 = "UPDATE tenant_transaction_order SET cash_register_id='".$cash_register_id."', outlet_id='".$outlet_id."',
										                       payment_method='".$payment_method_id."', 
										                       created_by='".$user_id."', 
										                       shipment='".$shipment."', tax_amount_online='".$tax_amount_online."',
										                       fee_courier_online='".$fee_courier_online."', payment_amount='".$payment_amount."', user_payment_amount='".$user_payment_amount."', 
										                       transaction_note='".$transaction_note."', tax_percent='".$tax_percent."', tax_amount='".$tax_amount."', 
										                       discount_amount='".$discount_amount."',  
										                       payment_amount_plus_tax='".$payment_amount_plus_tax."'
										                       WHERE id='".$id."'";   
										            $this->m_model->execSQL($query3);

										            $query3b = "UPDATE tenant_transaction_order_clonning SET cash_register_id='".$cash_register_id."', 
										                       outlet_id='".$outlet_id."',
										                       payment_method='".$payment_method_id."', 
										                       created_by='".$user_id."', 
										                       shipment='".$shipment."', tax_amount_online='".$tax_amount_online."',
										                       fee_courier_online='".$fee_courier_online."', payment_amount='".$payment_amount."', user_payment_amount='".$user_payment_amount."', 
										                       transaction_note='".$transaction_note."', tax_percent='".$tax_percent."', tax_amount='".$tax_amount."', 
										                       discount_amount='".$discount_amount."',  
										                       payment_amount_plus_tax='".$payment_amount_plus_tax."'
										                       WHERE id='".$id."'";   
										            $this->m_model->execSQL($query3b);
	                                                   

							        			    $status = true;
											        $message ='Success Update Data';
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
                $rsFindSO = $this->findSO_get($id);
			    $dataFindSO = json_decode($rsFindSO);

			    if ($status == false){
			     $result = [
					'status'	=> $status,
					'message'	=> $message,
					'data'      => $data,
				 ];	
                 $this->response($result, REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                }else{
                 $result = [
					'status'	=> $status,
					'message'	=> $message,
					'data'      => $dataFindSO->data,
				 ];
		         $this->response($result, REST_Controller::HTTP_OK);
		        }
                 //if everything went right, commit the data to the database
                 $this->db->trans_commit();
            }        

	}

	function refound_post()
	{

            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['id', 'cash_register_id', 'user_id', 'outlet_id', 'is_refound']; /*campaign_id opsional dulu*/
               
            $this->db->trans_begin(); 

                    $id               = $field_data['id'];
			     	$cash_register_id = $field_data['cash_register_id'];
			     	$user_id          = $field_data['user_id'];
			     	$outlet_id 		  = $field_data['outlet_id'];
					$is_refound       = $field_data['is_refound'];
					$refound_note     = $field_data['refound_note'];
					$refound_date     = date('Y-m-d H:i:s');

					foreach ($field_name as $kf => $vf) {
					 	if (empty($field_data[$vf])) {
						    $is_valid = false;

							$status	  = false;
							$field	  = $field_name[$kf];
							$message  = $field_name[$kf] . " Tidak Boleh Kosong";
							$data     = [];
						}
					}

		            if ($is_valid == true) {
							            
					            	    $query0 = "SELECT cr.*, m.tax_percent, u.first_name 
					            	               FROM cash_reg cr
			                                       LEFT JOIN user u on cr.close_by=u.id
			                                       LEFT JOIN outlet o on cr.outlet_id=o.id
							                       LEFT JOIN mitra m on o.id_mitra=m.id
							                       JOIN tenant_transaction_order tto on tto.cash_register_id=cr.id
									               where cr.id = '".$cash_register_id."' and cr.outlet_id='".$outlet_id."' and
									                     tto.id = '".$id."' and tto.is_refound = 0 and m.id_user = '".$user_id."' and cr.close_by is null"; 
									               //ketika sudah tutup casir maka sudah tidak bisa edit transaksi karena yang bisa edit hanya cas reg yang add data//      
					                 	$rs0 = $this->m_model->execSQL($query0)->row();


					            	if (empty($rs0)) {
					            	
					            		        $status = false;
							            		$message = 'Pastikan Yang Refund Adalah Owner Anda, dan transaksi yang di refund yang belum pernah tutup kasir'; 
							            		$data = [];
			                        
			                        }else if ($rs0->close_by != null) { 
					            	
					            		        $status = false;
							            		$message = 'Cash Register '.$rs0->id.' Sudah ter Close Pada User id ' .$rs0->close_by.', Nama '.$rs0->first_name; 
							            		$data = [];

						            }else if ($rs0->close_by == null) { 
                                                
                                                 //=======================update stock===========================//
                                                $query3  = "SELECT tti.product_id, tti.quantity as qty 
										    	               FROM tenant_transaction_item tti
												               where tti.id = '".$id."'";    
										        $rs3 = $this->m_model->execSQL($query3)->result_array();

									         	$field_data = [
										             'outlet_id' => $outlet_id,
										             'detail' => $rs3,
										        ];

										    	$rs4 = $this->cekStockFirst_post($field_data);
												$rsCekStock = json_decode($rs4);
                                        

                                                if (!empty($field_data['detail'])){ 
                                                	foreach ($field_data['detail'] as $list) { 
                                                         
                                                		 $qty = $list['qty'];

										                foreach ($rsCekStock->data as $listcs) {
		                                                   if ($list['product_id'] == $listcs->product_id) {
		                                                   	     
		                                                   	    $updateStock = ($listcs->Balance + $qty);
		                                                        $Balance_last_in = date('Y-m-d H:i:s'); 

		                                                        $queryopsd = "DELETE FROM outlet_product_stock
		                                                                       WHERE ItemCode = '".$listcs->product_id."' and Outlet = '".$outlet_id."'";      
										                        $this->m_model->execSQL($queryopsd);

		                                                        $queryops = "INSERT INTO outlet_product_stock 
										                              (ItemCode, ItemName, Outlet, Balance, Balance_last_in) VALUES
										                              ('".$listcs->product_id."', '".$listcs->product_name."', '".$outlet_id."', '".$updateStock."', '".$Balance_last_in."')";   
										                        $this->m_model->execSQL($queryops);
		                                                   } 	
														}
												
													}
                                                   
                                                    //=======================update is refund========================//
													$query1 = "UPDATE tenant_transaction_order SET is_refound='".$is_refound."', refound_user_id='".$user_id."', 
										                       refound_note='".$refound_note."', refound_date='".$refound_date."'
										                       WHERE id='".$id."'";   
										            $this->m_model->execSQL($query1);

										            $query2 = "UPDATE tenant_transaction_item SET is_refound='".$is_refound."', refound_note='".$refound_note."',
										                       refound_date='".$refound_date."' 
										                       WHERE id='".$id."'";   
										            $this->m_model->execSQL($query2);

										            $query1b = "UPDATE tenant_transaction_order_clonning SET is_refound='".$is_refound."', refound_user_id='".$user_id."', 
										                       refound_note='".$refound_note."', refound_date='".$refound_date."'
										                       WHERE id='".$id."'";   
										            $this->m_model->execSQL($query1b);

										            $query2b = "UPDATE tenant_transaction_item_clonning SET is_refound='".$is_refound."', refound_note='".$refound_note."',
										                       refound_date='".$refound_date."' 
										                       WHERE id='".$id."'";   
										            $this->m_model->execSQL($query2b);
										            //=======================update is refund========================//
												}
                                                //=======================update stock===========================//

						        			    $status = true;
							            		$message ='Success Refund Data';  
							            		$data[] = [
							            			        'so_id' => $id,
							            	              ];  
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

}
