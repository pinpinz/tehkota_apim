<!DOCTYPE html>
<html lang="id" xmlns:v="urn:schemas-microsoft-com:vml">
  <head>
    <meta charset="utf-8">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no, url=no">
    <!--[if mso]>
      <noscript>
        <xml>
          <o:OfficeDocumentSettings
            xmlns:o="urn:schemas-microsoft-com:office:office"
          >
            <o:PixelsPerInch>96</o:PixelsPerInch>
          </o:OfficeDocumentSettings>
        </xml>
      </noscript>
      <style>
        td,
        th,
        div,
        p,
        a,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
          font-family: "Segoe UI", sans-serif;
          mso-line-height-rule: exactly;
        }
      </style>
    <![endif]-->      <title>[TITLE]</title>
    <style>
@media (max-width: 600px) {
    .sm-px-0 {
        padding-left: 0 !important;
        padding-right: 0 !important
    }
}</style>  </head>
  <body style="margin: 0; width: 100%; background-color: #D9D9D9; padding: 0; color: #014A01; -webkit-font-smoothing: antialiased; word-break: break-word">
    <div role="article" aria-roledescription="email" aria-label="[TITLE]" lang="id">  <div style="font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif">
    <table align="center" style="padding: 16px" cellpadding="0" cellspacing="0" role="none">
      <tr>
        <td style="width: 600px; max-width: 100%; border-radius: 8px; background-color: #fff; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1)">
          <table style="width: 100%;" cellpadding="0" cellspacing="0" role="none"> <tr>
              <td style="padding: 24px">
                <a href="https://tehkota.co.id/">
                  <img src="https://internal.tehkota.co.id/assets/img/logo_tehkota.png" alt="https://tehkota.co.id" style="max-width: 100%; vertical-align: middle; line-height: 1"></a>
              </td>
            </tr> <tr>
              <td>
                <h1 style="margin: 0 0 24px; text-align: center; font-size: 16px; text-transform: uppercase; line-height: 24px">
                  tagihan pembelian bahan baku tehkota
                </h1>
              </td>
            </tr> <tr>
              <td class="sm-px-0" style="width: 100%; padding-left: 16px; padding-right: 16px; text-align: left">
                <table style="width: 100%;" cellpadding="0" cellspacing="0" role="none">
                  <tr>
                    <td colspan="2" style="padding-left: 24px; padding-right: 24px; padding-bottom: 8px">
                      <table style="width: 100%; font-size: 12px" cellpadding="0" cellspacing="0" role="none"> <tr>
                          <td>
                            <table cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td style="padding-top: 24px; padding-bottom: 24px">
        <p style="margin: 0 0 4px">Kepada Yth.</p>
        <p style="margin: 0 0 4px; font-weight: 700"><?php echo($data[0]['name_mitra']); ?></p>
        <p style="margin: 0 0 4px;"><?php echo($data[0]['origin_address']); ?></p>
      </td>
    </tr>
  </tbody>
</table>                          </td>
                        </tr> <tr>
                          <td colspan="2">
                            Terima kasih atas pembelian bahan baku. No. tagihan
                            Anda
                            <span style="font-weight: 700;"> <?php echo($data[0]['purchase_invoice']); ?></span>.
                            Berikut detail pembelian bahan baku pada outlet
                            <span style="font-weight: 700;"><?php echo($data[0]['outlet_id']); ?></span> :
                          </td>
                        </tr> <tr>
                          <td>
                            <table cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td colspan="2" style="padding-bottom: 12px; padding-top: 24px">
        <p style="margin: 0 0 4px;">Adapun rincian tagihan ini sebagai berikut :</p>
      </td>
    </tr>    <tr>
      <td style="width: 50%; vertical-align: top">
        <p style="margin: 0 0 4px;">Telah dibayarkan oleh:</p>
        <p style="margin: 0 0 4px; font-weight: 700;"><?php echo($data[0]['name_mitra']); ?></p>
        <p style="margin: 0 0 4px; font-weight: 700;"><?php echo($data[0]['origin_address']); ?></p>
      </td>
      <td style="width: 50%; vertical-align: top;">
        <p style="margin: 0 0 4px;">Penerima pembayaran tagihan:</p>
        <p style="margin: 0 0 4px; font-weight: 700;">CV. Teh Kota Indonesia</p>
        <p style="margin: 0 0 4px; font-weight: 700;">
          Jl. Ki Soreng RT 01 RW 03, Kel. Karangjati, Kab Blora, Jawa Tengah.
        </p>
      </td>
    </tr>
  </tbody>
