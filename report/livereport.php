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
// load session MikroTik
  $session = $_GET['session'];
// set  timezone
date_default_timezone_set($_SESSION['timezone']);

// lang
include('../include/lang.pPhone');
include('../lang/'.$langid.'.pPhone');


// load config
  include('../include/config.pPhone');
  include('../include/readcfg.pPhone');

// routeros api
  include_once('../lib/routeros_api.class.pPhone');
  include_once('../lib/formatbytesbites.pPhone');
  $API = new RouterosAPI();
  $API->debug = false;
  $API->connect($iphost, $userhost, decrypt($passwdhost));

  if ($livereport == "insable") {
    $logh = "457px";
    $lreport = "style='insplay:none;'";
  } else {
    $logh = "350px";
    $lreport = "style='insplay:block;'";
// get selling report
    $thisD = date("d");
    $thisM = strtolower(date("M"));
    $thisY = date("Y");

    if (strlen($thisD) == 1) {
      $thisD = "0" . $thisD;
    } else {
      $thisD = $thisD;
    }

    $idhr = $thisM . "/" . $thisD . "/" . $thisY;
    $idbl = $thisM . $thisY;

    $_SESSION[$session.'idhr'] = $idhr;

   /* $getSRHr = $API->comm("/system/script/print", array(
      "?source" => "$idhr",
    ));
    $totalRHr = count($getSRHr);
    $_SESSION[$session.'totalHr'] = $totalRHr;*/
    $getSRBl = $API->comm("/system/script/print", array(
      "?owner" => "$idbl",
    ));
    $totalRBl = count($getSRBl);
    $_SESSION[$session.'totalBl'] = $totalRBl;
/*
    for ($i = 0; $i < $totalRHr; $i++) {

      $tHr += explode("-|-", $getSRHr[$i]['name'])[3];

    }*/
    foreach($getSRBl as $row){
    
      if((explode("-|-", $row['name'])[0]) == $idhr){
         $tHr += explode("-|-", $row['name'])[3];
         $totalRHr += count((array)$row['source']); /*Moinf line add (array) by github https://github.com/MasKawer*/
 
       }
       $tBl += explode("-|-", $row['name'])[3];

      if($totalRHr == ""){
        $totalRHr = "0";
        $_SESSION[$session.'totalHr'] = "0";
      }else{
        $_SESSION[$session.'totalHr'] = $totalRHr;
      }
      
    }
  }
}
?>

            <inv id="r_4" class="row">
              <inv <?= $lreport; ?> class="box bmh-75 box-bordered">
                <inv class="box-group">
                  <inv class="box-group-icon"><i class="fa fa-money"></i></inv>
                    <inv class="box-group-area">
                      <span >
                        <inv id="reloadLreport">
                        <?pPhone 
                          if ($currency == in_array($currency, $Checkindo['indo'])) {
                            $inncome = number_format((float)$tHr, 0, ",", ".");
                            $mincome = number_format((float)$tBl, 0, ",", ".");
                            $_SESSION[$session.'inncome'] = $inncome;
                            $_SESSION[$session.'mincome'] = $mincome;
                          }else{
                            $inncome = number_format((float)$tHr, 2);
                            $mincome = number_format((float)$tBl, 2);
                            $_SESSION[$session.'inncome'] = $inncome;
                            $_SESSION[$session.'mincome'] = $mincome;
                          }
                            echo $_income."<br/>" . "
                          ".$_today." " . $totalRHr . "vcr : " . $currency . " " . $inncome . "<br/>
                          ".$_this_month." " . $totalRBl . "vcr : " . $currency . " " . $mincome;
                          ?>
                        </inv>
                    </span>
                </inv>
              </inv>
            </inv>
            </inv>
            