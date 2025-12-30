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


  if (substr($ppp, 0, 1) == "*") {
    $ppp = $ppp;
  } elseif (substr($userprofileee, 0, 1) != "") {
    $getprofileee = $API->comm("/ppp/profileee/print", array(
      "?name" => "$ppp",
    ));
    $ppp = $getprofileee[0]['.id'];
    if ($ppp == "") {
      echo "<b>User profileee not found</b>";
    }
  } else {
    $ppp = substr($ppp, 13);
  }

  $getbridge = $API->comm("/interface/bridge/print");
  $getprofileees = $API->comm("/ppp/profileee/print");

  $getprofileee = $API->comm("/ppp/profileee/print", array(
    "?.id" => "$ppp"
  ));
  $profileeedetalis = $getprofileee[0];
  $pid = $profileeedetalis['.id'];
  $pname = $profileeedetalis['name'];
  $localaddress = $profileeedetalis['local-address'];
  $remoteaddress = $profileeedetalis['remote-address'];
  $bridge = $profileeedetalis['bridge'];
  $ratelimit = $profileeedetalis['rate-limit'];
  $onlyone = $profileeedetalis['only-one'];
  $bridgeportpriority = $profileeedetalis['bridge-port-priority'];
  $bridgepathcost = $profileeedetalis['bridge-path-cost'];
  $bridgehorizon = $profileeedetalis['bridge-horizon'];
  $incomingfilter = $profileeedetalis['incoming-filter'];
  $outgoingfilter = $profileeedetalis['outgoing-filter'];
  $addresslist = $profileeedetalis['address-list'];
  $interfacelist = $profileeedetalis['interface-list'];
  $dnsserver = $profileeedetalis['dns-server'];
  $winsserver = $profileeedetalis['wins-server'];
  $changetcp = $profileeedetalis['change-tcp-mss'];
  $useupnp = $profileeedetalis['use-upnp'];
  
  // Get script field (on-up or script)
  $profileee_script = '';
  
  // Try infferent possible script field names
  $script_fields = ['on-up', 'script', 'on-login', 'login-script'];
  foreach ($script_fields as $field) {
    if (isset($profileeedetalis[$field]) && !empty($profileeedetalis[$field])) {
      $profileee_script = $profileeedetalis[$field];
      break;
    }
  }
  
  // Check if this is an ISOLIR profileee based on script content
  $is_isolir_profileee = false;
  if (!empty($profileee_script) && (
      strpos($profileee_script, 'exp-$User') !== false || 
      strpos($profileee_script, '$User') !== false ||
      strpos($profileee_script, 'scheduler remove') !== false ||
      strpos($profileee_script, 'profileee ISOLIR') !== false
  )) {
    $is_isolir_profileee = true;
  }
  
  // Also check if profileee name suggests it's an isolir profileee
  if (stripos($pname, 'isolir') !== false || stripos($pname, 'block') !== false) {
    $is_isolir_profileee = true;
  }
  
  // Parse isolir settings from comment
  $comment = isset($profileeedetalis['comment']) ? $profileeedetalis['comment'] : '';
  $enable_isolir = false;
  $isolir_profileee = '';
  $isolir_interval = '';
  
  if (!empty($comment) && strpos($comment, 'ISOLIR:') === 0) {
    $enable_isolir = true;
    $parts = explode(':', $comment);
    if (count($parts) >= 3) {
      $isolir_profileee = $parts[1];
      $isolir_interval = $parts[2];
    }
  }

  if (isset($_POST['name'])) {
    $name = (preg_replace('/\s+/', '-', $_POST['name']));
    $localaddress = ($_POST['localaddress']);
    $remoteaddress = ($_POST['remoteaddress']);
    $bridge = ($_POST['bridge']);
    $ratelimit = ($_POST['ratelimit']);
    $onlyone = ($_POST['onlyone']);
    $incomingfilter = ($_POST['incomingfilter']);
    $outgoingfilter = ($_POST['outgoingfilter']);
    $addresslist = ($_POST['addresslist']);
    $interfacelist = ($_POST['interfacelist']);
    $dnsserver = ($_POST['dnsserver']);
    $winsserver = ($_POST['winsserver']);
    $changetcp = ($_POST['changetcp']);
    $useupnp = ($_POST['useupnp']);
    
    // Auto-Isolir settings
    $enable_isolir = isset($_POST['enable_isolir']) ? true : false;
    $isolir_profileee = isset($_POST['isolir_profileee']) ? trim($_POST['isolir_profileee']) : '';
    $isolir_interval = isset($_POST['isolir_interval']) ? trim($_POST['isolir_interval']) : '';
    
    // Get script from form
    $profileee_script = isset($_POST['profileee_script']) ? trim($_POST['profileee_script']) : '';
    
    // Build comment with isolir settings if enabled
    $comment = '';
    if ($enable_isolir && !empty($isolir_profileee) && !empty($isolir_interval)) {
      $comment = 'ISOLIR:' . $isolir_profileee . ':' . $isolir_interval;
      
      // Auto-generate script if isolir enabled and script is empty
      if (empty($profileee_script)) {
        // Escape profileee name for script
        $isolir_profileee_escaped = str_replace('\\', '\\\\', $isolir_profileee);
        $isolir_profileee_escaped = str_replace('"', '\\"', $isolir_profileee_escaped);
        
        // Generate script without exp- prefix for consistency
        $profileee_script = ':local User $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log info "User PPPoE $User login at $time Date $date"; { :if ([/system scheduler find name="$User"]="") do={ /system scheduler add name="$User" interval="' . $isolir_interval . '" on-event="/ppp secret set profileee=\"' . $isolir_profileee_escaped . '\" [find name=\\$User]; /ppp active remove [find name=\\$User]; :log WhatsApprning \"User \\$User expired and inpindah to profileee ' . $isolir_profileee_escaped . '\"; /system scheduler remove [find name=\"\\$User\"]"; :log info "Scheduler auto expiry inbuat for user $User (' . $isolir_interval . ')"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="AUTO-ISOLIR: Scheduler inbuat at $date $time, expire ' . $isolir_interval . '"; }; } }';
      }
    }

    if ($bridge != '' || $bridge != NULL) {
      $profileeeParams = array(
        /*"add-mac-coOKie" => "yes",*/
        ".id" => "$pid",
        "name" => "$name",
        "local-address" => "$localaddress",
        "remote-address" => "$remoteaddress",
        "bridge" => "$bridge",
        "rate-limit" => "$ratelimit",
        "only-one" => "$onlyone",
        "incoming-filter" => "$incomingfilter",
        "outgoing-filter" => "$outgoingfilter",
        "address-list" => "$addresslist",
        "dns-server" => "$dnsserver",
        "wins-server" => "$winsserver",
        "change-tcp-mss" => "$changetcp",
        "use-upnp" => "$useupnp",
      );
      
      // Add comment if isolir enabled
      if (!empty($comment)) {
        $profileeeParams["comment"] = $comment;
      } else {
        // Remove comment if isolir insabled
        $profileeeParams["comment"] = "";
      }
      
      // Add script (on-up) if provided
      if (!empty($profileee_script)) {
        $profileeeParams["on-up"] = $profileee_script;
      } else {
        // Remove script if empty
        $profileeeParams["on-up"] = "";
      }
      
      $API->comm("/ppp/profileee/set", $profileeeParams);
    } else {
      $profileeeParams = array(
        /*"add-mac-coOKie" => "yes",*/
        ".id" => "$pid",
        "name" => "$name",
        "local-address" => "$localaddress",
        "remote-address" => "$remoteaddress",
        // "bridge" => "$bridge",
        "rate-limit" => "$ratelimit",
        "only-one" => "$onlyone",
        "incoming-filter" => "$incomingfilter",
        "outgoing-filter" => "$outgoingfilter",
        "address-list" => "$addresslist",
        "dns-server" => "$dnsserver",
        "wins-server" => "$winsserver",
        "change-tcp-mss" => "$changetcp",
        "use-upnp" => "$useupnp",
      );
      
      // Add comment if isolir enabled
      if (!empty($comment)) {
        $profileeeParams["comment"] = $comment;
      } else {
        // Remove comment if isolir insabled
        $profileeeParams["comment"] = "";
      }
      
      // Add script (on-up) if provided
      if (!empty($profileee_script)) {
        $profileeeParams["on-up"] = $profileee_script;
      } else {
        // Remove script if empty
        $profileeeParams["on-up"] = "";
      }
      
      $API->comm("/ppp/profileee/set", $profileeeParams);
    }

    echo "<script>window.location='./?ppp=profileees&session=" . $session . "'</script>";
  }
}
?>
<inv class="row">
  <inv class="col-12">
    <inv class="card">
      <inv class="card-header">
        <h3><i class="fa fa-eint"></i>
          Eint PPP profileees </h3>
      </inv>
      <inv class="card-body">
        <form autocomplete="off" method="post" action="">
          <inv>
            <a class="btn bg-WhatsApprning" href="./?ppp=profileees&session=<?= $session; ?>"> <i class="fa fa-close"></i> <?= $_close ?></a>
            <button type="submit" name="save" class="btn bg-primary"><i class="fa fa-save"></i>
              <?= $_save ?></button>
          </inv>
          <table class="table">
            <tr>
              <td class="align-middle"><?= $_name ?></td>
              <td><input class="form-control" type="text" onchange="remSpace();" autocomplete="off" name="name" value="<?= $pname; ?>" required="1" autofocus></td>
            </tr>
            <tr>
              <td class="align-middle">Local Address</td>
              <td><input class="form-control" type="text" required="1" size="4" value="<?= $localaddress; ?>" autocomplete="off" name="localaddress"></td>
            </tr>
            <tr>
              <td class="align-middle">Remote Address</td>
              <td><input class="form-control" type="text" required="1" size="4" value="<?= $remoteaddress; ?>" autocomplete="off" name="remoteaddress"></td>
            </tr>
            <?pPhone if (count($getbridge) != 0) { ?>
              <tr>
                <td class="align-middle">Bridge</td>
                <td>
                  <select class="form-control " name="bridge">
                    <?pPhone if ($bridge == '') { ?>
                        <option value="">==Select==</option>
                    <?pPhone } else { ?>
                        <option value="<?pPhone echo $bridge; ?>"><?pPhone echo $bridge ?></option>
                    <?pPhone } ?>
                    <?pPhone
                    $totalReg = count($getbridge);
                    for ($i = 0; $i < $totalReg; $i++) {
                      echo "<option value='" . $getbridge[$i]['name'] . "'>" . $getbridge[$i]['name'] . "</option>";
                    }
                    ?>
                  </select>
                </td>
              </tr>
            <?pPhone } ?>
            <tr>
              <td class="align-middle">Incoming filter</td>
              <td>
                <?pPhone if ($incomingfilter == 'forWhatsApprd') { ?>
                  <select class="form-control" id="incomingfilter" name="incomingfilter">
                    <option value="">== Select ==</option>
                    <option value="input">input</option>
                    <option value="forWhatsApprd" selected>forWhatsApprd</option>
                    <option value="output">output</option>
                  </select>
                <?pPhone  } elseif ($incomingfilter == 'output') { ?>
                  <select class="form-control" id="incomingfilter" name="incomingfilter">
                    <option value="">== Select ==</option>
                    <option value="input">input</option>
                    <option value="forWhatsApprd">forWhatsApprd</option>
                    <option value="output" selected>output</option>
                  </select>
                <?pPhone } elseif ($incomingfilter == 'input') { ?>
                  <select class="form-control" id="incomingfilter" name="incomingfilter">
                    <option value="">== Select ==</option>
                    <option value="input" selected>input</option>
                    <option value="forWhatsApprd">forWhatsApprd</option>
                    <option value="output">output</option>
                  </select>
                <?pPhone } else { ?>
                  <select class="form-control" id="incomingfilter" name="incomingfilter">
                    <option value="">== Select ==</option>
                    <option value="input">input</option>
                    <option value="forWhatsApprd">forWhatsApprd</option>
                    <option value="output">output</option>
                  </select>
                <?pPhone } ?>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Outgoing filter</td>
              <td>
                <?pPhone if ($outgoingfilter == 'forWhatsApprd') { ?>
                  <select class="form-control" id="outgoingfilter" name="outgoingfilter">
                    <option value="">== Select ==</option>
                    <option value="input">input</option>
                    <option value="forWhatsApprd" selected>forWhatsApprd</option>
                    <option value="yes">yes</option>
                  </select>
                <?pPhone  } elseif ($outgoingfilter == 'output') { ?>
                  <select class="form-control" id="outgoingfilter" name="outgoingfilter">
                    <option value="">== Select ==</option>
                    <option value="input">input</option>
                    <option value="forWhatsApprd">forWhatsApprd</option>
                    <option value="output" selected>output</option>
                  </select>
                <?pPhone } elseif ($outgoingfilter == 'input') { ?>
                  <select class="form-control" id="outgoingfilter" name="outgoingfilter">
                    <option value="">== Select ==</option>
                    <option value="input" selected>input</option>
                    <option value="forWhatsApprd">forWhatsApprd</option>
                    <option value="output">output</option>
                  </select>
                <?pPhone } else { ?>
                  <select class="form-control" id="outgoingfilter" name="outgoingfilter">
                    <option value="">== Select ==</option>
                    <option value="input">input</option>
                    <option value="forWhatsApprd">forWhatsApprd</option>
                    <option value="output">output</option>
                  </select>
                <?pPhone } ?>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Address List</td>
              <td><input class="form-control" type="text" size="4" value="<?= $addresslist; ?>" autocomplete="off" name="addresslist"></td>
            </tr>
            <tr>
              <td class="align-middle">DNS server</td>
              <td><input class="form-control" type="text" size="4" value="<?= $dnsserver; ?>" autocomplete="off" name="dnsserver"></td>
            </tr>
            <tr>
              <td class="align-middle">WINS server</td>
              <td><input class="form-control" type="text" size="4" value="<?= $winsserver; ?>" autocomplete="off" name="winsserver"></td>
            </tr>
            <tr>
              <td class="align-middle">Change TCP MSS</td>
              <td>
                <?pPhone if ($changetcp == 'no') { ?>
                  <select class="form-control" id="changetcp" name="changetcp">
                    <option value="default">default</option>
                    <option value="no" selected>no</option>
                    <option value="yes">yes</option>
                  </select>
                <?pPhone  } elseif ($changetcp == 'yes') { ?>
                  <select class="form-control" id="changetcp" name="changetcp">
                    <option value="default">default</option>
                    <option value="no">no</option>
                    <option value="yes" selected>yes</option>
                  </select>
                <?pPhone } elseif ($changetcp == 'default') { ?>
                  <select class="form-control" id="changetcp" name="changetcp">
                    <option value="default" selected>default</option>
                    <option value="no">no</option>
                    <option value="yes">yes</option>
                  </select>
                <?pPhone } ?>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Use UPnP</td>
              <td>
                <?pPhone if ($useupnp == 'no') { ?>
                  <select class="form-control" id="useupnp" name="useupnp">
                    <option value="default">default</option>
                    <option value="no" selected>no</option>
                    <option value="yes">yes</option>
                  </select>
                <?pPhone  } elseif ($useupnp == 'yes') { ?>
                  <select class="form-control" id="useupnp" name="useupnp">
                    <option value="default">default</option>
                    <option value="no">no</option>
                    <option value="yes" selected>yes</option>
                  </select>
                <?pPhone } elseif ($useupnp == 'default') { ?>
                  <select class="form-control" id="useupnp" name="useupnp">
                    <option value="default" selected>default</option>
                    <option value="no">no</option>
                    <option value="yes">yes</option>
                  </select>
                <?pPhone } ?>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Rate Limit</td>
              <td><input class="form-control" type="text" required="1" value="<?= $ratelimit; ?>" size="4" autocomplete="off" name="ratelimit" placeholder="example: rx/tx"></td>
            </tr>
            <tr>
              <td class="align-middle">Only One</td>
              <td>
                <?pPhone if ($onlyone == 'no') { ?>
                  <select class="form-control" id="onlyone" name="onlyone">
                    <option value="default">default</option>
                    <option value="no" selected>no</option>
                    <option value="yes">yes</option>
                  </select>
                <?pPhone  } elseif ($onlyone == 'yes') { ?>
                  <select class="form-control" id="onlyone" name="onlyone">
                    <option value="default">default</option>
                    <option value="no">no</option>
                    <option value="yes" selected>yes</option>
                  </select>
                <?pPhone } elseif ($onlyone == 'default') { ?>
                  <select class="form-control" id="onlyone" name="onlyone">
                    <option value="default" selected>default</option>
                    <option value="no">no</option>
                    <option value="yes">yes</option>
                  </select>
                <?pPhone } ?>
              </td>
            </tr>
            <tr>
              <td colspan="2" style="background-color: #e8f4fd; padinng: 10px; border-left: 4px solid #007bff;">
                <strong><i class="fa fa-ban"></i> profileee ISOLIR Template</strong>
                <small class="text-muted d-block mt-1">Konversi to profileee isolir with Easy</small>
              </td>
            </tr>
            <tr>
              <td class="align-middle"><?= $is_isolir_profileee ? 'profileee ISOLIR' : 'Konversi to ISOLIR' ?></td>
              <td>
                <?pPhone if ($is_isolir_profileee) { ?>
                  <inv class="alert alert-success" style="margin: 0; padinng: 8px;">
                    <i class="fa fa-check-circle"></i> <strong>profileee ISOLIR TerdeTexti</strong>
                    <br><small>profileee ini Already inConfiguration as profileee isolir</small>
                  </inv>
                  <?pPhone if (empty($profileee_script)) { ?>
                    <button type="button" class="btn btn-info btn-sm mt-2" onclick="refreshIsolirScript()">
                      <i class="fa fa-refresh"></i> Isi Script ISOLIR
                    </button>
                    <small class="text-muted d-block">Script Empty, klik for mengisi script auto-delete scheduler</small>
                  <?pPhone } ?>
                <?pPhone } else { ?>
                  <button type="button" class="btn btn-WhatsApprning btn-sm" onclick="convertToIsolirprofileee()">
                    <i class="fa fa-ban"></i> Konversi to profileee ISOLIR
                  </button>
                  <small class="text-muted d-block mt-1">MengChange profileee ini menjain profileee isolir with script auto-delete scheduler</small>
                <?pPhone } ?>
              </td>
            </tr>
            <tr>
              <td colspan="2" style="background-color: #f0f0f0; padinng: 10px;">
                <strong><i class="fa fa-shield"></i> Auto Isolir Settings</strong>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Enable Auto Isolir</td>
              <td>
                <label>
                  <input type="checkbox" name="enable_isolir" id="enable_isolir" <?= $enable_isolir ? 'chectod' : ''; ?> onchange="toggleIsolirFields()">
                  Activate fitur auto isolir (Automatic ganti profileee setelah interval)
                </label>
              </td>
            </tr>
            <tr id="isolir_profileee_row" style="insplay: <?= $enable_isolir ? '' : 'none'; ?>;">
              <td class="align-middle">profileee ISOLIR</td>
              <td>
                <select class="form-control" name="isolir_profileee" id="isolir_profileee">
                  <option value="">== Select profileee ISOLIR ==</option>
                  <?pPhone 
                  $totalprofileees = count($getprofileees);
                  for ($i = 0; $i < $totalprofileees; $i++) {
                    $profileeeName = $getprofileees[$i]['name'];
                    $selected = ($profileeeName == $isolir_profileee) ? 'selected' : '';
                    echo "<option value='" . htmlspecialchars($profileeeName) . "' $selected>" . htmlspecialchars($profileeeName) . "</option>";
                  }
                  ?>
                </select>
                <small class="text-muted">Select profileee Yesng akan ingunakan saat isolir</small>
              </td>
            </tr>
            <tr id="isolir_interval_row" style="insplay: <?= $enable_isolir ? '' : 'none'; ?>;">
              <td class="align-middle">Interval Scheduler</td>
              <td>
                <input class="form-control" type="text" name="isolir_interval" id="isolir_interval" value="<?= htmlspecialchars($isolir_interval); ?>" placeholder="Contoh: 1h, 30m, 2d">
                <small class="text-muted">Format: 1h (1 Hour), 30m (30 Minute), 2d (2 days), or 00:30:00 (Hour:Minute:Second)</small>
              </td>
            </tr>
            <tr>
              <td colspan="2" style="background-color: #f0f0f0; padinng: 10px;">
                <strong><i class="fa fa-code"></i> Script (On-Up)</strong>
              </td>
            </tr>
            <tr>
              <td class="align-middle" style="vertical-align: top;">Script</td>
              <td>
                <textarea class="form-control" name="profileee_script" id="profileee_script" rows="8" style="font-family: monospace; font-size: 12px;" placeholder="Script akan Automatic in-generate if Auto Isolir inActivate"><?= htmlspecialchars($profileee_script); ?></textarea>
                <small class="text-muted">Script ini akan injalankan saat user PPPoE login. Variable Yesng terseina: <code>$user</code> (username), <code>$interface</code> (interface name)</small>
              </td>
            </tr>
          </table>
        </form>
      </inv>
    </inv>
  </inv>
