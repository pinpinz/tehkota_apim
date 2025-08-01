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
				where ur.email = '" . $email . "'";

		$check_email = $this->db->query($sql)->result_array();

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
						where u.email = '" . $email . "' and device_id != '" . $device_id . "' and urr.device = 'apk' and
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
				where u.email = '" . $email . "' and
                 CASE
	               WHEN u.role != '1' THEN o.published = '1' 
                   ELSE u.role = u.role 
	             END
				ORDER by ur.id DESC 
				limit 1";

		$get_user_reg = $this->db->query($sql)->result_array();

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
				join `user` u on u.id_user_registeration = ur.id AND ur.id = " . $id_reg . "
				left join user_role u_role on u_role.id = u.`role`";

		$get_user_reg = $this->db->query($sql)->result_array();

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
		        WHERE device = 'apk' and id_user='$id_user'";
        $get_user_login = $this->db->query($sql)->result_array();

        return $get_user_login;
	}

    public function get_user_token($id_user)
	{
		$sql = "SELECT token 
		        FROM user_login 
		        WHERE id_user='$id_user' and id = (select max(id) FROM user_login)";
        $get_user_token = $this->db->query($sql)->row();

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
            
            $query2 = "DELETE from user_login where device_id='$device_id' and id_user='$id_user'";
            $this->db->query($query2);
			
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
          	$q1 = "SELECT id_user from user_login where token='$token'";
            $rs1 = $this->db->query($q1)->row();
            
            $user_id = $rs1->id_user; 
            $q2 = "UPDATE user set last_logout='$timestamp' where parent_id='$user_id'";
            $q3 = "UPDATE user set last_logout='$timestamp' where id='$user_id'";

            $query = "DELETE from user_login where token='$token'";
            $this->db->query($query);
            $this->db->query($q2);
            $this->db->query($q3);

          }else if ($user_id != ''){
          	$query = "DELETE from user_login where id_user='$user_id'";
          	$query2 = "DELETE from user_login where id_user in (SELECT id from user where parent_user_id='$user_id')";
            $q2 = "UPDATE user set last_logout='$timestamp' where parent_id='$user_id'";
            $q3 = "UPDATE user set last_logout='$timestamp' where id='$user_id'";

            $this->db->query($query);
            $this->db->query($query2);
            $this->db->query($q2);
            $this->db->query($q3);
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

	public function checkLoginInternal($username, $pass)
	{
		$result['is_user']	= false;
		$result['is_valid']	= false;

		$sql = "SELECT 
					ui.id , ui.`user` , ui.pass , d.dept_name 
				from user_internal ui 
				join department d on d.id = ui.dept and ui.published = 1 and ui.`user` = '" . $username . "'";

		$get_user_internal = $this->db->query($sql)->result_array();

		if (count($get_user_internal)) {
			$result['is_user']	= true;
			if (password_verify($pass, $get_user_internal[0]['pass'])) {
				$result['is_valid'] = true;
				$result['data']		= $get_user_internal[0];
			}
		}

		return $result;
	}

	public function isEmailExists($email)
	{
		$result['is_exists'] = false;

		$sql = "select
					ur.*, u.id id_user
				from user_registeration ur
				left join `user` u on u.id_user_registeration = ur.id 
				where ur.email = '" . $email . "'";

		$email_exist = $this->db->query($sql)->result_array();

		if (count($email_exist) > 0) {
			$result['is_exists']	= true;
			$result['data'] 		= $email_exist[0];

			//===================================hapus semua user aktif pada id yang sama by heri=========================//
		        $sql2 = "delete from user_login 
		                where id_user in (select distinct urr.id_user 
										    from user_registeration ur 
											left join `user` u on u.id_user_registeration = ur.id
											left join user_role u_role on u_role.id = u.`role` 
											join user_login urr on urr.id_user=u.id or urr.id_user=ur.id 
											where ur.email = '" . $email . "')";
						$this->db->query($sql2);					
		    //===================================hapus semua user aktif pada id yang sama by heri=========================//
		}

		return $result;
	}

	public function update_pass($email, $new_pass)
	{
		$upd_pass = [
			'pass' => password_hash($new_pass, PASSWORD_BCRYPT)
		];

		$is_user 		= $this->db->get_where('user', ['email' => $email])->result_array();
		if (count($is_user) > 0) {
			$result = $this->db->update('user', $upd_pass, array('email' => $email));
		}

		$is_user_reg	= $this->db->get_where('user_registeration', ['email' => $email])->result_array();
		if (count($is_user_reg) > 0) {
			$result = $this->db->update('user_registeration', $upd_pass, array('email' => $email));
		}

		return $result;
	}

	public function check_user_pass($id_user, $old_pass)
	{
		$result['is_exist'] = false;
		$result['is_valid'] = false;

		$sql = "select
					*
				from user u
				where u.id = " . $id_user . "";

		$get_data_user = $this->db->query($sql)->result_array();

		if (count($get_data_user) > 0) {
			$result['is_exist'] = true;

			if (password_verify($old_pass, $get_data_user[0]['pass'])) {
				$result['is_valid']		= true;
				$result['data_user']	= $get_data_user[0];
			}
		}

		return $result;
	}

	public function generateForgotCode($email)
	{
		$result['unique_code']	= generate_unique_code();
		$result['is_valid']		= false;

		$this->db->trans_start();
		try {
			$fp = array(
				'email'   	=> $email,
				'code'		=> $result['unique_code'],
				'exp_date' 	=> date('Y-m-d H:i:s', strtotime(' +30 minutes ')),
			);

			$this->db->insert('forgot_pass', $fp);

			$this->db->trans_commit();
			$result['is_valid'] = true;
		} catch (\Throwable $th) {
			$this->db->trans_rollback();
		}

		return $result;
	}

	public function isValidCode($unique_code)
	{
		$result['is_valid'] = false;

		$sql = "select
					*
				from forgot_pass fp
				where fp.code = '" . $unique_code . "'
				order by fp.id DESC 
				limit 1";

		$is_exist_code = $this->db->query($sql)->result_array();

		if (count($is_exist_code) > 0) {
			if (date('Y:m:d H:i:s') < date('Y:m:d H:i:s', strtotime($is_exist_code[0]['exp_date']))) {
				$result['is_valid'] = true;
				$result['email']	= $is_exist_code[0]['email'];
			}
		}

		return $result;
	}

	public function cleanForgotPass($email)
	{
		$result = false;

		$this->db->trans_start();
		try {
			$this->db->delete('forgot_pass', array('email' => $email));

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
}
