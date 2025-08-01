<html>

<body>
    <div style="padding-left:5rem; padding-right:5rem; box-sizing:border-box;border:1px solid #ededed;margin:0px auto;max-width:600px">
        <table align="center" border="0" cellpadding="0" cellspacing="0" role="presentation" style="border-collapse:collapse;width:100%" width="100%">
            <tbody>
                <tr>
                    <td style="text-align: center; background-color: #305317">
                        <!-- <img src="assets/images/tehkotalogowhite.png" width="150"> -->
                        <img src="cid:logo_tehkota" alt="logo_tehkota" width="150">
                    </td>
                </tr>
                <tr>
                    <td style="border-collapse:collapse;padding:18px 0px 30px 0px;margin:0px;word-break:break-word;line-height:22px">
                        <div style="font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;font-size:14px;line-height:22px;text-align:left;color:#000000">
                            <p style="display:block;margin:0px;font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;color:#000000">Password untuk akun anda dengan email <?= isset($email) ? $email : '-' ?> berhasil di atur ulang, berikut informasi login akun anda yang baru :</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="border-collapse:collapse;padding:18px 0px 30px 0px;margin:0px;word-break:break-word;line-height:22px">
                        <div style="font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;font-size:14px;line-height:22px;text-align:left;color:#000000">
                            <table>
                                <tr>
                                    <td>
                                        <b>Email</b>
                                    </td>
                                    <td>
                                        <p>: <?= isset($email) ? $email : '-' ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <b>Password Baru</b>
                                    </td>
                                    <td>
                                        <p>: <?= isset($new_pass) ? $new_pass : '-' ?></p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="border-collapse:collapse;padding:18px 0px 30px 0px;margin:0px;word-break:break-word;line-height:22px">
                        <div style="font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;font-size:14px;line-height:22px;text-align:center;color:#000000">
                            <p><a href="https://test.tehkota.co.id/login" target="_blank">Lanjutkan ke halaman Login !</a></p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="border-collapse:collapse;padding:18px 0px 30px 0px;margin:0px;word-break:break-word;line-height:22px">
                        <div style="font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;font-size:14px;line-height:22px;text-align:left;color:#000000">
                            <p>Jika anda merasa tidak melakukan reset password dengan akun anda, harap hubungi Admin Teh Kota</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="border-collapse:collapse;font-size:11px;color:#a6a6a6;font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;padding-left:0px">© <?= date('Y') ?> TEH KOTA INDONESIA., All Rights Reserved</td>
                </tr>
                <tr>
                    <td style="border-collapse:collapse">
                        <p style="display:block;font-size:11px;color:#a6a6a6;font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;padding-left:0px;text-decoration:none;padding:0px;margin:0px">
                            <a style="font-size:11px;color:rgb(166,166,166);font-family:Inter,OpenSans,Helvetica,Arial,sans-serif;padding-left:0px;text-decoration:none"><span style="color:rgb(166,166,166);font-family:Arial,Helvetica,sans-serif;font-size:12px;text-align:center;background-color:rgb(255,255,255);float:none;display:inline">Jl. Ki Soreng RT 01 RW 03, Kel. Karangjati, Kab Blora, Jawa Tengah</span></a>
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</body>

</html>