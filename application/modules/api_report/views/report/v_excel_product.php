<?php

  //Create header of excel
  $content = '<table>
                <tr>
                  <th>Tanggal Awal</th>
                  <th>Tanggal Akhir</th>
                  <th>ID Outlet</th>
                  <th>Kasir</th>
                  <th>Produk</th>
                  <th>Qty Terjual</th>
                  <th>Total Terjual</th>
                  <th>Sisa Stock</th>
                </tr>'; 

  //fetch all data with the help of mysqli_fetch_array         
  foreach($data as $list) 
  {  
  	  $content .='<tr>';
	    $content .='<td>'.$list['start_date'].'</td>';
      $content .='<td>'.$list['end_date'].'</td>';
      $content .='<td>'.$list['outlet_id'].'</td>';
      $content .='<td>'.$list['first_name'].'</td>';
      $content .='<td>'.$list['product_name'].'</td>';
      $content .='<td>'.$list['total_qty_sold'].'</td>';
      $content .='<td>'.$list['total_payment_amount'].'</td>';
	    $content .='<td>'.$list['balance'].'</td>';
	    $content .='<tr>'; 
  } 
  
  $content.='</table>'; 

  //This code is use to create excel format
  header('Content-Type:application/xls');  
  header('Content-Disposition: attachment; filename=produk_outlet_id_'.$data[0]['outlet_id'].'.xls');
  echo $content;
  exit();

?>