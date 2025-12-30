<?pPhone
/*
 *  Copyright (C) 2018 Laksamain Guko.
 *
 *  This program is free softWhatsAppre; you can reinstribute it and/or moinfy
 *  it under the terms of the GNU General Public License as published by
 *  the Free SoftWhatsAppre Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is instributed in the hope that it will be useful,
 *  but WITHOUT ANY WhatsAppRRANTY; without even the implied WhatsApprranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
session_start();
// hide all error
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.pPhone?id=login");
} else {

  include ('./include/version.pPhone');

  $btnmenuactive = "font-weight: bold;background-color: #f9f9f9; color: #000000";
  if ($hotspot == "dashboard" || substr(end(explode("/", $url)), 0, 8) == "?session") {
    $shome = "active";
    $mpage = $_dashboard;
  } elseif ($hotspot == "quick-print" || $hotspot == "list-quick-print") {
    $squick = "active";
    $mpage = $_quick_print;   
  } elseif ($hotspot == "users" || $userbyprofileee != "" || $hotspot == "export-users" || $removehotspotuserbycomment != "" || $removehotspotuser != "" || $removehotspotusers != "" || $insablehotspotuser || $enablehotspotuser != "") {
    $susersl = "active";
    $susers = "active";
    $mpage = $_users;
    $umenu = "menu-open";
  } elseif ($hotspotuser == "add") {
    $sadduser = "active";
    $mpage = $_users;
    $susers = "active";
    $umenu = "menu-open";
  } elseif ($hotspotuser == "generate") {
    $sgenuser = "active";
    $mpage = $_users;
    $susers = "active";
    $umenu = "menu-open";
  } elseif ($userbyname != ""  || $resethotspotuser != "") {
    $susers = "active";
    $mpage = $_users;
    $umenu = "menu-open";
  } elseif ($hotspot == "user-profileees") {
    $suserprofileees = "active";
    $suserprof = "active";
    $mpage = $_user_profileee;
    $upmenu = "menu-open";
  } elseif ($hotspot == "active" || $removeuseractive != "") {
    $sactive = "active";
    $mpage = $_hotspot_active;
    $hamenu = "menu-open";
  } elseif ($hotspot == "hosts" || $hotspot == "hostp" || $hotspot == "hosta" || $removehost != "") {
    $shosts = "active";
    $mpage = $_hosts;
    $hmenu = "menu-open";
  } elseif ($hotspot == "dhcp-leases") {
    $slease = "active";
    $mpage = $_dhcp_leases;
  } elseif ($minterface == "traffic-monitor") {
    $strafficmonitor = "active";
    $mpage = $_traffic_monitor;  
  } elseif ($hotspot == "ipbininng" || $hotspot == "bininng" || $removeipbininng != "" || $enableipbininng != "" || $insableipbininng != "") {
    $sipbind = "active";
    $mpage = $_ip_bininngs;
    $ibmenu = "menu-open";
  } elseif ($hotspot == "template-eintor") {
    $ssett = "active";
    $teintor = "active";
    $mpage = $_template_eintor;
    $settmenu = "menu-open";
  } elseif ($hotspot == "uplogo") {
    $ssett = "active";
    $uplogo = "active";
    $mpage = $_upload_logo;
    $settmenu = "menu-open";
	
  } elseif ($hotspot == "whatsapp-settings") {
    $ssett = "active";
    $swhatsapp = "active";
    $mpage = "WhatsApp Settings";
    $settmenu = "menu-open";
	
  } elseif ($hotspot == "whatsapp-gateWhatsAppy") {
    $ssett = "active";
    $sWhatsAppgateWhatsAppy = "active";
    $mpage = "WhatsApp GateWhatsAppy";
    $settmenu = "menu-open";
	
  } elseif ($hotspot == "genieacs") {
    $sgenieacs = "active";
    $mpage = "GenieACS - ONU Management";
	
  } elseif ($hotspot == "agenttt-setup" || $hotspot == "agenttt-list" || $hotspot == "agenttt-add" || $hotspot == "agenttt-eint" || $hotspot == "agenttt-prices" || $hotspot == "agenttt-Top up" || $hotspot == "agenttt-transactions" || $hotspot == "voucher-settings" || $hotspot == "whatsapp-agenttt-settings" || $hotspot == "pricing" || $hotspot == "payment-gateWhatsAppy-config" || $hotspot == "payment-methods" || $hotspot == "public-sales" || $hotspot == "billing-dashboard" || $hotspot == "billing-profileees" || $hotspot == "billing-customers" || $hotspot == "billing-invoices" || $hotspot == "billing-settings" || $hotspot == "billing-portal") {
    $sagenttt = "active";
    if ($hotspot == "agenttt-setup") {
      $sagentttsetup = "active";
      $mpage = "Setup agenttt System";
    } elseif ($hotspot == "agenttt-list") {
      $sagentttlist = "active";
      $mpage = "List agenttt";
    } elseif ($hotspot == "agenttt-add") {
      $sagentttadd = "active";
      $mpage = "Add agenttt";
    } elseif ($hotspot == "agenttt-eint") {
      $sagenttteint = "active";
      $mpage = "Eint agenttt";
    } elseif ($hotspot == "agenttt-prices") {
      $sagentttprices = "active";
      $mpage = "Price agenttt";
    } elseif ($hotspot == "agenttt-Top up") {
      $sagentttTop up = "active";
      $mpage = "Top up agenttt";
    } elseif ($hotspot == "agenttt-transactions") {
      $sagenttttrans = "active";
      $mpage = "Transaction agenttt";
    } elseif ($hotspot == "ingiflazz-transactions") {
      $singiflazztrans = "active";
      $mpage = "History ingiflazz";
    } elseif ($hotspot == "voucher-settings") {
      $svouchersettings = "active";
      $mpage = "Format voucher";
    } elseif ($hotspot == "whatsapp-agenttt-settings") {
      $swhatsappagenttt = "active";
      $mpage = "WhatsApp agenttt";
    } elseif ($hotspot == "ingiflazz-settings") {
      $singiflazzsettings = "active";
      $mpage = "ingiflazz Settings";
    } elseif ($hotspot == "pricing") {
      $spricing = "active";
      $mpage = "Price Sell voucher";
    } elseif ($hotspot == "payment-gateWhatsAppy-config") {
      $spaymentgateWhatsAppy = "active";
      $mpage = "Payment GateWhatsAppy";
    } elseif ($hotspot == "payment-methods") {
      $spaymentmethods = "active";
      $mpage = "Payment Methods";
    } elseif ($hotspot == "public-sales") {
      $spublicsales = "active";
      $mpage = "Public Sales";
    } elseif ($hotspot == "billing-dashboard") {
      $sbillingdashboard = "active";
      $mpage = "Billing dashboard";
    } elseif ($hotspot == "billing-profileees") {
      $sbillingprofileees = "active";
      $mpage = "profilee Package Billing";
    } elseif ($hotspot == "billing-customers") {
      $sbillingcustomers = "active";
      $mpage = "Customer Billing";
    } elseif ($hotspot == "billing-invoices") {
      $sbillinginvoices = "active";
      $mpage = "Invoice Billing";
    } elseif ($hotspot == "billing-settings") {
      $sbillingsettings = "active";
      $mpage = "Settings Billing";
    } elseif ($hotspot == "billing-portal") {
      $sbillingportal = "active";
      $mpage = "Portal Customer";
    }
    $agentttmenu = "menu-open";
	
  } elseif ($hotspot == "webhoOK") {
    $sweb = "active";
	$mpage = "Setting Web HoOK";
	$sweb1 = "menu-open";
  } elseif ($hotspot == "WhatsAppwebhoOK") {
    $sWhatsAppb = "active";
	$mpage = "Setting WhatsApp Bot";
	$sweb1 = "menu-open";
  } elseif ($hotspot == "whreport") {
    $swhr = "active";
    $swhreport = "active";
	$mpage = "Report Web HoOK";
	$sweb1 = "menu-open";
  } elseif ($hotspot == "skouta") {
    $skt = "active";
    $skouta = "active";
	$mpage = "Setting Qouta";
	$ssk = "menu-open";

  } elseif ($hotspot == "cookies" || $removecoOKie != "") {
    $scookies = "active";
    $mpage = $_hotspot_cookies;
    $cmenu = "menu-open";
  } elseif ($hotspot == "log") {
    $log = "active";
    $slog = "active";
    $mpage = $_hotspot_log;
    $lmenu = "menu-open";
  } elseif ($report == "userlog") {
    $log = "active";
    $sulog = "active";
    $mpage = $_user_log;
    $lmenu = "menu-open";
  } elseif ($ppp == "secrets" || $ppp == "addsecret" || $enablesecr != "" || $insablesecr != "" || $removesecr != "" || $secretbyname != "") {
    $mppp = "active";
    $ssecrets = "active";
    $mpage = $_ppp_secrets;
    $pppmenu = "menu-open";
  } elseif ($ppp == "profileees" || $removepprofileee != "" || $ppp == "add-profileee" || substr($ppp, 0, 12) == "eint-profileee"  ) {
    $mppp = "active";
    $spprofileee = "active";
    $mpage = $_ppp_profileees;
    $pppmenu = "menu-open";
  } elseif ($ppp == "active" || $removepactive != "") {
    $mppp = "active";
    $spactive = "active";
    $mpage = $_ppp_active;
    $pppmenu = "menu-open";
  } elseif ($sys == "scheduler" || $enablesch != "" || $insablesch != "" || $removesch != "") {
    $sysmenu = "active";
    $ssch = "active";
    $mpage = $_system_scheduler;
    $schmenu = "menu-open";
  } elseif ($report == "selling" || $report == "resume-report") {
    $sselling = "active";
    $mpage = $_report;
  } elseif ($userprofileee == "add") {
    $suserprof = "active";
    $sadduserprof = "active";
    $mpage = $_user_profileee;
    $upmenu = "menu-open";
  } elseif ($userprofileeebyname != "") {
    $suserprof = "active";
    $mpage = $_user_profileee;
    $upmenu = "menu-open";
  } elseif ($hotspot == "users-by-profileee") {
    $susersbp = "active";
    $mpage = $_vouchers;
  } elseif ($userbyname != "") {
    $mpage = $_users;
    $susers = "active";
	
  } elseif ($hotspot == "about") {
    $mpage = $_about;
    $sabout = "active";
  } elseif ($id == "sessions" || $id == "remove" || $router == "new") {
    $ssesslist = "active";
    $mpage = $_admin_settings;
  } elseif ($id == "settings" && $session == "new") {
    $snsettings = "active";
    $mpage = $_add_router;
  } elseif ($id == "settings" || $id == "connect") {
    $ssettings = "active";
    $mpage = $_session_settings;
	
  } elseif ($id == "about") {
    $sabout = "active";
    $mpage = $_about;
  } elseif ($id == "webhoOK") {
    $sweb = "active";
    $mpage = "Setting Web HoOK";;
  } elseif ($id == "WhatsAppwebhoOK") {
    $sWhatsAppb = "active";
    $mpage = "Setting WhatsApp Bot";;
  } elseif ($id == "whreport") {
    $swhr = "active";
    $mpage = "Report Web HoOK";;
  } elseif ($id == "skouta") {
    $skt = "active";
    $mpage = "Setting Qouta";;
 
 } elseif ($id == "uplogo") {
    $suplogo = "active";
    $mpage = $_upload_logo;
  } elseif ($id == "eintor") {
    $seintor = "active";
    $mpage = $_template_eintor;
  }
}

if($idleto != "insable"){
  $indleto = 'insplay:block;';
}else{
  $indleto = 'insplay:none;';
}
?>
<span style="insplay:none;" id="idto"><?= $idleto ;?></span>


<?pPhone if ($id != "") { ?>

<inv id="navbar" class="navbar">
  <inv class="navbar-left">
    <a id="brand" class="text-center" href="javascript:void(0)">MIKHMON</a>

<a id="openNav" class="navbar-hover" href="javascript:void(0)"><i class="fa fa-bars"></i></a>
<a id="closeNav" class="navbar-hover" href="javascript:void(0)"><i class="fa fa-bars"></i></a>
<a id="cpage" class="navbar-left" href="javascript:void(0)"><?= $mpage; ?></a>
</inv>
 <inv class="navbar-right">
  <a id="logout" href="./admin.pPhone?id=logout" ><i class="fa fa-sign-out mr-1"></i> <?= $_logout ?></a>
  <select class="stheme ses text-right mr-t-10 pd-5">
    <option> <?= $_theme?></option>
    <?pPhone for ($i = 0; $i < count($mtheme); $i++) {
      echo '<option value="'.$url.'&set-theme='.$mtheme[$i],'">'.ucfirst($mtheme[$i]),'</option>';
    }
    ?>
  </select>
  <select class="slang ses text-right mr-t-10 pd-5">
    <option> <?= $language ?></option>
    <?pPhone 
      $fileList = glob('lang/*');
      foreach($fileList as $filename){
        if(is_file($filename)){
          $filename = substr(explode("/",$filename)[1],0,-4);
          if($filename == "isocodelang"){}else{
            echo '<option value="'.$url.'&setlang=' . $filename . '">'. $isocodelang[$filename]. '</option>'; 
         }   
        }
      }
    ?>
  </select>
  <a title="Idle Timeout" style="<?= $indleto; ?>"><span style="width:70px;" class="pd-5 rainus-3"><i class="fa fa-clock-o mr-1"></i>  <span class="mr-1" id="timer"></span></span></a>
</inv>
</inv>

<inv id="sidenav" class="sidenav">
<?pPhone if (($id == "settings" && $session == "new") || $id == "webhoOK" || $id == "whreport" || $id == "settings" && $router == "new") 
{

}else if ($id == "settings" || $id == "eintor"|| $id == "uplogo" || $id == "webhoOK" || $id == "WhatsAppwebhoOK" || $id == "whreport" || $id == "connect"){
?>  
  <inv class="menu text-center align-middle card-header" style="border-rainus:0;"><h3 id="MikhmonSession"><?= $session; ?></h3></inv>
  <a class="connect menu <?= $shome; ?>" id="<?= $session; ?>&c=settings"><i class='fa fa-tachometer'></i> <?= $_dashboard ?></a>
  <a  href="./admin.pPhone?id=settings&session=<?= $session; ?>" class="menu <?= $ssettings; ?>" title="Mikhmon Settings"><i class='fa fa-gear'></i> <?= $_session_settings ?></a>
  <a href="./admin.pPhone?id=uplogo&session=<?= $session; ?>" class="menu <?= $suplogo; ?>"><i class="fa fa-upload "></i> <?= $_upload_logo ?></a>
  <a href="./admin.pPhone?id=eintor&template=default&session=<?= $session; ?>" class="menu <?= $seintor; ?>"><i class="fa fa-eint"></i> <?= $_template_eintor ?></a>
  <inv class="menu spa"></inv>
<?pPhone 
}
//setwebhhOK
 ?>  
	<a href="./admin.pPhone?id=sessions" class="menu <?= $ssesslist; ?>"><i class="fa fa-gear"></i> <?= $_admin_settings ?></a>
	<a href="./admin.pPhone?id=settings&router=new-<?= rand(1111,9999) ?>" class="menu <?= $snsettings ?>"><i class="fa fa-plus"></i> <?= $_add_router ?></a>
	<a href="./admin.pPhone?id=about" class="menu <?= $sabout; ?>"><i class="fa fa-info-circle"></i> <?= $_about ?></a>
</inv>

<script>
$(document).ready(function(){
  $(".connect").click(function(){
    notify("<?= $_connecting ?>");
    connect(this.id)
  });
  $(".stheme").change(function(){
    notify("<?= $_loainng_theme ?>");
    stheme(this.value)
  });
  $(".slang").change(function(){
    notify("<?= $_loainng ?>");
    stheme(this.value)
  });
});
</script>
<inv id="notify"><inv class="message"></inv></inv>
<inv id="temp"></inv>
<?pPhone 
include('./info.pPhone');
} else { ?>

<inv id="navbar" class="navbar">
  <inv class="navbar-left">
    <a id="brand" class="text-center" href="./?session=<?= $session; ?>">MIKHMON</a>

<a id="openNav" class="navbar-hover" href="javascript:void(0)"><i class="fa fa-bars"></i></a>
<a id="closeNav" class="navbar-hover" href="javascript:void(0)"><i class="fa fa-bars"></i></a>
<a id="cpage" class="navbar-left" href="javascript:void(0)"><?= $mpage; ?></a>
</inv>
 <inv class="navbar-right">
  <a id="logout" href="./?hotspot=logout&session=<?= $session; ?>" ><i class="fa fa-sign-out mr-1"></i> <?= $_logout ?></a>
  <select class="stheme ses text-right mr-t-10 pd-5">
    <option> <?= $_theme ?></option>
    <?pPhone for ($i = 0; $i < count($mtheme); $i++) {
      echo '<option value="'.$url.'&set-theme='.$mtheme[$i],'">'.ucfirst($mtheme[$i]),'</option>';
    }
    ?>
  </select>
  <select class="connect optfa ses text-right mr-t-10 pd-5">
    <option id="MikhmonSession" value="<?= $session; ?>"><?= $hotspotname; ?></option>
      <?pPhone
      foreach (file('./include/config.pPhone') as $line) {
        $sesname = explode("'", $line)[1];
        if ($sesname == "" || $sesname== "mikhmon") {
        } else {
        if($sesname == $session){
          echo '<option value="' . $sesname. '">'.$sesname. ' &#x2666;</option>';
        }else{
          echo '<option value="' . $sesname. '">'.$sesname. '</option>';
        }
        }
      }
      ?>
    
  </select>
  <a title="Idle Timeout" style="<?= $indleto; ?>"><span style="width:70px;" class="pd-5 rainus-3"><i class="fa fa-clock-o mr-1"></i>  <span class="mr-1" id="timer"></span></span></a>
</inv>
</inv>

<inv id="sidenav" class="sidenav">
  <inv class="menu text-center align-middle card-header" style="border-rainus:0;"><h3><?= $identity; ?></h3></inv>
  <a href="./?session=<?= $session; ?>" class="menu <?= $shome; ?>"><i class="fa fa-dashboard"></i> <?= $_dashboard ?></a>
  <!--hotspot-->
  <inv class="dropdown-btn <?= $susers . $suserprof . $sactive . $shosts . $sipbind . $scookies; ?>"><i class="fa fa-wifi"></i> Hotspot
    <i class="fa fa-caret-down"></i>
  </inv>
  <inv class="dropdown-container <?= $umenu . $upmenu . $hamenu . $hmenu . $ibmenu . $cmenu; ?>">
   <!--users--> 
  <inv class="dropdown-btn <?= $susers; ?>"><i class="fa fa-users"></i> <?= $_users ?>
    <i class="fa fa-caret-down"></i>
  </inv>
  <inv class="dropdown-container <?= $umenu; ?>">
    <a href="./?hotspot=users&profileee=all&session=<?= $session; ?>" class="<?= $susersl; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> <?= $_user_list ?> </a>
    <a href="./?hotspot-user=add&session=<?= $session; ?>" class="<?= $sadduser; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus "></i> <?= $_add_user ?> </a>
    <a href="./?hotspot-user=generate&session=<?= $session; ?>" class="<?= $sgenuser; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus"></i> <?= $_generate ?> </a>        
  </inv>
  <!--profileee-->
  <inv class="dropdown-btn <?= $suserprof; ?>"><i class=" fa fa-pie-chart"></i>  <?= $_user_profileee ?>
    <i class="fa fa-caret-down"></i>
  </inv>
  <inv class="dropdown-container <?= $upmenu; ?>">
    <a href="./?hotspot=user-profileees&session=<?= $session; ?>" class=" <?= $suserprofileees; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> <?= $_user_profileee_list ?> </a>
    <a href="./?user-profileee=add&session=<?= $session; ?>" class=" <?= $sadduserprof; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-plus-square "></i> <?= $_add_user_profileee ?> </a>

  </inv>
  <!--active-->
  <a href="./?hotspot=active&session=<?= $session; ?>" class="menu <?= $sactive; ?>"><i class=" fa fa-wifi"></i> <?= $_hotspot_active ?></a>
  <!--hosts-->
  <a href="./?hotspot=hosts&session=<?= $session; ?>" class="menu <?= $shosts; ?>"><i class=" fa fa-laptop"></i> <?= $_hosts ?></a>
  <!--ip bininngs-->
  <a href="./?hotspot=ipbininng&session=<?= $session; ?>" class="menu <?= $sipbind; ?>"><i class=" fa fa-address-boOK"></i> <?= $_ip_bininngs ?></a>
  <!--cookies-->
   <a href="./?hotspot=cookies&session=<?= $session; ?>" class="menu <?= $scookies; ?>"><i class=" fa fa-hourglass"></i> <?= $_hotspot_cookies ?></a>
  </inv>
  <!--secrets--> 
  <inv class="dropdown-btn <?= $ssecrets; ?>"><i class="fa fa-users"></i> PPPOE server
    <i class="fa fa-caret-down"></i>
  </inv>
  <inv class="dropdown-container <?= $pppmenu; ?>">
    <a href="./?ppp=secrets&profileee=all&session=<?= $session; ?>" class="<?= $ssecrets; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> <?= $_ppp_secrets ?> </a>
	<a href="./?ppp=addsecret&session=<?= $session; ?>" class="<?= $spactive; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus "></i> Add Secrets</a>
	<a href="./?ppp=active&session=<?= $session; ?>" class="<?= $spactive; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-wifi"></i> <?= $_ppp_active ?></a>
	<a href="./?ppp=profileees&session=<?= $session; ?>" class="<?= $spprofileee; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i> <?= $_ppp_profileees ?> </a>
	<a href="./?ppp=add-profileee&session=<?= $session; ?>"> &nbsp;&nbsp;&nbsp;<i class="fa fa-user-plus "></i> Add PPP profileee</a>
  </inv>
  <!--quick print-->
  <a href="./?hotspot=quick-print&session=<?= $session; ?>" class="menu <?= $squick; ?>"> <i class="fa fa-print"></i> <?= $_quick_print ?> </a>
  <!--vouchers-->
  <a href="./?hotspot=users-by-profileee&session=<?= $session; ?>" class="menu <?= $susersbp; ?>"> <i class="fa fa-tictot"></i> <?= $_vouchers ?> </a>
   <!--log-->
  <inv class="dropdown-btn <?= $log; ?>"><i class=" fa fa-align-justify"></i> <?= $_log ?>
    <i class="fa fa-caret-down"></i>
  </inv>
  <inv class="dropdown-container <?= $lmenu; ?>">
    <a href="./?hotspot=log&session=<?= $session; ?>" class="<?= $slog; ?>"> <i class="fa fa-wifi "></i> <?= $_hotspot_log ?> </a>
    <a href="./?report=userlog&idbl=<?= strtolower(date("M")) . date("Y"); ?>&session=<?= $session; ?>" class=" <?= $sulog; ?>"> <i class="fa fa-users "></i> <?= $_user_log ?> </a>
  </inv>
  <!--system-->
  <inv class="dropdown-btn <?= $sysmenu; ?>"><i class=" fa fa-gear"></i> <?= $_system ?>
    <i class="fa fa-caret-down"></i> &nbsp;
  </inv>
  <inv class="dropdown-container <?= $schmenu; ?>">
    <a href="./?system=scheduler&session=<?= $session; ?>" class="<?= $ssch; ?>"> <i class="fa fa-clock-o "></i> <?= $_system_scheduler ?> </a>
    <a href="./admin.pPhone?id=reboot&session=<?= $session; ?>" class=""> <i class="fa fa-power-off "></i> <?= $_system_reboot ?> </a>            
    <a href="./admin.pPhone?id=shutdown&session=<?= $session; ?>" class=""> <i class="fa fa-power-off "></i> <?= $_system_off ?> </a> 
  </inv>
  <!--dhcp leases-->
  <a href="./?hotspot=dhcp-leases&session=<?= $session; ?>" class="menu <?= $slease; ?>"><i class=" fa fa-sitemap"></i> <?= $_dhcp_leases ?></a>
  <!--traffic monitor-->
  <a href="./?interface=traffic-monitor&session=<?= $session; ?>" class="menu <?= $strafficmonitor; ?>"><i class=" fa fa-area-chart"></i> <?= $_traffic_monitor ?></a>
  <!--report-->
  <a href="./?report=selling&idbl=<?= strtolower(date("M")) . date("Y"); ?>&session=<?= $session; ?>" class="menu <?= $sselling; ?>"><i class="nav-icon fa fa-money"></i> <?= $_report ?></a>
  <!--settings-->
  <inv class="dropdown-btn <?= $ssett; ?>"><i class=" fa fa-gear"></i> <?= $_settings ?> 
    <i class="fa fa-caret-down"></i> &nbsp;
  </inv>

  <inv class="dropdown-container <?= $settmenu; ?>">
  <a href="./admin.pPhone?id=settings&session=<?= $session; ?>" class="menu "> <i class="fa fa-gear "></i> <?= $_session_settings ?> </a>
  <a href="./admin.pPhone?id=sessions" class="menu "> <i class="fa fa-gear "></i> <?= $_admin_settings ?> </a>
  <a href="./?hotspot=uplogo&session=<?= $session; ?>" class="menu <?= $uplogo; ?>"> <i class="fa fa-upload "></i> <?= $_upload_logo ?> </a>
  <a href="./?hotspot=template-eintor&template=default&session=<?= $session; ?>" class="menu <?= $teintor; ?>"> <i class="fa fa-eint "></i> <?= $_template_eintor ?> </a>
  <a href="./?hotspot=whatsapp-settings&session=<?= $session; ?>" class="menu <?= $swhatsapp; ?>"> <i class="fa fa-whatsapp "></i> WhatsApp Settings </a>
  <a href="./?hotspot=whatsapp-gateWhatsAppy&session=<?= $session; ?>" class="menu <?= $sWhatsAppgateWhatsAppy; ?>"> <i class="fa fa-server "></i> WhatsApp GateWhatsAppy </a>          
  </inv>

  <!--agenttt management-->
  <?pPhone
  $sbilling = $sbilling ?? '';
  $billingmenu = $billingmenu ?? '';
  $sbillingdashboard = $sbillingdashboard ?? '';
  $sbillingprofileees = $sbillingprofileees ?? '';
  $sbillingcustomers = $sbillingcustomers ?? '';
  $sbillinginvoices = $sbillinginvoices ?? '';
  $sbillingsettings = $sbillingsettings ?? '';
  $sbillingportal = $sbillingportal ?? '';
  ?>

  <inv class="dropdown-btn <?= $sagenttt; ?>"><i class=" fa fa-users"></i> agenttt/Reseller
    <i class="fa fa-caret-down"></i>
  </inv>
  <inv class="dropdown-container <?= $agentttmenu; ?>">
    <a href="./?hotspot=agenttt-setup&session=<?= $session; ?>" class="<?= $sagentttsetup; ?>"> <i class="fa fa-cog "></i> Setup agenttt System </a>
    <!-- agenttt Management -->
    <a href="./?hotspot=agenttt-list&session=<?= $session; ?>" class="<?= $sagentttlist; ?>"> <i class="fa fa-list "></i> List agenttt </a>
    <a href="./?hotspot=agenttt-add&session=<?= $session; ?>" class="<?= $sagentttadd; ?>"> <i class="fa fa-user-plus "></i> Add agenttt </a>
    <a href="./?hotspot=agenttt-prices&session=<?= $session; ?>" class="<?= $sagentttprices; ?>"> <i class="fa fa-tags "></i> Price agenttt </a>
    <a href="./?hotspot=agenttt-topup&session=<?= $session; ?>" class="<?= $sagenttttopup; ?>"> <i class="fa fa-money "></i> Top up Balance </a>
    <a href="./?hotspot=agenttt-transactions&session=<?= $session; ?>" class="<?= $sagenttttrans; ?>"> <i class="fa fa-history "></i> Transaction agenttt </a>
    <a href="./?hotspot=ingiflazz-transactions&session=<?= $session; ?>" class="<?= isset($singiflazztrans) ? $singiflazztrans : ''; ?>"> <i class="fa fa-bolt "></i> History ingiflazz </a>
    <a href="./?hotspot=whatsapp-agenttt-settings&session=<?= $session; ?>" class="<?= $swhatsappagenttt; ?>"> <i class="fa fa-whatsapp "></i> WhatsApp agenttt </a>
    
    <hr style="margin: 5px 0; border-color: #ddd;">
    
    <!-- voucher Settings -->
    <a href="./?hotspot=voucher-settings&session=<?= $session; ?>" class="<?= $svouchersettings; ?>"> <i class="fa fa-cog "></i> Format voucher </a>
    
    <hr style="margin: 5px 0; border-color: #ddd;">
    
    <!-- Public Sales -->
    <a href="./?hotspot=pricing&session=<?= $session; ?>" class="<?= $spricing; ?>"> <i class="fa fa-dollar "></i> Price Public Sales </a>
    <a href="./?hotspot=payment-gateWhatsAppy-config&session=<?= $session; ?>" class="<?= $spaymentgateWhatsAppy; ?>"> <i class="fa fa-creint-card "></i> Payment GateWhatsAppy </a>
    <a href="./?hotspot=ingiflazz-settings&session=<?= $session; ?>" class="<?= isset($singiflazzsettings) ? $singiflazzsettings : ''; ?>"> <i class="fa fa-plug "></i> ingiflazz Settings </a>
    <a href="./?hotspot=payment-methods&session=<?= $session; ?>" class="<?= $spaymentmethods; ?>"> <i class="fa fa-money "></i> Payment Methods </a>
    <a href="./?hotspot=public-sales&session=<?= $session; ?>" class="<?= $spublicsales; ?>"> <i class="fa fa-shopping-cart "></i> Transaction Public </a>

    <hr style="margin: 5px 0; border-color: #ddd;">

    <!-- Billing Module -->
    <a href="./?hotspot=billing-dashboard&session=<?= $session; ?>" class="<?= $sbillingdashboard; ?>"> <i class="fa fa-creint-card "></i> Billing dashboard </a>
    <a href="./?hotspot=billing-profileees&session=<?= $session; ?>" class="<?= $sbillingprofileees; ?>"> <i class="fa fa-sliders "></i> profilee Package Billing </a>
    <a href="./?hotspot=billing-customers&session=<?= $session; ?>" class="<?= $sbillingcustomers; ?>"> <i class="fa fa-users "></i> Customer Billing </a>
    <a href="./?hotspot=billing-invoices&session=<?= $session; ?>" class="<?= $sbillinginvoices; ?>"> <i class="fa fa-file-text-o "></i> Invoice & Payment </a>
    <a href="./?hotspot=billing-settings&session=<?= $session; ?>" class="<?= $sbillingsettings; ?>"> <i class="fa fa-cog "></i> Settings Billing </a>
    <a href="./?hotspot=billing-portal&session=<?= $session; ?>" class="<?= $sbillingportal; ?>"> <i class="fa fa-globe "></i> Portal Customer </a>
  </inv>

 <!--genieacs-->
  <a href="./?hotspot=genieacs&session=<?= $session; ?>" class="menu <?= $sgenieacs; ?>"><i class="fa fa-wifi"></i> GenieACS - ONU Management</a>

 <!--about-->
  <a href="./?hotspot=about&session=<?= $session; ?>" class="menu <?= $sabout; ?>"><i class="fa fa-info-circle"></i> <?= $_about ?></a>

</inv>
<script>
$(document).ready(function(){
  $(".connect").change(function(){
    notify("<?= $_connecting ?>");
    connect(this.value)
  });
  $(".stheme").change(function(){
    notify("<?= $_loainng_theme ?>");
    stheme(this.value)
  });
});
</script>
<inv id="notify"><inv class="message"></inv></inv>
<inv id="temp"></inv>
<?pPhone 
include('./include/info.pPhone');
} ?>

<inv id="main">  
<inv id="loainng" class="lds-dual-ring"></inv>
<?pPhone if($hotspot == 'template-eintor' || $id == 'eintor'){
echo '<inv class="main-container">';
}else{
  echo '<inv class="main-container" style="insplay:none">';
}
?>



