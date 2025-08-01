<?php
defined('BASEPATH') or exit('No direct script access allowed');

require APPPATH . 'libraries/PHPMailer.php';
require APPPATH . 'libraries/SMTP.php';
require APPPATH . 'libraries/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Send_mail extends MX_Controller
{
	public function __construct()
	{
		parent::__construct();
	}

	private function _getPathEmailView()
	{
		return 'helper/email';
	}

	public function send_mail_invoice($params)
	{
		$mail = new PHPMailer(true);

		try {
			$mail->SMTPDebug 	= 0;
			$mail->isSMTP();
			$mail->SMTPAuth 	= true;
			$mail->Host 		= 'srv216.diamond.jagoanhosting.com';
			$mail->Port 		= 587;						// port - 587/465
			$mail->SMTPSecure 	= 'tls';                  	// encryption - ssl/tls
			$mail->Username 	= 'no-reply@tehkota.co.id';	//  sender username
			$mail->Password 	= 't[-(OlO##Qu4';       	// sender password

			//Recipients
			$mail->setFrom('no-reply@tehkota.co.id', 'no-reply@tehkota.co.id');
			$mail->addAddress($params['destination']);

		  if ($params['destination_cc'] != '') {	
			$mail->addCC($params['destination_cc']);
		  }	

		  if ($params['destination_cc2'] != '') {	
			$mail->addCC($params['destination_cc2']);
		  }	
		 
            //data
            $data['data'] = $params['data'];

			//Content
			$mail->isHTML(true);
			$mail->Subject = '[TEHKOTA INDONESIA] ' . $params['subject'];
			$mail->Body    = $this->load->view($this->_getPathEmailView() . '/' . $params['body'], $data, true);

			$mail->send();
			$result = true;
			// echo 'Message has been sent';
		} catch (Exception $e) {
			// echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
			$result = false;
		}

		return $result;
	}

}
