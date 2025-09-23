<?php
class M_model extends CI_Model {
	function __construct(){
		$this->load->database();		
	}
	
	// Fungsi universal untuk query dengan binding
    function execSQL($query, $bindings = []) {

        // Deteksi query yang menulis data
        $is_write_query = preg_match('/^\s*(INSERT|UPDATE|DELETE)/i', $query);

        // Jika SQLMAP_TEST aktif dan query write → skip
        if ($is_write_query && defined('SQLMAP_TEST') && SQLMAP_TEST === true) {
            log_message('info', 'SQLMAP_TEST active, query skipped: ' . $query);
            return false;
        }

        // Normal execution
        return $this->db->query($query, $bindings);
    }
	
}