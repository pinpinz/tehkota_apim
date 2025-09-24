<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Lookup_item_dashboard extends REST_Controller
{
	public function __construct($config = 'rest')
	{
		parent::__construct($config);
		$this->load->database();
		$this->load->model('m_model');
	   	
	}

	function item_category_get()
	{   
          $query = "SELECT * FROM product_category 
                    WHERE non_stock=0 and is_active = 1
                     and product_category_name not like '%Cup%'";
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
		  
          $query = "SELECT p.*,pc.product_category_name, concat('".root_image()."', pm.image_media) as image_media, 
                    concat('".root_image()."', pm.image_media_outlet) as image_media_outlet, pm.image_media_file_type
                    FROM product p 
                    LEFT JOIN product_category pc on p.product_category = pc.id and pc.non_stock=0
                    LEFT JOIN product_media pm on pm.product_id = p.id 
                    WHERE p.published = 1 and p.is_sall_to_outlet = 1 and pc.product_category_name not like '%Cup%' and
                    CASE
                     when ? != '' then pc.id = ?
                     when ? = '' then pc.id = pc.id 
                    END";
          $rs = $this->m_model->execSQL($query, [$id, $id, $id])->result_array();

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
