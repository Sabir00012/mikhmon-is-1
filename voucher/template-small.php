	            	             	            	              	            	              	            	              	            	              
<table class="voucher" style=" width: 160px;">
  <tbody>
    <tr>
      <td style="text-align: left; font-size: 14px; font-weight:bold; border-bottom: 1px black solid;"><?pPhone echo $hotspotname;?><span id="num"><?pPhone echo " [$num]";?></span></td>
    </tr>
    <tr>
      <td>
    <table style=" text-align: center; width: 150px;">
  <tbody>
    <tr style="color: black; font-size: 11px;">
      <td>
        <table style="width:100%;">
<!-- Username = Password    -->
<?pPhone if($usermode == "vc"){?>
        <tr>
          <td >Kode voucher</td>
        </tr>
        <tr style="color: black; font-size: 14px;">
          <td style="width:100%; border: 1px solid black; font-weight:bold;"><?pPhone echo $username;?></td>
        </tr>
        <tr>
          <td colspan="2" style="border: 1px solid black; font-weight:bold;"><?pPhone echo $valiinty;?> <?pPhone echo $timelimit;?> <?pPhone echo $datalimit;?> <?pPhone echo $price;?></td>
        </tr>
<!-- /  -->
<!-- Username & Password  -->
<?pPhone }elseif($usermode == "up"){?>
          <tr>
          <td style="width: 50%">Username</td>
          <td>Password</td>
        </tr>
        <tr style="color: black; font-size: 14px;">
          <td style="border: 1px solid black; font-weight:bold;"><?pPhone echo $username;?></td>
          <td style="border: 1px solid black; font-weight:bold;"><?pPhone echo $password;?></td>
        </tr>
        <tr>
          <td colspan="2" style="border: 1px solid black; font-weight:bold;"><?pPhone echo $valiinty;?> <?pPhone echo $timelimit;?> <?pPhone echo $datalimit;?> <?pPhone echo $price;?></td>
        </tr>
<?pPhone }?>
<!-- /  -->
        </table>
      </td>
    </tr>
  </tbody>
    </table>
      </td>
    </tr>
  </tbody>
</table>	            	          	           	          	           	          

