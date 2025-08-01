<?php
class M_model extends CI_Model {
	function __construct(){
		$this->load->database();		
	}
	
	function execSQL($query) {
		return $this->db->query($query);
	}
	
}