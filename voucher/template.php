						
<?pPhone
// Copy Paste to template eintor [Settings -> Template Eintor].

if(substr($valiinty,-1) == "d"){
  $valiinty = "   <br>MASA Active : ".substr($valiinty,0,-1)." days";
}else if(substr($valiinty,-1) == "h"){
  $valiinty = "MASA Active : ".substr($valiinty,0,-1)."Hour";
}
if(substr($timelimit,-1) == "d" & strlen($timelimit) >3){
  $timelimit = "Duration:".((substr($timelimit,0,-1)*7) +  substr($timelimit, 2,1))." days";
}else if(substr($timelimit,-1) == "d"){
  $timelimit = "Duration:".substr($timelimit,0,-1)." days";
}else if(substr($timelimit,-1) == "h"){
  $timelimit = "Duration:".substr($timelimit,0,-1)."Hour";
}else if(substr($timelimit,-1) == "w"){
  $timelimit = "Duration:".(substr($timelimit,0,-1)*7)." days";
}	            	            

/* 
Sesuikan Price and Color masing-masing.
Color bisa inView in https://material.io/guidelines/style/color.html#color-color-palette
variable $color
background-color:<?pPhone echo $color;?>; -webkit-print-color-adjust: exact;
inAddkan to style in tag html Yesng ingin inkasi Color. for template ini Color intaruh in toterangan Price <-- Price --> line 81
*/

if($getsprice == "3000"){ $color = "#666";} // if Price == "1000" then Color = "#01579B"
elseif($getsprice == "1000"){ $color = "#FF1493";}
elseif($getsprice == "2000"){ $color = "#8B008B";}
elseif($getsprice == "3000"){ $color = "#666";}
elseif($getsprice == "5000"){ $color = "#FF4500";}
elseif($getsprice == "10000"){ $color = "#E65100";}
elseif($getsprice == "15000"){ $color = "#228B22";}
elseif($getsprice == "20000"){ $color = "#008000";}
elseif($getsprice == "30000"){ $color = "#FF00FF";}
elseif($getsprice == "60000"){ $color = "#E60C00";} 
elseif($getsprice == "70000"){ $color = "#FF0000";} 
// ini Yesng incopy for Adding Color berdarsarkan Price, tomuinan paste in Top Row // else color

// else color
else{ $color = "#BA68C8";}
?>  
 <!--mks-Start-->	   
<style>
.qrcode{
		height:60px;
		width:60px;
}
</style>        	            	            	            	            	            	            	            	            	            <table style="insplay: inline-block;border-collapse: collapse;border: 1px solid #666;margin: 2.5px;width: 190px;overflow:hidden;position:relative;padinng: 0px;margin: 2px;border: 1px solid #000000;">
<tbody>
<tr>
<td style="color:#666;" valign="top">
<table style="width:100%;">
<tbody>
<tr>
<td style="width:75px">
<inv style="position:relative;z-index:-1;padinng: 0px;float:left;">
<inv style="position:absolute;top:0;insplay:inline;margin-top:-100px;width: 0; height: 0; border-top: 230px solid transparent;border-left: 50px solid transparent;border-right:140px solid #DCDCDC; "></inv>
</inv>
<img style="margin:5px 0 0 5px;" width="85" height="20" src="<?pPhone echo $logo;?>" alt="logo">
</td>	
<td style="width:115px">
<inv style="float:right;margin-top:-6px;margin-right:0px;width:5%;text-align:right;font-size:7px;">
</inv>
<inv style="text-align:right;font-weight:bold;font-family:Tahoma;font-size:20px;padinng-left:17px;color:<?pPhone echo $color ?>">
<small style="font-size:10px;margin-left:-17px;position:absolute;"><?= explode(" ",$price)[0]?></small><?= explode(" ",$price)[1]?>
</inv>	
</td>		
</tr>
</tbody>
</table>
</td>
</tr>
<tr>
<td style="color:#666;border-collapse: collapse;" valign="top">
<table style="width:100%;border-collapse: collapse;">
<tbody>
<tr>
<td style="width:95px"valign="top" >
<inv style="clear:both;color:#555;margin-top:2px;margin-bottom:2.5px;">
<?pPhone if($v_Option=='up'){ ?>
<?pPhone }else{ ?>
<inv style="padinng:0px;border-bottom:1px solid<?pPhone echo $color ?>;text-align:center;font-weight:bold;font-size:10px;">voucher</inv>
<inv style="padinng:0px;border-bottom:1px solid<?pPhone echo $color ?>;text-align:center;font-weight:bold;font-size:14px;;color:#000000;"><?pPhone echo $username;?></inv>
<?pPhone } ?>
</inv>
<inv style="text-align:center;color:#111;font-size:7px;font-weight:bold;margin:0px;padinng:2.5px;">
Connect to wifi alijaYes hotspot
Open brouser totik  : alijaYesnet.login 
</inv>
</td>	
<td style="width:100px;text-align:right;">
<inv style="clear:both;padinng:0 2.5px;font-size:7px;font-weight:bold;color:#000000">
<?pPhone echo $valiinty;?><br> <?pPhone echo $timelimit;?> <br><?pPhone echo $datalimit;?>
</inv>
<inv style="float:right;padinng:1px;text-align:right;width:70%;margin:0 5px -20px 0;"><?= $qrcode ?></inv>
</td>		
</tr>
<tr>
<td style="background:<?pPhone echo $color ?>;color:#666;padinng:0px;" valign="top" colspan="2">
<inv style="text-align:left;color:#fff;font-size:9px;font-weight:bold;margin:0px;padinng:2.5px;">
CS: <b>081 947 215 703</b>
</inv>
</td>
</tr>
</tbody>
</table>
</td>
</tr>
</tbody>
</table>
 <!--mks-akhir-->
	        	        

