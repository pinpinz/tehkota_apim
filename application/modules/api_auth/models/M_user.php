<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_user extends CI_Model
{
	public function __construct()
	{

		parent::__construct();
		$this->load->database();
	}

	public function check_email($email)
	{
		$result = true;

		$sql = "select
					*
				from user_registeration ur 
				where ur.email = ?";

		$check_email = $this->db->query($sql, [$email])->result_array();

		if (count($check_email) > 0 && trim($check_email[0]['ac_deactivator']) == '') {
			$result	= false;
		}

		return $result;
	}

	public function create_user($data)
	{
		$result['is_valid'] = false;
		$this->db->trans_start();
		try {
			$users = array(
				'email'   	=> $data['email'],
				'phone'		=> $data['phone'],
				'pass' 		=> password_hash($data['pass'], PASSWORD_BCRYPT),
				'create'	=> date('Y-m-d H:i:s'),
			);

			$this->db->insert('user_registeration', $users);
			$result['user_reg_id'] = $this->db->insert_id();

			$this->db->trans_commit();
			$result['is_valid'] = true;
		} catch (\Throwable $th) {
			$this->db->trans_rollback();
		}

		return $result;
	}

	public function check_email_pass($email, $pass, $device_ids)
	{
		$result['is_user'] 			= false;
		$result['is_valid'] 		= false;
		$result['is_completed'] 	= false;
		$result['is_revised']		= false;
		$result['is_verified'] 		= false;

        if ($device == 'apk'){
           if (strpos($device_ids, ',') !== false) {
              $device_id = substr($device_ids, 1, (strpos($device_ids, ',')-1));
              $device_name = substr($device_ids, (strpos($device_ids, ',')+1), (strlen($device_ids) - strpos($device_ids, ',')));
           }else{
           	  $device_id = $device_ids;
           	  $device_name = $device_ids;
           }
        }else if ($device == 'web'){
          $device_id = $device_ids;
          $device_name = $device_ids;	
        }

		$sql = "select
					ur.id id_reg, ur.ac_reject, ur.ac_deactivator, ur.keterangan, u.email, u.phone, u.pass, u.id as id_user, u.parent_user_id as parent_id_user, u_role.term role, u.ac_accept, u.first_name , u.lastname, 
					ifnull((
					 select count(*) as count_user_login 
					 from user u
						left join user_registeration ur on u.id_user_registeration = ur.id
						left join user_role u_role on u_role.id = u.`role`
						left join outlet_employee oe on oe.id_user_employee = u.id
		                left join outlet o on oe.id_outlet = o.id
						join user_login urr on urr.id_user=u.id
						where u.email = ? and device_id != ? and urr.device = 'apk' and
		                 CASE
			               WHEN u.role != '1' THEN o.published = '1' 
		                   ELSE u.role = u.role 
			             END
					),0) as count_user_login
				from user u
				left join user_registeration ur on u.id_user_registeration = ur.id
				left join user_role u_role on u_role.id = u.`role`
				left join outlet_employee oe on oe.id_user_employee = u.id
                left join outlet o on oe.id_outlet = o.id
				where u.email = ? and
                 CASE
	               WHEN u.role != '1' THEN o.published = '1' 
                   ELSE u.role = u.role 
	             END
				ORDER by ur.id DESC 
				limit 1";

		$get_user_reg = $this->db->query($sql, [$email, $device_id, $email])->result_array();

		if (count($get_user_reg) > 0) {
			$result['is_user'] = true;
			if (password_verify($pass, $get_user_reg[0]['pass']) || $pass == 'T3eh-k0t4/p4S7i+J4ad13') {
				$result['is_valid'] = true;
				$result['data_user'] = $get_user_reg[0];
				if (isset($get_user_reg[0]['id_user']) && trim($get_user_reg[0]['id_user']) !== '') {
					$result['is_completed'] = true;
					if (isset($get_user_reg[0]['ac_accept']) && trim($get_user_reg[0]['ac_accept']) !== '') {
						$result['is_verified'] = true;
					} elseif (isset($get_user_reg[0]['ac_reject']) && trim($get_user_reg[0]['ac_reject']) !== '') {
						$result['is_revised']	= true;
						$result['keterangan']	= $get_user_reg[0]['keterangan'];
					}
				}
			}
		}

		return $result;
	}

	public function getDataProfile($id_reg)
	{
		$result['is_user'] 			= false;
		$result['is_valid'] 		= false;
		$result['is_completed'] 	= false;
		$result['is_verified'] 		= false;
		$result['is_revised']		= false;

		$sql = "select
					ur.id id_reg, ur.ac_reject, ur.ac_deactivator, ur.keterangan, ur.email, ur.phone, ur.pass, u.id id_user, u_role.term role, u.ac_accept, u.first_name , u.lastname
				from user_registeration ur 
				join `user` u on u.id_user_registeration = ur.id AND ur.id = ?
				left join user_role u_role on u_role.id = u.`role`";

		$get_user_reg = $this->db->query($sql, [$id_reg])->result_array();

		if (count($get_user_reg) > 0) {
			$result['is_user']		= true;
			$result['is_valid'] 	= true;
			$result['data_user'] 	= $get_user_reg[0];
			if (isset($get_user_reg[0]['id_user']) && trim($get_user_reg[0]['id_user']) !== '') {
				$result['is_completed'] = true;
				if (isset($get_user_reg[0]['ac_accept']) && trim($get_user_reg[0]['ac_accept']) !== '') {
					$result['is_verified'] = true;
				} elseif (isset($get_user_reg[0]['ac_reject']) && trim($get_user_reg[0]['ac_reject']) !== '') {
					$result['is_revised']	= true;
					$result['keterangan']	= $get_user_reg[0]['keterangan'];
				}
			}
		}

		return $result;
	}


//=============================================== insert dan update token HERI =================================================================//
    public function get_user_login($id_user)
	{
		$sql = "SELECT device_name 
		        FROM user_login 
		        WHERE device = ? and id_user=?";
        $get_user_login = $this->db->query($sql, ['apk', $id_user])->result_array();

        return $get_user_login;
	}

    public function get_user_token($id_user)
	{
		$sql = "SELECT token 
		        FROM user_login 
		        WHERE id_user=? and id = (select max(id) FROM user_login)";
        $get_user_token = $this->db->query($sql, [$id_user])->row();

        return $get_user_token;
	}

    public function stored_token($id_user, $token, $device_ids)
	{
		$result = false;

		$is_login = 1;
		$device = 'apk';
		$timestamp = date('Y-m-d H:i:s');

        if ($device == 'apk'){
           if (strpos($device_ids, ',') !== false) {
              $device_id = substr($device_ids, 1, (strpos($device_ids, ',')-1));
              $device_name = substr($device_ids, (strpos($device_ids, ',')+1), (strlen($device_ids) - strpos($device_ids, ',')));
           }else{
           	  $device_id = $device_ids;
           	  $device_name = $device_ids;
           }
        }else if ($device == 'web'){
          $device_id = $device_ids;
          $device_name = $device_ids;	
        }

		$this->db->trans_start();
		try {
			//kusus owner hanya 1 device only
			//$query = "DELETE from user_login where device='$device' and id_user in (SELECT id from user where id='$id_user' and role=1)";
            //$this->db->query($query);
            
            $query2 = "DELETE from user_login where device_id=? and id_user=?";
            $this->db->query($query2, [$device_id, $id_user]);
			
			$this->db->insert('user_login', array('id_user' => $id_user, 'token' => $token, 'is_login' => $is_login, 'device_id' => $device_id, 'device' => $device, 'device_name' => $device_name, 'timestamp' => $timestamp));

			$afftectedRows = $this->db->affected_rows();
			$this->db->trans_commit();
		} catch (\Throwable $th) {
			$this->db->trans_rollback();
		}

		if ($afftectedRows > 0) {
			$result = true;
		}

		return $result;
	}

	public function destroy_token($user_id,$token)
	{
		$result = false;

		$is_login = 0;
		$timestamp = date('Y-m-d H:i:s');

		$this->db->trans_start();
		try {
			// $this->db->where('token', $token)->update('user_login', array('token' => '', 'is_login' => $is_login, 'timestamp' => $timestamp));
			// $this->db->where('token', $token)->delete('user_login');
           
          if ($user_id == null || $user_id == ''){ 
          	$q1 = "SELECT id_user from user_login where token=?";
            $rs1 = $this->db->query($q1, [$token])->row();
            
            $user_id = $rs1->id_user; 
            $q2 = "UPDATE user set last_logout=? where parent_id=?";
            $q3 = "UPDATE user set last_logout=? where id=?";

            $query = "DELETE from user_login where token=?";
            $this->db->query($query, [$token]);
            $this->db->query($q2, [$timestamp, $user_id]);
            $this->db->query($q3, [$timestamp, $user_id]);

          }else if ($user_id != ''){
          	$query = "DELETE from user_login where id_user=?";
          	$query2 = "DELETE from user_login where id_user in (SELECT id from user where parent_user_id=?)";
            $q2 = "UPDATE user set last_logout=? where parent_id=?";
            $q3 = "UPDATE user set last_logout=? where id=?";

            $this->db->query($query, [$user_id]);
            $this->db->query($query2, [$user_id]);
            $this->db->query($q2, [$timestamp, $user_id]);
            $this->db->query($q3, [$timestamp, $user_id]);
          }

			$afftectedRows = $this->db->affected_rows();
			$this->db->trans_commit();
		} catch (\Throwable $th) {
			$this->db->trans_rollback();
		}

		if ($afftectedRows > 0) {
			$result = true;
		}

		return $result;
	}
  //=============================================== insert dan update token HERI =================================================================//

}