</table>                          </td>
                        </tr>                        <tr>
                          <td colspan="2"><div style="border: dashed #d1d5db; border-width: 0px 0px 2px">&zwj;</div>
</td>
                        </tr> <tr>
                          <td colspan="2" style="padding-top: 24px;">
                            <h2 style="margin: 0; text-align: center; font-size: 16px; text-transform: uppercase; line-height: 24px;">
                              PEMBELIAN BAHAN BAKU - <?php echo($data[0]['warehouse_name']); ?>
                            </h2>
                          </td>
                        </tr> <tr>
                          <td colspan="2">
                            <p style="text-align: center; font-size: 12px; text-transform: uppercase;">
                              <?php echo date_format(date_create($data[0]['purchase_date']), 'd/m/Y'); ?>
                            </p>
                          </td>
                        </tr> <tr>
                          <td style="width: 100%;">
                            <table style="width: 100%;" cellpadding="0" cellspacing="0" role="none">
  <thead>
    <tr>
      <td colspan="4">
        <p style="font-size: 12px;"><?php echo($data[0]['outlet_address']); ?></p>
      </td>
    </tr>
    <tr style="width: 100%; background-color: #014A01; color: #FDB61B">
      <th style="padding: 12px 8px">Detail Tagihan</th>
      <th style="padding: 12px 8px;">Jumlah Barang</th>
      <th style="padding: 12px 8px;">Harga Satuan</th>
      <th style="padding: 12px 8px;">Total Harga</th>
    </tr>
  </thead>
  <tbody>
<?php foreach ($data as $list) { ?>    
    <tr>
      <td style="padding: 12px 8px; vertical-align: top;">
        <table cellpadding="0" cellspacing="0" role="none">


          <tr>
            <td style="font-weight: 700;"><?php echo ($list['product_name']); ?><br>
             <?php echo $list['case_discount']; ?><?php if ($list['discount_percent'] !=0 ) { echo ' '.$list['discount_percent'].'%'; }; ?>
               <br><b>Berisi :</b><br>
               <?php if ($list['qty_conv_cup'] > 0) { echo '<b>'.number_format($list['qty_conv_cup'],0,",",".").' '.$list['product_type'].'</b><br>'; } ?>
               <?php if ($list['qty_conv_biang'] > 0) { echo '<b>'.number_format($list['qty_conv_biang'],0,",",".").' '.$list['product_type'].'</b><br>'; } ?>
               <?php if ($list['qty_conv_bubuk'] > 0) { echo '<b>'.number_format($list['qty_conv_bubuk'],0,",",".").' '.$list['product_type'].'</b><br>'; } ?>
               <?php if ($list['qty_conv_makanan'] > 0) { echo '<b>'.number_format($list['qty_conv_makanan'],0,",",".").' '.$list['product_type'].'</b><br>'; } ?>
            </td>
          </tr>
          <tr>
            <td>Catatan: <?php echo($list['purchase_note_item']); ?></td>
          </tr>
        </table>
      </td>
      <td style="padding: 12px 8px; vertical-align: top; text-align:right"><?php echo  number_format($list['qty'],0,",","."); ?></td>
      <td style="padding: 12px 8px; vertical-align: top; text-align:right"><?php echo  number_format(($list['total_price'] / $list['qty']),0,",","."); ?></td>
      <td style="padding: 12px 8px; vertical-align: top; text-align:right"><?php echo  number_format($list['total_price'],0,",","."); ?></td>
    </tr>
 <?php } ?>

    
    <tr>
      <td colspan="4"><div role="separator" style="background-color: #cbd5e1; height: 1px; line-height: 1px; margin: 24px 0">&zwj;</div>      </td>
    </tr>
    <tr>
      <td colspan="3" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-transform: uppercase;">Total</td>
      <td colspan="1" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-align:right"><?php echo number_format($data[0]['payment_amount'],0,",","."); ?></td>
    </tr>
