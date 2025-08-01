<?php

  //Create header of excel
  $content = '<table>
                <tr>
                  <th>ID Produk</th>
                  <th>Produk</th>
                  <th>Tanggal Awal</th>
                  <th>Tanggal Akhir</th>
                  <th>ID Outlet</th>
                  <th>Unit</th>
                  <th>Stok Awal</th>
                  <th>Stok Masuk</th>
                  <th>Stok keluar</th>
                  <th>Stok Akhir</th>
                </tr>'; 

  //fetch all data with the help of mysqli_fetch_array         
  foreach($data as $list) 
  {  
  	  $content .='<tr>';
	    $content .='<td>'.$list['product_id'].'</td>';
      $content .='<td>'.$list['product_name'].'</td>';
      $content .='<td>'.$list['start_date'].'</td>';
      $content .='<td>'.$list['end_date'].'</td>';
      $content .='<td>'.$list['outlet_id'].'</td>';
      $content .='<td>'.$list['Unit'].'</td>';
      $content .='<td>'.$list['Beginning'].'</td>';
      $content .='<td>'.$list['Debit'].'</td>';
      $content .='<td>'.$list['Credit'].'</td>';
	    $content .='<td>'.$list['Balance'].'</td>';
	    $content .='<tr>'; 
  } 
  
  $content.='</table>'; 

  //This code is use to create excel format
  header('Content-Type:application/xls');  
  header('Content-Disposition: attachment; filename=mutasi_stok_outlet_id_'.$data[0]['outlet_id'].'.xls');
  echo $content;
  exit();

?>