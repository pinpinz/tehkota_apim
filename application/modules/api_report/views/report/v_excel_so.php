<?php

  //Create header of excel
  $content = '<table>
                <tr>
                  <th>Tanggal</th>
                  <th>ID Outlet</th>
                  <th>ID Transaksi</th>
                  <th>Nomor Invoice</th>
                  <th>Tipe Pembayaran</th>
                  <th>Grand Total</th>
                  <th>Kasir</th>
                </tr>'; 

  //fetch all data with the help of mysqli_fetch_array         
  foreach($data as $list) 
  {  
  	  $content .='<tr>';
	    $content .='<td>'.$list['transaction_date'].'</td>';
      $content .='<td>'.$list['outlet_id'].'</td>';
      $content .='<td>'.$list['so_id'].'</td>';
      $content .='<td>'.$list['invoice_num'].'</td>';
	    $content .='<td>'.$list['payment_method'].'</td>';
	    $content .='<td style="text-align:right">'.number_format($list['payment_amount'],0,",",".").'</td>';
	    $content .='<td>'.$list['first_name'].' '.$list['lastname'].'</td>';
	    $content .='<tr>'; 

      $grandtotal = $grandtotal + $list['payment_amount'];
  } 
  
  $content.='<tr>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th></th>
                  <th style="text-align:right">Total</th>
                  <th style="text-align:right">'.number_format($grandtotal,0,",",".").'</th>
                  <th></th>
                </tr>
            </table>'; 

  //This code is use to create excel format
  header('Content-Type:application/xls');  
  header('Content-Disposition: attachment; filename=so_outlet_id_'.$data[0]['outlet_id'].'.xls');
  echo $content;
  exit();

?>