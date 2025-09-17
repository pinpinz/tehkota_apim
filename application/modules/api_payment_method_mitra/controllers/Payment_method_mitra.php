<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Payment_method_mitra extends REST_Controller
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

	function add_post()
	{
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['payment_method', 'payment_name', 'id_outlet', 'id_user', 'is_active'];

            $payment_method   = $field_data['payment_method'];
            $payment_name     = $field_data['payment_name'];
    	    $account_number   = $field_data['account_number'];
    	    $id_outlet        = $field_data['id_outlet'];
    	    $id_user          = $field_data['id_user'];
    	    $is_active        = $field_data['is_active'];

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
	 				    	$query1 = "SELECT o.*
								        from outlet o
										join mitra m on o.id_mitra=m.id
								       where o.id = '".$id_outlet."' and m.id_user = '".$id_user."'"; 
		                 	$rs1 = $this->m_model->execSQL($query1)->row();

			                if (empty($rs1)){
			                 		$status  = false;
			                 		$field	 = '';
					            	$message = 'Perikasa inputan anda user id harus id owner mitra dan harus mempuyai outlet';
					            	$data    = [];
			                }else{
                                  
                                  $query1x = "SELECT * 
								        	  from payment_method_mitra
								              where payment_method = '".$payment_method."' and account_number = '".$account_number."' and id_outlet = '".$id_outlet."'"; 
				                  $rs1x = $this->m_model->execSQL($query1x)->row();

					                if (!empty($rs1x)){
					                 		$status  = false;
					                 		$field	 = '';
							            	$message = 'Data sebelumnya sudah ada';
							            	$data    = [];
                                    }else{

									            $query2 = "INSERT INTO payment_method_mitra (payment_method, payment_name, account_number, id_outlet, is_active) 
														   VALUES
									                      ('".$payment_method."', '".$payment_name."', '".$account_number."', '".$id_outlet."', '".$is_active."')";   
									            $this->m_model->execSQL($query2);
									            
									            $query3 = "SELECT * FROM payment_method_mitra
										                   WHERE id = (SELECT MAX(id) as id FROM payment_method_mitra)";   
										        $rs3 = $this->m_model->execSQL($query3)->row();
									        

                                                $timestamp = date('Y-m-d H:i:s');
									           //=======================INSERT LOG=================================// 
											    $queryLog1 = "SELECT concat('payment_method_mitra Add => | payment_method: ',payment_method,' / payment_name: ',payment_name,
											                 ' / id_outlet: ',id_outlet) as activity
												              from payment_method_mitra
												              where id = '$rs3->id'";

										        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
										        $activity = $rs_activity->activity;

										        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
										                     ('".$id_user."', '".$rs3->id."', 'payment_method_mitra', '".$timestamp."', '".$activity."')";
										                     $this->m_model->execSQL($queryLog2);
										       //=======================INSERT LOG=================================//

						          	    	    $status  = true;
							            		$field	 = '';
							            		$message ='Success Input Data';
							            		$data    = $rs3;
							        }    		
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

	function edit_post()
	{

			$is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['id', 'payment_method', 'payment_name', 'id_outlet', 'id_user', 'is_active'];

            $id   			  = $field_data['id'];
            $payment_method   = $field_data['payment_method'];
            $payment_name     = $field_data['payment_name'];
    	    $account_number   = $field_data['account_number'];
    	    $id_outlet        = $field_data['id_outlet'];
    	    $id_user          = $field_data['id_user'];
    	    $is_active        = $field_data['is_active'];


            $this->db->trans_begin(); 

					foreach ($field_name as $kf => $vf) {
						if (trim($field_data[$vf]) == '') {
						    $is_valid = false;

							$status	  = false;
							$field	  = $field_name[$kf];
							$message  = $field_name[$kf] . " Tidak Boleh Kosong";
							$data       = [];
						}
					}

		            if ($is_valid == true) {
	 				    	$query1 = "SELECT o.*
								        from outlet o
										join mitra m on o.id_mitra=m.id
								       where o.id = '".$id_outlet."' and m.id_user = '".$id_user."'"; 
		                 	$rs1 = $this->m_model->execSQL($query1)->row();

			                if (empty($rs1)){
			                 		$status  = false;
			                 		$field	 = '';
					            	$message = 'Perikasa inputan anda user id harus id owner mitra dan harus mempuyai outlet';
					            	$data    = [];
			                
			                }else{
				            
				            		$query2 = "UPDATE payment_method_mitra SET 
				            		           payment_method='".$payment_method."', payment_name='".$payment_name."', account_number='".$account_number."', id_outlet='".$id_outlet."',
				            		           is_active='".$is_active."'
						                       WHERE id='".$id."'";   
						            $this->m_model->execSQL($query2);
						            
						            $query3 = "SELECT * FROM payment_method_mitra
							                   WHERE id = '".$id."'";   
							        $rs3 = $this->m_model->execSQL($query3)->row();


                                    $timestamp = date('Y-m-d H:i:s');
						           //=======================INSERT LOG=================================// 
								    $queryLog1 = "SELECT concat('payment_method_mitra Edit => | payment_method: ',payment_method,' / payment_name: ',payment_name,
								                 ' / id_outlet: ',id_outlet) as activity
									              from payment_method_mitra
									              where id = '$id'";

							        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
							        $activity = $rs_activity->activity;

							        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
							                     ('".$id_user."', '".$id."', 'payment_method_mitra', '".$timestamp."', '".$activity."')";
							                     $this->m_model->execSQL($queryLog2);
							       //=======================INSERT LOG=================================//

					            	$status  = true;
				            		$field	 = '';
				            		$message ='Success Update Data';
				            		$data    = $rs3;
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

	
}
