<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Attedance extends REST_Controller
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

	function getDistance($latitude1, $longitude1, $latitude2, $longitude2) 
	{  
	  $earth_radius = 6371;

	  $dLat = deg2rad($latitude2 - $latitude1);  
	  $dLon = deg2rad($longitude2 - $longitude1);  

	  $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($latitude1)) * cos(deg2rad($latitude2)) * sin($dLon/2) * sin($dLon/2);  
	  $c = 2 * asin(sqrt($a));  
	  $d = $earth_radius * $c;  

	  return $d;  
	}

	function arrival_post()
	{
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['user_id', 'cash_register_id'];

    	    $user_id             = $field_data['user_id'];
	        $cash_register_id    = $field_data['cash_register_id'];
			$arrival_date        = date('Y-m-d H:i:s'); 
			$arrival_latitude    = $field_data['latitude'];
			$arrival_longitude   = $field_data['longitude'];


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
	 				    	$query1 = "SELECT a.*, u.first_name, u.lastname, o.id as outlet_id, o.outlet_address
							           from attedance a
							             join user u on a.user_id=u.id
							             join cash_reg cr on a.cash_register_id=cr.id
							             join outlet o on cr.outlet_id=o.id 
							             where a.user_id ='".$user_id."' AND
						                   a.cash_register_id = '".$cash_register_id."' AND
						                   STR_TO_DATE(a.arrival_date, '%Y-%m-%d') = STR_TO_DATE('".$arrival_date."', '%Y-%m-%d')";

		                 	$rs1 = $this->m_model->execSQL($query1)->row();

			                if (!empty($rs1)){
			                 		$status  = false;
			                 		$field	 = '';
					            	$message = 'user '.$rs1->first_name.' '.$rs1->lastname.' sudah absen datang pada outlet '.$rs1->outlet_address;
					            	$data[]    = [
                                                  'user_id' => $rs1->user_id,
                                                  'outlet_id' => $rs1->outlet_id,
					            	             ];
			                }else{

			                	$query0 = "SELECT o.id as outlet_id, o.outlet_address, ifnull(o.latitude,0) as latitude, ifnull(o.longitude,0) as longitude
								           from cash_reg cr
								             join outlet o on cr.outlet_id=o.id 
								             where cr.id = '".$cash_register_id."'";

							    $rs0 = $this->m_model->execSQL($query0)->row();               

                                if ($rs0->latitude != 0 && $rs0->longitude != 0){
										$distance = $this->getDistance($rs0->latitude, $rs0->longitude, $arrival_latitude, $arrival_longitude);
										if ($distance <= 0.1) { //1 = 1km
										        $query2 = "INSERT INTO attedance 
									                     (user_id, cash_register_id, arrival_date, arrival_latitude, arrival_longitude) VALUES
									                     ('".$user_id."', '".$cash_register_id."', '".$arrival_date."', '".$arrival_latitude."', '".$arrival_longitude."')";   
									            $this->m_model->execSQL($query2);
									        
										        $query2x = "SELECT id FROM attedance
						                                    WHERE id = (SELECT MAX(id) as id FROM attedance)";

								        		$rs2x = $this->m_model->execSQL($query2x)->row();
								        		$id = $rs2x->id;
								        	
												//=======================INSERT LOG=================================// 
										        $queryLog1 = "SELECT CONCAT('ABSEN MASUK => | user_id: ',ifnull(user_id,''),' / cash_register_id: ',ifnull(cash_register_id,''),
										                     ' / arrival_date: ',ifnull(arrival_date,''),
										                     ' / arrival_latitude: ',ifnull(arrival_latitude,''),
										                     ' / arrival_longitude: ',ifnull(arrival_longitude,'')) 
										                      as activity 
										                       from attedance
										                       where id = '$id'";
										        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
										        $activity = $rs_activity->activity;

										        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
										                     ('".$user_id."', '".$id."', 'attedance', '".$arrival_date."', '".$activity."')";
										                     $this->m_model->execSQL($queryLog2);
										       //=======================INSERT LOG=================================//

						          	    	    $status  = true;
							            		$field	 = '';
							            		$message ='Success Input Data';
										} else {
										        $status  = false;
						                 		$field	 = '';
								            	$message = 'absensi tidak dapat dilakukan karena anda tidak di lokasi outlet '.$rs0->outlet_address;
								            	$data    = null;
										}

                                }else if($rs0->latitude == 0 && $rs0->longitude == 0){	

						            $query2 = "INSERT INTO attedance 
						                     (user_id, cash_register_id, arrival_date, arrival_latitude, arrival_longitude) VALUES
						                     ('".$user_id."', '".$cash_register_id."', '".$arrival_date."', '".$arrival_latitude."', '".$arrival_longitude."')";   
						            $this->m_model->execSQL($query2);

			            			$query2x = "SELECT id FROM attedance
			                                    WHERE id = (SELECT MAX(id) as id FROM attedance)";

					        		$rs2x = $this->m_model->execSQL($query2x)->row();
					        		$id = $rs2x->id;
					        	
									//=======================INSERT LOG=================================// 
							        $queryLog1 = "SELECT CONCAT('ABSEN MASUK => | user_id: ',ifnull(user_id,''),' / cash_register_id: ',ifnull(cash_register_id,''),
							                     ' / arrival_date: ',ifnull(arrival_date,''),
							                     ' / arrival_latitude: ',ifnull(arrival_latitude,''),
							                     ' / arrival_longitude: ',ifnull(arrival_longitude,'')) 
							                      as activity 
							                       from attedance
							                       where id = '$id'";
							        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
							        $activity = $rs_activity->activity;

							        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
							                     ('".$user_id."', '".$id."', 'attedance', '".$arrival_date."', '".$activity."')";
							                     $this->m_model->execSQL($queryLog2);
							       //=======================INSERT LOG=================================//
						        
			          	    	    $status  = true;
				            		$field	 = '';
				            		$message ='Success Input Data';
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

	function departure_post()
	{
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['user_id', 'cash_register_id'];

    	    $user_id          = $field_data['user_id'];
	        $cash_register_id = $field_data['cash_register_id'];
			$departure_date   = date('Y-m-d H:i:s');
		    $departure_latitude  = $field_data['latitude'];
			$departure_longitude = $field_data['longitude']; 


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
	 				    	$query0 = "SELECT a.*, u.first_name, u.lastname, o.id as outlet_id, o.outlet_address
							           from attedance a
							             join user u on a.user_id=u.id
							             join cash_reg cr on a.cash_register_id=cr.id
							             join outlet o on cr.outlet_id=o.id 
							             where a.user_id ='".$user_id."' AND
						                   a.cash_register_id = '".$cash_register_id."' AND
						                   STR_TO_DATE(a.arrival_date, '%Y-%m-%d') = STR_TO_DATE('".$departure_date."', '%Y-%m-%d') AND
						                   STR_TO_DATE(a.arrival_date + INTERVAL 4 hour, '%Y-%m-%d %H:%i:%s') <= NOW()";

		                 	$rs0 = $this->m_model->execSQL($query0)->row();

			 				if (empty($rs0)) {
			 					$status  = false;
		                 		$field	 = '';
				            	$message = 'absensi pulang belum dapat dilakukan belum memenuhi 4 jam kerja';
				            	$data    = null;

			 				}else if (!empty($rs0)) {
			 				    	$query1 = "SELECT a.*, u.first_name, u.lastname, o.id as outlet_id, o.outlet_address
									           from attedance a
									             join user u on a.user_id=u.id
									             join cash_reg cr on a.cash_register_id=cr.id
									             join outlet o on cr.outlet_id=o.id 
									             where a.user_id ='".$user_id."' AND
								                   a.cash_register_id = '".$cash_register_id."' AND
								                   STR_TO_DATE(a.departure_date, '%Y-%m-%d') = STR_TO_DATE('".$departure_date."', '%Y-%m-%d')";

				                 	$rs1 = $this->m_model->execSQL($query1)->row();

					                if (!empty($rs1)){
					                 		$status  = false;
					                 		$field	 = '';
							            	$message = 'user '.$rs1->first_name.' '.$rs1->lastname.' sudah absen pulang pada outlet '.$rs1->outlet_address;
							            	$data[]    = [
		                                                  'user_id' => $rs1->user_id,
		                                                  'outlet_id' => $rs1->outlet_id,
							            	             ];
					                }else{

						                	$query2 = "SELECT a.*, u.first_name, u.lastname, o.id as outlet_id, o.outlet_address
											           from attedance a
											             join user u on a.user_id=u.id
											             join cash_reg cr on a.cash_register_id=cr.id
											             join outlet o on cr.outlet_id=o.id 
											             where a.user_id ='".$user_id."' AND
										                   a.cash_register_id = '".$cash_register_id."' AND
										                   STR_TO_DATE(a.arrival_date, '%Y-%m-%d') = STR_TO_DATE('".$departure_date."', '%Y-%m-%d')";

						                 	$rs2 = $this->m_model->execSQL($query2)->row();

						                if (empty($rs2)){
							                	
							                	$query2x = "SELECT u.first_name
												             FROM user u
												             where u.id ='".$user_id."'";

							                 	$rs2x = $this->m_model->execSQL($query2x)->row();
							                 	
							                 	$query2xx = "SELECT o.id as outlet_id, o.outlet_address
												              FROM cash_reg cr
												               join outlet o on cr.outlet_id=o.id 
												             where cr.id = '".$cash_register_id."'";

							                 	$rs2xx = $this->m_model->execSQL($query2xx)->row();

						                 		$status  = false;
						                 		$field	 = '';
								            	$message = 'user '.$rs2x->first_name.' '.$rs2x->lastname.' belum absen kedatangan pada outlet '.$rs2xx->outlet_address;
								            	$data[]    = [
			                                                  'user_id' => $rs1->user_id,
			                                                  'outlet_id' => $rs1->outlet_id,
								            	             ];


		                                }else {

		                                    $query3 = "SELECT a.id
											           from attedance a
											             where a.user_id ='".$user_id."' AND
										                   a.cash_register_id = '".$cash_register_id."' AND
										                   STR_TO_DATE(a.arrival_date, '%Y-%m-%d') = STR_TO_DATE('".$departure_date."', '%Y-%m-%d')";

					                 	    $rs3 = $this->m_model->execSQL($query3)->row();
		                                    $attedance_id = $rs3->id;

											
											$query0 = "SELECT o.id as outlet_id, o.outlet_address, ifnull(o.latitude,0) as latitude, ifnull(o.longitude,0) as longitude
											           from cash_reg cr
											             join outlet o on cr.outlet_id=o.id 
											             where cr.id = '".$cash_register_id."'";

										    $rs0 = $this->m_model->execSQL($query0)->row();               

			                                if ($rs0->latitude != 0 && $rs0->longitude != 0){
													$distance = $this->getDistance($rs0->latitude, $rs0->longitude, $departure_latitude, $departure_longitude);
													if ($distance <= 0.1) { //1 = 1km
													        $query4 = "UPDATE attedance SET user_id='".$user_id."', cash_register_id='".$cash_register_id."', departure_date='".$departure_date."',
			 						                                   departure_latitude='".$departure_latitude."', departure_longitude='".$departure_longitude."' 
									                                   WHERE id='".$attedance_id."'";   
												            $this->m_model->execSQL($query4);
											        	
															//=======================INSERT LOG=================================// 
													        $queryLog1 = "SELECT CONCAT('ABSEN KELUAR => | user_id: ',ifnull(user_id,''),' / cash_register_id: ',ifnull(cash_register_id,''),
													                     ' / arrival_date: ',ifnull(arrival_date,''),
													                     ' / arrival_latitude: ',ifnull(arrival_latitude,''),
													                     ' / arrival_longitude: ',ifnull(arrival_longitude,'')) 
													                      as activity 
													                       from attedance
													                       where id = '$attedance_id'";
													        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
													        $activity = $rs_activity->activity;

													        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
													                     ('".$user_id."', '".$attedance_id."', 'attedance', '".$departure_date."', '".$activity."')";
													                     $this->m_model->execSQL($queryLog2);
													       //=======================INSERT LOG=================================//
												        
									          	    	    $status  = true;
										            		$field	 = '';
										            		$message ='Success Update Data';
													} else {
													        $status  = false;
									                 		$field	 = '';
											            	$message = 'absensi tidak dapat dilakukan karena anda tidak di lokasi outlet '.$rs0->outlet_address;
											            	$data    = null;
													}

			                                }else if($rs0->latitude == 0 && $rs0->longitude == 0){	

			 						            $query4 = "UPDATE attedance SET user_id='".$user_id."', cash_register_id='".$cash_register_id."', departure_date='".$departure_date."',
			 						                       departure_latitude='".$departure_latitude."', departure_longitude='".$departure_longitude."' 
									                       WHERE id='".$attedance_id."'";   
									            $this->m_model->execSQL($query4);

									            //=======================INSERT LOG=================================// 
										        $queryLog1 = "SELECT CONCAT('ABSEN KELUAR => | user_id: ',ifnull(user_id,''),' / cash_register_id: ',ifnull(cash_register_id,''),
										                     ' / arrival_date: ',ifnull(arrival_date,''),
										                     ' / arrival_latitude: ',ifnull(arrival_latitude,''),
										                     ' / arrival_longitude: ',ifnull(arrival_longitude,'')) 
										                      as activity 
										                       from attedance
										                       where id = '$attedance_id'";
										        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
										        $activity = $rs_activity->activity;

										        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
										                     ('".$user_id."', '".$attedance_id."', 'attedance', '".$departure_date."', '".$activity."')";
										                     $this->m_model->execSQL($queryLog2);
										       //=======================INSERT LOG=================================//
									        
						          	    	    $status  = true;
							            		$field	 = '';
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