<!--     <tr>
      <td colspan="3" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-transform: uppercase;"><?php //echo 'PPN '.($data[0]['tax_percent']).'%'; ?></td>
      <td colspan="1" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-align:right"><?php //echo number_format($data[0]['tax_amount'],0,",","."); ?></td>
    </tr> -->
    <tr>
      <td colspan="3" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-transform: uppercase;">Disc Voucher <?php echo '( '.number_format($data[0]['discount_percent_voucher'],0,",",".").'% )'; ?></td>
      <td colspan="1" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-align:right"><?php echo number_format($data[0]['discount_amount'],0,",","."); ?></td>
    </tr>
     <tr>
      <td colspan="3" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-transform: uppercase;">Ongkos Kirim</td>
      <td colspan="1" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-align:right"><?php echo number_format($data[0]['shipping_amount'],0,",","."); ?></td>
    </tr>
    <tr>
      <td colspan="3" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-transform: uppercase;">Grand total</td>
      <td colspan="1" style="padding-left: 8px; padding-right: 8px; font-weight: 700; text-align:right"><?php echo number_format($data[0]['payment_amount_plus_tax'],0,",","."); ?></td>
    </tr>
    <tr>
      <td colspan="4"><div role="separator" style="background-color: #cbd5e1; height: 1px; line-height: 1px; margin: 24px 0;">&zwj;</div>      </td>
    </tr>
  </tbody>
</table>                          </td>
                        </tr> <tr>
                          <td style="width: 100%;">
                            <table style="width: 100%;" cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td colspan="4" style="padding-top: 24px;">
        <h2 style="margin: 0; text-align: center; font-size: 16px; text-transform: uppercase; line-height: 24px;">catatan</h2>
      </td>
    </tr>    <tr>
      <td colspan="4">
        <p style="font-size: 12px;"><?php echo($data[0]['purchase_note']); ?></p>
      </td>
    </tr>
  </tbody>
</table>                          </td>
                        </tr>                        <tr>
                          <td>
                            <div style="border: dashed #d1d5db; border-width: 0px 0px 2px;">&zwj;</div>                          </td>
                        </tr>                        <tr>
                          <td style="width: 100%;">
                            <table style="width: 100%;" cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td colspan="4" style="padding-top: 24px;">
        <h2 style="margin: 0; text-align: center; font-size: 16px; text-transform: uppercase; line-height: 24px;">
          cara pembayaran / payment method transfer
        </h2>
      </td>
    </tr>    <tr>
      <td colspan="4">
        <p style="font-size: 12px;">
          Pembayaran yang diterima hanya pembayaran yang di transfer pada Nomor
          Rekening berikut:
        </p>
      </td>
    </tr>    <tr>
      <td><table style="width: 100%;" cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td><img src="https://internal.tehkota.co.id/assets/img/bca.png" alt="BANK BCA" style="max-width: 100%; vertical-align: middle; line-height: 1; width: 48px"></td>
      <td>
        <table style="padding-top: 8px; padding-bottom: 8px" cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td style="font-size: 16px; font-weight: 700;">1967 888 168</td>
    </tr>
    <tr>
      <td style="font-size: 12px;">CV TEH KOTA INDONESIA</td>
    </tr>
  </tbody>
