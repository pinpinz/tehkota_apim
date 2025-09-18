<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Adjust_stock_out extends REST_Controller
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

	function add_adjust_stock_out_post()
	{
 
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['row_unix', 'outlet_id', 'user_id'];
           
            $this->db->trans_begin(); 

			      	$NumberTemp = 0;
			      	$NoTemp = 0;

			      	$Date = date('Y-m-d H:i:s');

			      	$row_unix = $field_data['row_unix'];
			      	$Warehouse = $field_data['outlet_id'];
			      	$Info = $field_data['info']; 
			      	$Notes = $field_data['notes'];
			      	$Void = 0;
			      	$DocType = 'DO';
			      	$BaseStock = -1;
 			       	$CreatedEmployeeID = $field_data['user_id']; 
			       	$CreatedDate = date('Y-m-d H:i:s');

			       	$Detail = $field_data['detail'];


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
		                $rs = $this->cekStockFirst_post($field_data);
				        $rsCekStock = json_decode($rs);
							            
				        if ($rsCekStock->status == false){					          
				                 	$status = false;
				                		$message ='This Failed, ada beberapa stock tidak mencukupi';
				                		$data = $rsCekStock->data;

				        }else if ($rsCekStock->status == true){

										$query0 = "SELECT id 
										            FROM user 
										            where role=1 AND id='".$CreatedEmployeeID."'";      
					                 	$rs0 = $this->m_model->execSQL($query0)->row();

					            	if (empty($rs0)) {
					            	
					            		        $status = false;
							            		$message = 'Pastikan Yang Melakukan Transaksi Adalah Owner Anda'; 
							            		$data = [];
							        }else{    	
							        	
								        	$query00 = "SELECT ia.* 
											             FROM titemadjustment ia
										                  where ia.row_unix = '".$row_unix."'
										                             and ia.ID = (SELECT max(ID) as ID FROM titemadjustment WHERE Doctype='".$DocType."' and Void=0)"; 
						                 	$rs00 = $this->m_model->execSQL($query00)->row();

										if (!empty($rs00)) {

													$status = false;
								            		$message = 'Data Sudah Pernah Diinputkan Dengan Token Yang Sama, Silahkan Cek Data'; 
								            		$data = [];

							            }else if (empty($rs00)){	
								           
									           /* untuk $PeriodID dg Parameter Date tanggal input bukan tanggal edit*/
									           /************************************************************/   
									            $sqlPR = "SELECT ID FROM mperiod WHERE StartDate <= '$Date' AND EndDate >= '$Date'";
									            $rsqlPR = $this->m_model->execSQL($sqlPR)->row();      
									      
									            $PeriodID = $rsqlPR->ID;
									           /**************************************************************/ 

									            $query1 = "INSERT INTO titemadjustment (row_unix, DocType, Number, No, PeriodID, Date, WarehouseID, Info, Notes, 
									                       Void, CreatedEmployeeID, CreatedDate) VALUES ('$row_unix', '$DocType', '$NumberTemp','$NoTemp', '$PeriodID', '$Date', 
									                        '$Warehouse', '$Info', '$Notes', 
									                        '$Void', '$CreatedEmployeeID', '$CreatedDate')";   
									            $this->m_model->execSQL($query1);
													       
										       /************************************************************/   
									            $query2 = "SELECT MAX(ID) As maxDOID FROM titemadjustment WHERE DocType='".$DocType."'";
									            $rs2 = $this->m_model->execSQL($query2)->row();      
									      
									            $maxDOID = $rs2->maxDOID;
									           /**************************************************************/			            

										       /* untuk $Number dan $Docno/No */
										       /************************************************************/ 
										            $sqlLC = "SELECT ifnull(max(No),0) as LastCount 
										                       FROM titemadjustment
										                         where PeriodID = '$PeriodID' and  DocType = '".$DocType."'";
										            $rsqlLC = $this->m_model->execSQL($sqlLC)->row();      
										       // PeriodID harus dinamis ngikuti Date Now dg parameter $PeriodID    
										            
										              $lastCount = $rsqlLC->LastCount;

										              if (empty($lastCount)){
										                  $DocNo = 1;
										              } else{
										                  $DocNo = ($lastCount + 1);             
										              }
										              
										                  $Thn  = date_format(date_create($Date),"ym");
										                  $Panjang =  strlen($DocNo) + strlen($Thn); 
										                  
										                  $Temp  = '';
										                  for ($i = 1; $i <= (8-$Panjang); $i++) {
										                     $Temp = $Temp . '0';
										                      }
										                   
										                  $Number = 'DO-TK-OT-'.$Thn.$Temp.$DocNo;
										       /************************************************************/  

									            $query3 = "UPDATE titemadjustment SET Number='$Number', No='$DocNo' WHERE ID='$maxDOID'";   
									            $this->m_model->execSQL($query3);

													          	if (!empty($field_data['detail'])){ 
														            foreach ($field_data['detail'] as $list) {

														            	$product_id = $list['product_id'];
														            	$qty = $list['qty'];
	                                                                    
	                                                                    $query4 = "INSERT INTO titemadjustmentdtl (DocID, Number, ItemID, Qty, QtyBase, DocType, No, PeriodID, Date,
	                                                                                WarehouseID, BaseStock, Void) VALUES
																	                  ('$maxDOID','$Number','$product_id','$qty','$qty', '$DocType', '$DocNo','$PeriodID', '$Date', '$WarehouseSrc', '$BaseStock', '$Void')";
													                    $this->m_model->execSQL($query4);
														                
															            //=======================update stock===========================//
														                foreach ($rsCekStock->data as $listcs) {
	                                                                       if ($list['product_id'] == $listcs->product_id) {
	                                                                       	     
	                                                                       	    $updateStock = ($listcs->Balance - $qty);
	                                                                            $Balance_last_in = date('Y-m-d H:i:s'); 

		                                                                        $queryopsd = "DELETE FROM outlet_product_stock
		                                                                                       WHERE ItemCode = '".$listcs->product_id."' and Outlet = '".$Warehouse."'";      
														                        $this->m_model->execSQL($queryopsd);

		                                                                        $queryops = "INSERT INTO outlet_product_stock 
														                              (ItemCode, ItemName, Outlet, Balance, Balance_last_in) VALUES
														                              ('".$listcs->product_id."', '".$listcs->product_name."', '".$Warehouse."', '".$updateStock."', '".$Balance_last_in."')";   
														                        $this->m_model->execSQL($queryops);
	                                                                       } 	
																		}
	                                                                    //=======================update stock===========================//

														            }
													           	}

												//=======================INSERT LOG=================================// 
											    $queryLog1 = "SELECT concat(concat('Adjust Stock Out Add => | date: ',ia.Date,' / Number: ',ia.Number,' / Doctype: ',ia.Doctype),' ',group_concat('product_id: ',ifnull(iadtl.ItemID,0),' / qty: ',ifnull(iadtl.Qty,0))) as activity
												              from titemadjustment ia
												               left join titemadjustmentdtl iadtl on ia.ID=iadtl.DocID
												              where ia.id = '$maxDOID'";

										        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
										        $activity = $rs_activity->activity;

										        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
										                     ('".$CreatedEmployeeID."', '".$maxDOID."', 'titemadjustment', '".$CreatedDate."', '".$activity."')";
										                     $this->m_model->execSQL($queryLog2);
										       //=======================INSERT LOG=================================//

						        			    $status = true;
							            		$message ='Success Input Data';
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


}
