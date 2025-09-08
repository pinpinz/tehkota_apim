<?php
defined('BASEPATH') or exit('No direct script access allowed');

require(APPPATH . '/libraries/REST_Controller.php');

use Restserver\Libraries\REST_Controller;

class Token extends REST_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->database();
		$this->load->library('Authorization_Token');
		$this->load->model('M_token', 'mt');
	}

	public function reGenToken_post()
	{
		$username = $this->input->post('username');
		if (!empty($username)) {
			$user_id = $this->mt->get_user_id_from_username($username);
			if (!empty($user_id)) {
				$token_data['uid'] = $user_id;
				$token_data['username'] = $username;
				$tokenData = $this->authorization_token->generateToken($token_data);
				$final = array();
				$final['access_token'] = $tokenData;
				$final['status'] = true;

				$this->response($final, REST_Controller::HTTP_OK);
			} else
				$this->response(['username not valid'], REST_Controller::HTTP_OK);
		} else
			$this->response(['username is required to regenerate token.'], REST_Controller::HTTP_OK);
	}
}
