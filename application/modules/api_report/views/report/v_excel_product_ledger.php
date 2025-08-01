<?php

  //Create header of excel
  $content = '<table>
                <tr>
                  <th>No</th>
                  <th>Tanggal</th>
                  <th>Nomor Transaksi & Catatan</th>
                  <th>Unit</th>
                  <th>Masuk</th>
                  <th>Keluar</th>
                  <th>Stok Akhir</th>
                </tr>'; 

  //fetch all data with the help of mysqli_fetch_array         
  $no = 1;
  foreach($data as $list) 
  {  
  	  $content .='<tr>';
      $content .='<td>'.$no.'</td>';
	    $content .='<td>'.$list['Date'].'</td>';
      $content .='<td>'.$list['Number'].'</td>';
      $content .='<td>'.$list['product_name'].'</td>';
      $content .='<td>'.$list['Unit'].'</td>';
      $content .='<td>'.$list['Debit'].'</td>';
      $content .='<td>'.$list['Credit'].'</td>';
	    $content .='<td>'.$list['Balance'].'</td>';
	    $content .='<tr>'; 

      $no++;
  } 
  
  $content.='</table>'; 

  //This code is use to create excel format
  header('Content-Type:application/xls');  
  header('Content-Disposition: attachment; filename=kartu_stok_outlet_id_'.$data[0]['outlet_id'].'.xls');
  echo $content;
  exit();

?>