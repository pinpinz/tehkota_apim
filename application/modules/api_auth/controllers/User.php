<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;


class User extends REST_Controller
{
	public function __construct($config = 'rest')
	{
		parent::__construct($config);
		$this->load->database();
		$this->load->library('Authorization_Token');
		$this->load->model('m_model');
		$this->load->model('M_user', 'mu');

		$this->limitLogin = 3; //+1
		$this->limitLoginCashier = 3; //+1
	}


	public function login_post()
	{
		$data = json_decode(file_get_contents('php://input'), true);
		
		$email      = $data['email'];
		$password   =  $data['password'];
		$device_id  =  $data['device_id'];

	    $is_valid1 = false;
		$is_valid2 = false;

				if (isset($email) || trim($email) !== '') {
					$is_valid1 = true;
					// if (strpos($email, '@gmail.com')) {
					// 	$is_valid1 = true;
					// } else {
					// 	$message = 'Email harus menggunakan gmail';
					// }
				} else {
					$message = 'Email tidak boleh kosong';
				}

				if (isset($password) || trim($password) !== '') {
					$is_valid2 = true;
					// if (strlen($password) > 9) {
					// 	if (preg_match('/(?=.*\d)(?=.*[a-z])(?=.*[A-Z])((?=.*\W)|(?=.*_))^[^ ]+$/', $password)) {
					// 		$is_valid2 = true;
					// 	} else {
					// 		$message = 'Password harus mengandung minimal masing-masing 1 karakter kapital, 1 karakter normal, 1 simbol dan 1 angka';
					// 	}
					// } else {
					// 	$message = 'Password minimal 10 karakter';
					// }
				} else {
					$message = 'Password tidak boleh kosong';
				}

			if ($is_valid1 == false or $is_valid2 == false) {
				$result = [
					'status'	=> false,
					'message'	=> $message,
				];

				$this->response($result, REST_Controller::HTTP_BAD_REQUEST);

			}else{
	        
				$is_login = $this->mu->check_email_pass($email, $password, $device_id);
				if ( $is_login['is_valid'] && (($is_login['data_user']['count_user_login'] <= $this->limitLoginCashier && $is_login['data_user']['role'] == 'cashier') or ($is_login['data_user']['count_user_login'] <= $this->limitLogin && $is_login['data_user']['role'] != 'cashier')) ) {
					$data = [
						'destination'	=> $is_login['data_user']['email'],
						'subject'		=> 'Aktivitas Login',
						'body'			=> 'v_email_login',
						'device_id'		=>  $device_id,
					];
					// $email_sended = Modules::run('helper/Send_mail/send_mail', $data);
					// $email_sended = true;

					//if ($email_sended) {
						$token_data = [
							'id_user'		=> $is_login['data_user']['id_user'],
							'id_reg'		=> $is_login['data_user']['id_reg'],
							'email' 		=> $is_login['data_user']['email'],
							'is_verified'	=> $is_login['is_verified'],
							'is_completed'	=> $is_login['is_completed'],
						];

						$jwt_token = $this->authorization_token->generateToken($token_data);
						
						//=======================tambahan cek token by heri============================//	
	                    $this->mu->stored_token($is_login['data_user']['id_user'], $jwt_token, $device_id);
	                    $rs_token = $this->mu->get_user_token($is_login['data_user']['id_user']);
	                    //=======================tambahan cek token by heri============================//

						$query2x = "SELECT id,id_user FROM user_login
                                    WHERE id = (SELECT MAX(id) as id FROM user_login)";

		        		$rs2x = $this->m_model->execSQL($query2x)->row();
		        		$id = $rs2x->id;
		        		$id_user = $rs2x->id_user;
		        		$timestamp = date('Y-m-d H:i:s');

						//=======================INSERT LOG=================================// 
				        $queryLog1 = "SELECT CONCAT('LOGIN => | id_user: ',ifnull(ul.id_user,''),' / is_login: ',ifnull(ul.is_login,''),
				                     ' / device_id: ',ifnull(ul.device_id,''),
				                     ' / device: ',ifnull(ul.device,''),
				                     ' / device_name: ',ifnull(ul.device_name,''),' / timestamp: ',ifnull(ul.timestamp,'')) 
				                      as activity 
				                       from user_login ul
				                       where ul.id = '$id'";
				        $rs_activity = $this->m_model->execSQL($queryLog1)->row();
				        $activity = $rs_activity->activity;

				        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
				                     ('".$id_user."', '".$id."', 'user_login', '".$timestamp."', '".$activity."')";
				                     $this->m_model->execSQL($queryLog2);
				       //=======================INSERT LOG=================================//

						$result = [
							'access_token'	=> /*$jwt_token,*/ $rs_token->token, //=======================tambahan cek token by heri============================//
							'status'		=> true,
							'id_user'		=> $is_login['data_user']['id_user'],
							'parent_id_user'=> $is_login['data_user']['parent_id_user'],
							'id_reg'		=> $is_login['data_user']['id_reg'],
							'email'			=> $is_login['data_user']['email'],
							'name'			=> $is_login['data_user']['first_name'] . ' ' . $is_login['data_user']['lastname'],
							'role'			=> $is_login['data_user']['role'],
							'is_verified'	=> $is_login['is_verified'],
							'is_completed'	=> $is_login['is_completed'],
							'is_revised'	=> $is_login['is_revised'],
							'count_user_login'	=> $is_login['count_user_login'],
							'message'		=> 'Login Berhasil'
						];
						$this->response($result, REST_Controller::HTTP_OK);

					//}
				} else {
					if ($is_login['data_user']['count_user_login'] > $this->limitLoginCashier && $is_login['data_user']['role'] == 'cashier') {
						
						$rsdvc = $this->mu->get_user_login($is_login['data_user']['id_user']);
						foreach ($rsdvc as $list) {
                              $arr_device = $arr_device.', '.$list['device_name'];
						}
						

						$result = [
							'status'	=> false,
							'field'		=> '',
							'message'	=> 'Anda sudah login '.($this->limitLoginCashier+1).'x pada akun cashier yang sama di device ['.$arr_device.'] silahkan logout dulu atau gunakan logout all pada akun owner anda untuk me logout semua device',
						];
						$this->response($result, REST_Controller::HTTP_BAD_REQUEST);

					}else if ($is_login['data_user']['count_user_login'] > $this->limitLogin && $is_login['data_user']['role'] != 'cashier') {
						
						$rsdvc = $this->mu->get_user_login($is_login['data_user']['id_user']);
						foreach ($rsdvc as $list) {
                              $arr_device = $arr_device.', '.$list['device_name'];
						}
						

						$result = [
							'status'	=> false,
							'field'		=> '',
							'message'	=> 'Anda sudah login '.($this->limitLogin+1).'x pada akun sama di device ['.$arr_device.'] silahkan logout dulu atau gunakan logout all pada akun owner anda untuk me logout semua device',
						];
						$this->response($result, REST_Controller::HTTP_BAD_REQUEST);
						
					}else if ($is_login['is_user']) {
						$result = [
							'status'	=> false,
							'field'		=> 'password',
							'message'	=> 'Password anda salah',
						];
						$this->response($result, REST_Controller::HTTP_BAD_REQUEST);
					} else {
						$result = [
							'status'	=> false,
							'field'		=> 'email',
							'message'	=> 'Akun dengan email tersebut tidak ditemukan',
						];
						$this->response($result, REST_Controller::HTTP_BAD_REQUEST);
					}
				}


		    }
	}


	public function profile_get()
	{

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
            }else{

         	    $user_id = $this->input->get('user');
		   	    $query = "SELECT id, first_name, lastname, email FROM user where id='$user_id'";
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
						'data'      => [],
					];
				  }
			  	  
			  	  $this->response($result, REST_Controller::HTTP_OK);
            }
        }		
	}


	public function logout_post()
	{
		// if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
		// 	foreach ($_SESSION as $key => $value) {
		// 		unset($_SESSION[$key]);
		// 	}
           
           //=======================tambahan cek token by heri============================//
            $user_id = $this->input->get('user_id');

            $bearer_token = $this->input->get_request_header('Authorization');
     		$token = substr($bearer_token,(strpos($bearer_token, ' ', 0)+1),strlen($bearer_token));

    		$timestamp = date('Y-m-d H:i:s');
            
            $query2x = "SELECT id,id_user FROM user_login
                                    WHERE token = '$token'";

    		$rs2x = $this->m_model->execSQL($query2x)->row();
    		$id = $rs2x->id;
    		$id_user = $rs2x->id_user;

			//=======================INSERT LOG=================================// 
	        $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
	                     ('".$id_user."', '', 'user_login', '".$timestamp."', 'Logout')";
	                     $this->m_model->execSQL($queryLog2);
	       //=======================INSERT LOG=================================//
           
            $rs = $this->mu->destroy_token($user_id,$token);

            $data = [
             'destroy_token' => $rs, 
            ];
           //=======================tambahan cek token by heri============================// 

			$result = [
				'status'  => true,
				'message' => 'Logout Berhasil',
				'data'    => $data, //=======================tambahan cek token by heri============================// 
			];

			$this->response($result, REST_Controller::HTTP_OK);
		// } else {
		// 	$result = [
		// 		'status'	=> false,
		// 		'message' 	=> 'Logout Gagal, Anda belum login'
		// 	];

		// 	$this->response($result, REST_Controller::HTTP_BAD_REQUEST);
		// }
	}
}
