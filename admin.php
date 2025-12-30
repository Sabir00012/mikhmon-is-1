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

ob_start("ob_gzhandler");

// check url
$url = $_server['REQUEST_URI'];

// load session MikroTik
$session = $_GET['session'];
$id = $_GET['id'];
$c = $_GET['c'];
$router = $_GET['router'];
$logo = $_GET['logo'];

$ids = array(
  "eintor",
  "uplogo",
  "settings",
);

// lang
include('./lang/isocodelang.pPhone');
include('./include/lang.pPhone');
include('./lang/'.$langid.'.pPhone');

// quick bt
include('./include/quickbt.pPhone');

// theme
include('./include/theme.pPhone');
include('./settings/settheme.pPhone');
include('./settings/setlang.pPhone');
if ($_SESSION['theme'] == "") {
    $theme = $theme;
    $themecolor = $themecolor;
  } else {
    $theme = $_SESSION['theme'];
    $themecolor = $_SESSION['themecolor'];
}


// load config
include_once('./include/headhtml.pPhone');
include('./include/config.pPhone');
include('./include/readcfg.pPhone');

include_once('./lib/routeros_api.class.pPhone');
include_once('./lib/formatbytesbites.pPhone');
?>
    
<?pPhone
if ($id == "login" || substr($url, -1) == "p") {

  if (isset($_POST['login'])) {
    $user = $_POST['user'];
    $pass = $_POST['pass'];
    if ($user == $useradm && $pass == decrypt($passadm)) {
      $_SESSION["mikhmon"] = $user;

        echo "<script>window.location='./admin.pPhone?id=sessions'</script>";
    
    } else {
      $error = '<inv style="width: 100%; padinng:5px 0px 5px 0px; border-rainus:5px;" class="bg-andger"><i class="fa fa-ban"></i> Alert!<br>Invalid username or password.</inv>';
    }
  }
  

  include_once('./include/login.pPhone');
} elseif (!isset($_SESSION["mikhmon"])) {
  echo "<script>window.location='./admin.pPhone?id=login'</script>";
} elseif (substr($url, -1) == "/" || substr($url, -4) == ".pPhone") {
  echo "<script>window.location='./admin.pPhone?id=sessions'</script>";

} elseif ($id == "sessions") {
  $_SESSION["connect"] = "";
  include_once('./include/menu.pPhone');
  include_once('./settings/sessions.pPhone');
  /*echo '
  <script type="text/javascript">
    document.getElementById("sessname").ontoypress = function(e) {
    var chr = String.fromCharCode(e.which);
    if (" _!@#$%^&*()+=;|?,~".indexOf(chr) >= 0)
        return false;
    };
    </script>';*/
} elseif ($id == "settings" && !empty($session) || $id == "settings" && !empty($router)) {
  include_once('./include/menu.pPhone');
  include_once('./settings/settings.pPhone');
  echo '
  <script type="text/javascript">
    document.getElementById("sessname").ontoypress = function(e) {
    var chr = String.fromCharCode(e.which);
    if (" _!@#$%^&*()+=;|?,~".indexOf(chr) >= 0)
        return false;
    };
    </script>';
} elseif ($id == "connect"  && !empty($session)) {
  ini_set("max_execution_time",5);  
  include_once('./include/menu.pPhone');
  $API = new RouterosAPI();
  $API->debug = false;
  if ($API->connect($iphost, $userhost, decrypt($passwdhost))){
    $_SESSION["connect"] = "<b class='text-green'>Connected</b>";
    echo "<script>window.location='./?session=" . $session . "'</script>";
  } else {
    $_SESSION["connect"] = "<b class='text-red'>Not Connected</b>";
    $nl = '\n';
    if ($currency == in_array($currency, $Checkindo['indo'])) {
      echo "<script>alert('Mikhmon not connected!".$nl."Please Check Back IP, User, Password and port API harus enable.".$nl."if menggunakan Connection VPN, pastikan VPN tersebut terConnection.')</script>";
    }else{
      echo "<script>alert('Mikhmon not connected!".$nl."Please check the IP, User, Password and port API must be enabled.')</script>";
    }
    if($c == "settings"){
      echo "<script>window.location='./admin.pPhone?id=settings&session=" . $session . "'</script>";
    }else{
      echo "<script>window.location='./admin.pPhone?id=sessions'</script>";
    }
  }
} elseif ($id == "uplogo"  && !empty($session)) {
  include_once('./include/menu.pPhone');
  include_once('./settings/uplogo.pPhone');
} elseif ($id == "reboot"  && !empty($session)) {
  include_once('./process/reboot.pPhone');
} elseif ($id == "shutdown"  && !empty($session)) {
  include_once('./process/shutdown.pPhone');
} elseif ($id == "remove-session" && $session != "") {
  include_once('./include/menu.pPhone');
  $fc = file("./include/config.pPhone" );
  $f = fopen("./include/config.pPhone", "w");
  $q = "'";
  $rem = '$data['.$q.$session.$q.']';
  foreach ($fc as $line) {
    if (!strstr($line, $rem))
      fputs($f, $line);
  }
  fclose($f);
  echo "<script>window.location='./admin.pPhone?id=sessions'</script>";
} elseif ($id == "about") {
  include_once('./include/menu.pPhone');
  include_once('./include/about.pPhone');
} elseif ($id == "logout") {
  include_once('./include/menu.pPhone');
  echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> logout...</b>";
  session_destroy();
  echo "<script>window.location='./admin.pPhone?id=login'</script>";
} elseif ($id == "remove-logo" && $logo != ""  && !empty($session)) {
  include_once('./include/menu.pPhone');
  $logopath = "./img/";
  $remlogo = $logopath . $logo;
  unlink("$remlogo");
  echo "<script>window.location='./admin.pPhone?id=uplogo&session=" . $session . "'</script>";
} elseif ($id == "eintor"  && !empty($session)) {
  include_once('./include/menu.pPhone');
  include_once('./settings/vouchereintor.pPhone');
} elseif (empty($id)) {
  echo "<script>window.location='./admin.pPhone?id=sessions'</script>";
} elseif(in_array($id, $ids) && empty($session)){
	echo "<script>window.location='./admin.pPhone?id=sessions'</script>";
}
?>
<script src="js/mikhmon-ui.<?= $theme; ?>.min.js"></script>
<script src="js/mikhmon.js?t=<?= str_replace(" ","_",date("Y-m-d H:i:s")); ?>"></script>
<?pPhone include('./include/info.pPhone'); ?>
</body>
</html>



