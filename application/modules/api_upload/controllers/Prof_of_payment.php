<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Prof_of_payment extends REST_Controller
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


	function po_post()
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
					'message'	=> "id PO tidak boleh kosong",
					'data'      => [],
			   ];
		       $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

	    }else if ($_FILES["file"]["size"] >= 5000000) { //file harus 5MB max

	           $result = [
					'status'	=> false,
					'message'	=> "File Upload Max 5MB",
					'data'      => [],
			   ];
		       $this->response($result, REST_Controller::HTTP_BAD_REQUEST);
	    
	    }else{
     	          $query0 = "SELECT opo.id
	                         FROM outlet_purchase_order opo
                			  JOIN outlet_purchase_order_log opol on opol.id=opo.id
                			  JOIN payment_method pm on opo.payment_method_id=pm.id 
                			  JOIN outlet_purchase_order_attachment opoa on opoa.id_po=opo.id
	                          left join actor aopolf on opol.payment_verificator_id=aopolf.id
	                          left join taccountinout ta on opo.id=ta.type and ta.is_active=1
	                           where 
	                            case 
	                              when pm.payment_method = 'TRANSFER' then
	                                   /*opoa.prof_of_payment is null and*/ ifnull(aopolf.step,0) = 0 and ifnull(ta.type,0) = 0 
	                              when ((pm.payment_method = 'COD' /*and ifnull(opoa.total_cash,0) = 0*/) or (pm.payment_method = 'COD_TERM')) then
	                                   /*opoa.prof_of_payment is null and*/ ifnull(aopolf.step,0) = 0 and ifnull(ta.type,0) = 0 and ifnull(opol.pending_act,0) = 5
	                            end       
	                            and opo.id='".$id."'";
	              
	              $rs0 = $this->m_model->execSQL($query0)->row();            
                
                if (!empty($rs0)){

			           $path_parts = pathinfo($_FILES["file"]["name"]);
					   $extension = $path_parts['extension'];
					   $url_path = 'images/finance/prof_of_payment/';
					   $root = substr(root_image(), strpos(root_image(),'/',1)+2);

			          if ( move_uploaded_file($_FILES["file"]["tmp_name"], '../'.$root.$url_path.$id.'_1.'.$extension) ) {
			              
			              $query = "UPDATE outlet_purchase_order_attachment SET prof_of_payment='".$url_path.$id.'_1.'.$extension."' 
			                       WHERE id_po='$id'";
			              $this->m_model->execSQL($query);
		                 
                          
                          $query3 = "SELECT * FROM outlet_purchase_order
							         WHERE id = '$id'";   
						  $rs3 = $this->m_model->execSQL($query3)->row();

                          $timestamp   = date('Y-m-d H:i:s');
                            
						 //=======================INSERT LOG=================================// 
				          $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
				                     ('$rs3->id_user', '".$id."', 'outlet_purchase_order', '".$timestamp."', 'UPLOAD BUKTI TRANSFER')";
				                     $this->m_model->execSQL($queryLog2);
				         //=======================INSERT LOG=================================//

			              $result = [
							'status'	=> true,
							'message'	=> 'Success Upload',
							'data'      => [],
						  ];
		 		          $this->response($result, REST_Controller::HTTP_OK);
			              
			              
			              return TRUE;
			          
			          } else {
			            
			             $result = [
							'status'	=> false,
							'message'	=> 'Failed Upload',
							'data'      => [],
						 ];
		 		         $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

			              return FALSE;
			          
			          }
			    
			    }else{
                  
                   $result = [
							'status'	=> false,
							'message'	=> 'Failed, Mungkin Sebelumnya Sudah Upload atau Sudah Nitip Uang Pada Driver dan Sudah di Proses Logistik Jika COD Hutang',
							'data'      => [],
				   ];
		 		   $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

			    }             
	    }
	
	}

	function pm_post()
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
					'message'	=> "id Payment Method tidak boleh kosong",
					'data'      => [],
			   ];
		       $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

	    }else if ($_FILES["file"]["size"] >= 5000000) { //file harus 5MB max

	           $result = [
					'status'	=> false,
					'message'	=> "File Upload Max 5MB",
					'data'      => [],
			   ];
		       $this->response($result, REST_Controller::HTTP_BAD_REQUEST);
	    
	    }else{
     	          $query0 = "SELECT id, payment_method, payment_name, account_number, id_outlet, concat('".root_image()."', media) as media 
     	                     FROM payment_method_mitra 
                             where id='".$id."'";
	              
	              $rs0 = $this->m_model->execSQL($query0)->row();            
                
                if (!empty($rs0)){

			           $path_parts = pathinfo($_FILES["file"]["name"]);
					   $extension = $path_parts['extension'];
					   $url_path = 'images/master/mitra/payment_method_mitra/';
					   $root = substr(root_image(), strpos(root_image(),'/',1)+2);

			          if ( move_uploaded_file($_FILES["file"]["tmp_name"], '../'.$root.$url_path.$id.'_1.'.$extension) ) {
			              
			              $query = "UPDATE payment_method_mitra SET media='".$url_path.$id.'_1.'.$extension."' 
			                       WHERE id='$id'";
			              $this->m_model->execSQL($query);
		                 
                          $timestamp   = date('Y-m-d H:i:s');
                            
						 //=======================INSERT LOG=================================// 
				          $queryLog2 = "INSERT INTO tlog_mitra (user_id, is_table_id, is_table, datestamp, activity) values
				                     ('', '".$id."', 'payment_method_mitra', '".$timestamp."', 'UPLOAD FOTO PAYMENT METHOD')";
				                     $this->m_model->execSQL($queryLog2);
				         //=======================INSERT LOG=================================//

			              $result = [
							'status'	=> true,
							'message'	=> 'Success Upload',
							'data'      => [],
						  ];
		 		          $this->response($result, REST_Controller::HTTP_OK);
			              
			              
			              return TRUE;
			          
			          } else {
			            
			             $result = [
							'status'	=> false,
							'message'	=> 'Failed Upload',
							'data'      => [],
						 ];
		 		         $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

			              return FALSE;
			          
			          }
			    
			    }else{
                  
                   $result = [
							'status'	=> false,
							'message'	=> 'Failed, id payment method tidak ditemukan',
							'data'      => [],
				   ];
		 		   $this->response($result, REST_Controller::HTTP_BAD_REQUEST);

			    }             
	    }
	
	}

}
