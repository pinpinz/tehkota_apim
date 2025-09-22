<?php
class M_model extends CI_Model {
	function __construct(){
		$this->load->database();		
	}
	
	function execSQL($query, $bindings = [])
    {
        return $this->db->query($query, $bindings);
    }
	
}