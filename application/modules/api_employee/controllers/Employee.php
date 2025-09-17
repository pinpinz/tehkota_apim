<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Employee extends REST_Controller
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

	function change_role_post()
	{
            $is_valid = true;
            $field_data = json_decode(file_get_contents('php://input'), true);
    	    $field_name = ['user_id', 'parent_user_id', 'role_id'];
            
            $user_id        = $field_data['user_id'];
            $parent_user_id = $field_data['parent_user_id'];
	        $role_id        = $field_data['role_id'];
			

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
	 				    	$query1 = "SELECT u.id as user_id, u.parent_user_id, u.first_name, u.lastname, ur.term, ur.context FROM user u
						                join user_role ur on u.role=ur.id 
						                where u.role = 1 and u.id = '".$user_id."'"; 
		                 	$rs1 = $this->m_model->execSQL($query1)->row();

			                if (!empty($rs1)){
			                 		$status  = false;
			                 		$field	 = '';
					            	$message = 'Failed, periksa data yang dirubah pada user '.$rs1->first_name.' '.$rs1->lastname;
					            	$data[]    = [
                                                  'user_id' => $rs1->user_id,
                                                  'parent_user_id' => $rs1->parent_user_id,
                                                  'role' => $rs1->term,
					            	             ];
			                
			                }else if ($role_id == 1) {
			                		$status  = false;
			                 		$field	 = '';
					            	$message = 'Failed, periksa data yang dirubah role_id tidak boleh = 1';
					            	$data[]    = [
                                                  'user_id' => $user_id,
                                                  'parent_user_id' => $parent_user_id,
                                                  'role' => $role_id,
					            	             ];

					        }else if ($role_id != 1) {    	             

						            $query2 = "UPDATE user SET role = '".$role_id."'
						            		   WHERE id='".$user_id."' and parent_user_id = '".$parent_user_id."'";   
						            $this->m_model->execSQL($query2);
						            
						            $query3 = "SELECT u.id as user_id, u.parent_user_id, u.first_name, u.lastname, ur.term, ur.context, 
						                       concat('".root_image()."', uma.foto_profil) as foto_profil 
						            		  FROM user u
						                       join user_role ur on u.role=ur.id
						                       left join user_media_attachment uma on u.id=uma.user_id
							                   WHERE u.id='".$user_id."' and u.parent_user_id = '".$parent_user_id."'";   
							        $rs3 = $this->m_model->execSQL($query3)->row();

							        $timestamp   = date('Y-m-d H:i:s');

									//=======================INSERT LOG=================================// 
							        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
							                     ('".$parent_user_id."', '', 'user', '".$timestamp."', 'UBAH PERAN PEGAWAI')";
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

	
	function change_foto_profil_post()
	{
	    $id = $_POST['id'];

	     
	    if ($_FILES["file"]["error"] > 0){

	           $result = [
					'status'	=> false,
					'message'	=> "Error: " . $_FILES["file"]["error"],
					'data'      => [],
			   ];
		       $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

	    }else if (empty($id)) {

		       $result = [
					'status'	=> false,
					'message'	=> "user id tidak boleh kosong",
					'data'      => [],
			   ];
		       $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

	    }else if ($_FILES["file"]["size"] >= 5000000) { //file harus 1MB max

	           $result = [
					'status'	=> false,
					'message'	=> "File Upload Max 1MB",
					'data'      => [],
			   ];
		       $this->response($result, REST_Controller::HTTP_BAD_REQUEST);
	    
	    }else{

				$path_parts = pathinfo($_FILES["file"]["name"]);
			    $extension = $path_parts['extension'];
			    $url_path = 'images/master/user/foto_profil/';
			    $root = substr(root_image(), strpos(root_image(),'/',1)+2);
			    
	          if ( move_uploaded_file($_FILES["file"]["tmp_name"], '../'.$root.$url_path.$id.'_1.'.$extension) ) {
	              
	              $query0 = "SELECT * FROM user_media_attachment WHERE user_id='".$id."'";
	              $rs0 = $this->m_model->execSQL($query0)->row(); 

	             if (!empty($rs0)){   
	         
	             	 $query = "UPDATE user_media_attachment SET foto_profil='".$url_path.$id.'_1.'.$extension."' 
	                        WHERE user_id='".$id."'";
	              	 $this->m_model->execSQL($query);
             
                 }else{
                     
                     $query = "INSERT INTO user_media_attachment (user_id,foto_profil) values 
                               ('".$id."','".$url_path.$id.'_1.'.$extension."')";
	              	 $this->m_model->execSQL($query);
                 }
                    
                    $timestamp   = date('Y-m-d H:i:s');

					//=======================INSERT LOG=================================// 
			        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
			                     ('".$id."', '', 'user_media_attachment', '".$timestamp."', 'GANTI FOTO PROFIL')";
			                     $this->m_model->execSQL($queryLog2);
			        //=======================INSERT LOG=================================//

	               echo json_encode('Sukses Upload');
	              
	               return TRUE;
	          
	          } else {
	              
	               echo json_encode('Gagal Upload');

	               return FALSE;
	          
	          }  

	    }
	
	}

	
}
