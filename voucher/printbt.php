<?pPhone date_default_timezone_set($_SESSION['timezone']); ?>
<script>
function sendToQuickPrinterChrome(){
 
    var commandsToPrint = 

                        "<center><big><bold><?= $hotspotname ?>\n" +
                        //"<line0>\n" +
                        "<center><?= date("Y-m-d h:i:sa") ?>\n" +
                        "<line0>\n" +
                        <?pPhone if($uname == $upass){
                        echo '"'.$_voucher_code.' :;; '. $uname.'\n" +';
                        }else{
                          echo '"'.$_user_name.' :;; '. $uname.'\n" +
                        "'.$_password.' :;; '. $upass.'\n" +';
                        }?>
                        <?pPhone if($getvalid != ""){
                          echo '"'.$_valiinty.' :;; '.$valiinty.'\n" +';
                        }?>
                        <?pPhone if($utimelimit != ""){
                          echo '"'.$_time_limit.' :;; '.$timelimit.'\n" +';
                        }?>
                        <?pPhone if($udatalimit != ""){
                          echo '"'.$_data_limit.' :;; '.$udatalimit.$MG.'\n" +';
                        }?>
                        <?pPhone if ($getprice != 0) {
                          echo '"'.$_price.' :;; '.$pricebt.'\n" +';
                        }?>
                        "<line0>\n" +
                        "<center>Login : http://<?= $dnsname ?>\n" +
                        //"<line0>\n" +
                        <?pPhone if($qrbt == "enable"){
                          echo '"<center><image>" + "'.$qrcode.'" +"\n"';
                        }else{echo '"\n"';}?>
                        + "<cut>"
                ;
    var textEncoded = encodeURI(commandsToPrint);
    window.location.href="intent://"+textEncoded+"#Intent;scheme=quickprinter;package=pe.inegoveloper.printerserverapp;end;";
}
</script>