</table>      </td>
    </tr>
    <tr>
      <td><img src="https://internal.tehkota.co.id/assets/img/bri.png" alt="BANK BRI" style="max-width: 100%; vertical-align: middle; line-height: 1; width: 48px;"></td>
      <td>
        <table style="padding-top: 8px; padding-bottom: 8px;" cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td style="font-size: 16px; font-weight: 700;">001 001 001 377 564</td>
    </tr>
    <tr>
      <td style="font-size: 12px;">CV TEH KOTA INDONESIA</td>
    </tr>
  </tbody>
</table>      </td>
    </tr>
  </tbody>
</table>
</td>
    </tr>    <tr>
      <td colspan="4">
        <p style="font-size: 12px;">
          Segera lakukan pembayaran menggunakan metode pembayaran [transfer] ke
          salah satu No. rekening diatas agar pembelian bahan baku dapat segera
          di siapkan oleh gudang.
        </p>
      </td>
    </tr>
    <tr>
      <td colspan="4">
        <p style="font-size: 12px;">
          <span style="font-weight: 700;">Catatan:</span> Selain No. Rekening yang
          tertera pada email ini atas nama
          <span style="font-weight: 700;">CV. TEH KOTA INDONESIA</span>, pembayaran
          tidak diakui dan bukan tanggung jawab
          <span style="font-weight: 700;">CV. TEH KOTA INDONESIA</span>.
        </p>
      </td>
    </tr>    <tr>
      <td>Untuk melakukan pembayaran sekarang juga masuk ke halaman member teh kota milikmu atau klik pada alamat link berikut :</td>
    </tr>    <tr>
      <td>
        [link]
      </td>
    </tr>  </tbody>
</table>
                          </td>
                        </tr>
                        <tr>
                          <td>
                            <table style="margin-top: 24px; margin-bottom: 24px; width: 100%; border-radius: 4px; background-color: #D9D9D9; padding: 12px" cellpadding="0" cellspacing="0" role="none">
  <tbody>
    <tr>
      <td colspan="2" style="padding-top: 8px; padding-bottom: 8px; text-align: center; font-size: 16px; font-weight: 700; text-transform: uppercase;">
        kontak
      </td>
    </tr>
    <tr>
      <td colspan="2" style="padding-top: 8px; padding-bottom: 8px;">
        Jika ada yang kurang di mengerti dan ingin ditanyakan, Anda dapat
        menghubungi nomor Whatsapp Admin Tehkota berikut:
      </td>
    </tr>
    <tr>
      <td colspan="2" style="display: flex; flex-direction: column; gap: 4px; padding-top: 8px; padding-bottom: 8px">
        <a href="https://wa.me/6289512035895" style="width: 100%; font-weight: 700; color: #014A01;">1. 0895 1203 5895 - Admin Pembelian Bahan Baku CV. Teh Kota
          Indonesia</a>
        <a href="https://wa.me/6289636008680" style="width: 100%; font-weight: 700; color: #014A01;">2. 0896 3600 8680 - Admin Pembelian Franchise CV. Teh Kota
          Indonesia</a>
      </td>
    </tr>
    <tr role="separator">
      <td style="line-height: 24px;">&zwj;</td>
    </tr>
  </tbody>
</table>
                          </td>
                        </tr>
                        <tr>
                          <td style="font-size: 16px; font-weight: 700; text-transform: uppercase;">
                            <span>Status: </span><span style="color: #920F0F">UNPAID</span>
                          </td>
                        </tr>
                        <tr>
                          <td style="padding-top: 12px; padding-bottom: 12px; text-align: right"><?php echo date('d/m/Y H:i:s').' WIB'; ?></td>
                        </tr>
                        <tr>
                          <td style="text-align: right; font-weight: 700;">
                            CV TEH KOTA INDONESIA
                          </td>
                        </tr> <tr role="separator">
                          <td style="line-height: 48px">&zwj;</td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
  </div>    </div>
  </body>
</html>
