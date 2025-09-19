<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Cash_reg extends REST_Controller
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

	function open_post()
	{
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['outlet_id', 'open_by'];

    	    $outlet_id        = $field_data['outlet_id'];
	        $open_by          = $field_data['open_by'];
			$start_date       = date('Y-m-d H:i:s'); 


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
	 				    	$query1 = "SELECT cr.*, u.first_name, u.lastname, o.outlet_address 
							           from cash_reg cr 
							            join user u on cr.open_by = u.id
							            join outlet o on cr.outlet_id = o.id
						                 where cr.outlet_id ='".$outlet_id."' AND
						                   ifnull(cr.close_by,0) = 0 AND
						                   ifnull(cr.end_date,0) = 0"; 
		                 	$rs1 = $this->m_model->execSQL($query1)->row();

			                if (!empty($rs1)){
			                 		$status  = false;
			                 		$field	 = '';
					            	$message = 'user '.$rs1->first_name.' '.$rs1->lastname.' masih open cashir pada outlet '.$rs1->outlet_address;
					            	$data[]    = [
                                                  'cash_reg_id' => $rs1->id,
                                                  'outlet_id' => $rs1->outlet_id,
					            	             ];
			                }else{

						            $query2 = "INSERT INTO cash_reg 
						                     (outlet_id, open_by, start_date) VALUES
						                     ('".$outlet_id."', '".$open_by."', '".$start_date."')";   
						            $this->m_model->execSQL($query2);
						            
						            $query3 = "SELECT * FROM cash_reg
							                   WHERE id = (SELECT MAX(id) as id FROM cash_reg)";   
							        $rs3 = $this->m_model->execSQL($query3)->row();
						        

						            //=======================INSERT LOG=================================// 
							        $queryLog1 = "SELECT CONCAT('BUKA KASIR => | outlet_id: ',ifnull(outlet_id,''),' / open_by: ',ifnull(open_by,''),
							                     ' / start_date: ',ifnull(start_date,''),
							                     ' / end_date: ',ifnull(end_date,''),
							                     ' / closing_note: ',ifnull(closing_note,'')) 
							                      as activity 
							                       from cash_reg
							                       where id = '$rs3->id'";
							        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
							        $activity = $rs_activity->activity;

							        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
							                     ('".$open_by."', '".$rs3->id."', 'cash_reg', '".$start_date."', '".$activity."')";
							                     $this->m_model->execSQL($queryLog2);
							        //=======================INSERT LOG=================================//

			          	    	    $status  = true;
				            		$field	 = '';
				            		$message ='Success Input Data';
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

	function close_post()
	{

			$is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['outlet_id', 'close_by'];

    	    $outlet_id      = $field_data['outlet_id'];
	        $close_by       = $field_data['close_by'];
            $closing_note   = $field_data['closing_note'];
			$end_date       = date('Y-m-d H:i:s'); 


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
	 				    	$query1 = "SELECT cr.*, u.first_name, u.lastname, o.outlet_address 
							           from cash_reg cr 
							           join user u on cr.open_by = u.id
							           join outlet o on cr.outlet_id = o.id
						               where cr.outlet_id ='".$outlet_id."' AND
						                   ifnull(cr.close_by,0) = 0 AND
						                   ifnull(cr.end_date,0) = 0"; 
		                 	$rs1 = $this->m_model->execSQL($query1)->row();

			                if (!empty($rs1)){
						            $query2 = "UPDATE cash_reg SET close_by='".$close_by."', end_date='".$end_date."', closing_note='".$closing_note."' 
						                     WHERE id='".$rs1->id."'";   
						            $this->m_model->execSQL($query2);
						            
						            $query3 = "SELECT * FROM cash_reg
							                   WHERE id = '".$rs1->id."'";   
							        $rs3 = $this->m_model->execSQL($query3)->row();

						            //=======================INSERT LOG=================================// 
							        $queryLog1 = "SELECT CONCAT('TUTUP KASIR => | outlet_id: ',ifnull(outlet_id,''),' / open_by: ',ifnull(open_by,''),
							                     ' / start_date: ',ifnull(start_date,''),
							                     ' / end_date: ',ifnull(end_date,''),
							                     ' / closing_note: ',ifnull(closing_note,'')) 
							                      as activity 
							                       from cash_reg
							                       where id = '$rs1->id'";
							        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
							        $activity = $rs_activity->activity;

							        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
							                     ('".$close_by."', '".$rs1->id."', 'cash_reg', '".$end_date."', '".$activity."')";
							                     $this->m_model->execSQL($queryLog2);
							        //=======================INSERT LOG=================================//
						        
			          	    	    $status  = true;
				            		$field	 = '';
				            		$message ='Success Update Data';
				            		$data    = $rs3;

			                }else{
				            		$query4 = "SELECT cr.*, u.first_name, u.lastname, o.outlet_address 
									           from cash_reg cr 
									           join user u on cr.open_by = u.id
									           join outlet o on cr.outlet_id = o.id
								               where cr.outlet_id ='".$outlet_id."'"; 
			                 		$rs4 = $this->m_model->execSQL($query4)->row();

					            	$status  = false;
				            		$field	 = '';
				            		$message = 'belum ada open cashir pada outlet '.$rs4->outlet_address;
				            		$data    = [];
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