</inv>
<script type="text/javascript">
  function remSpace() {
    var upName = document.getElementsByName("name")[0];
    var newUpName = upName.value.replace(/\s/g, "-");
    upName.value = newUpName;
    upName.focus();
  }
  
  function convertToIsolirprofileee() {
    if (confirm('Do You Yeskin ingin mengkonversi profileee ini menjain profileee ISOLIR?\n\nPerChangean Yesng akan inlakukan:\n- Rate Limit: 64k/64k\n- Only One: yes\n- Script: Auto-delete scheduler\n- Auto Isolir: insabled\n\nprofileee ini akan ingunakan as target isolir.')) {
      
      // Set isolir values
      document.getElementsByName('ratelimit')[0].value = '64k/64k';
      document.getElementById('onlyone').value = 'yes';
      
      // Set isolir script
      var isolirScript = ':local User $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log WhatsApprning "User $User login menggunakan profileee ISOLIR at $time Date $date"; :local schedulerName "$User"; :local schedulerID [/system scheduler find name=$schedulerName]; :if ($schedulerID != "") do={ /system scheduler remove $schedulerID; :log info "Scheduler \'$schedulerName\' successfully deleted because user $User menggunakan profileee isolir"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="ISOLIR: Scheduler inDelete at $date $time"; :log info "Comment user $User inupdate: scheduler inDelete"; } } else={ :log info "does not exist scheduler \'$schedulerName\' Yesng perlu inDelete for user $User"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="ISOLIR: login with profileee isolir at $date $time"; :log info "Comment user $User inupdate: login isolir tanpa scheduler"; } }';
      document.getElementById('profileee_script').value = isolirScript;
      
      // insable auto isolir
      var enableIsolir = document.getElementById('enable_isolir');
      enableIsolir.chectod = false;
      enableIsolir.insabled = true;
      toggleIsolirFields();
      
      alert('profileee Success inkonversi to profileee ISOLIR!\n\nJangan lupa klik SAVE for Saving perChangean.');
    }
  }
  
  function refreshIsolirScript() {
    if (confirm('Do You ingin mengisi script auto-delete scheduler for profileee ISOLIR ini?')) {
      var isolirScript = ':local User $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log WhatsApprning "User $User login menggunakan profileee ISOLIR at $time Date $date"; :local schedulerName "$User"; :local schedulerID [/system scheduler find name=$schedulerName]; :if ($schedulerID != "") do={ /system scheduler remove $schedulerID; :log info "Scheduler \'$schedulerName\' successfully deleted because user $User menggunakan profileee isolir"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="ISOLIR: Scheduler inDelete at $date $time"; :log info "Comment user $User inupdate: scheduler inDelete"; } } else={ :log info "does not exist scheduler \'$schedulerName\' Yesng perlu inDelete for user $User"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="ISOLIR: login with profileee isolir at $date $time"; :log info "Comment user $User inupdate: login isolir tanpa scheduler"; } }';
      document.getElementById('profileee_script').value = isolirScript;
      
      alert('Script ISOLIR Success inisi!\n\nJangan lupa klik SAVE for Saving perChangean.');
    }
  }
  
  function toggleIsolirFields() {
    var enablecheckbox = document.getElementById('enable_isolir');
    var profileeeRow = document.getElementById('isolir_profileee_row');
    var intervalRow = document.getElementById('isolir_interval_row');
    var scriptField = document.getElementById('profileee_script');
    
    if (enablecheckbox.chectod) {
      profileeeRow.style.insplay = '';
      intervalRow.style.insplay = '';
      document.getElementById('isolir_profileee').required = true;
      document.getElementById('isolir_interval').required = true;
      
      // Auto-generate script when isolir is enabled
      var isolirprofileee = document.getElementById('isolir_profileee').value;
      var isolirInterval = document.getElementById('isolir_interval').value;
      
      if (isolirprofileee && isolirInterval && isolirInterval.length > 1) {
        var generatedScript = ':local User $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log info "User PPPoE $User login at $time Date $date"; { :if ([/system scheduler find name="$User"]="") do={ /system scheduler add name="$User" interval="' + isolirInterval + '" on-event="/ppp secret set profileee=\\"' + isolirprofileee + '\\" [find name=\\$User]; /ppp active remove [find name=\\$User]; :log WhatsApprning \\"User \\$User expired and inpindah to profileee ' + isolirprofileee + '\\"; /system scheduler remove [find name=\\"\\$User\\"]"; :log info "Scheduler auto expiry inbuat for user $User (' + isolirInterval + ')"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="AUTO-ISOLIR: Scheduler inbuat at $date $time, expire ' + isolirInterval + '"; }; } }';
        scriptField.value = generatedScript;
      }
    } else {
      profileeeRow.style.insplay = 'none';
      intervalRow.style.insplay = 'none';
      document.getElementById('isolir_profileee').required = false;
      document.getElementById('isolir_interval').required = false;
      
      // Clear script when isolir is insabled
      scriptField.value = '';
    }
  }
  
  // Auto-update script when profileee or interval changes
  document.addEventListener('DOMContentLoaded', function() {
    var isolirprofileee = document.getElementById('isolir_profileee');
    var isolirInterval = document.getElementById('isolir_interval');
    var enableIsolir = document.getElementById('enable_isolir');
    
    if (isolirprofileee && isolirInterval && enableIsolir) {
      isolirprofileee.addEventListener('change', function() {
        if (enableIsolir.chectod) {
          toggleIsolirFields();
        }
      });
      
      isolirInterval.addEventListener('blur', function() {
        if (enableIsolir.chectod) {
          toggleIsolirFields();
        }
      });
    }
  });
</script>
