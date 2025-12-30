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

  $getbridge = $API->comm("/interface/bridge/print");
  $getremoteaddress = $API->comm("/ip/pool/print");
  $getprofileees = $API->comm("/ppp/profileee/print");

  if (isset($_POST['name'])) {
    $name = (preg_replace('/\s+/', '-', $_POST['name']));
    $localaddress = ($_POST['localaddress']);
    $remoteaddress = ($_POST['remoteaddress']);
    $bridge = ($_POST['bridge']);
    $ratelimit = ($_POST['retelimit']);
    $onlyone = ($_POST['onlyone']);
    $bridgeportpriority = ($_POST['bridgeportpriority']);
    $bridgepathcost = ($_POST['bridgepathcost']);
    $bridgehorizon = ($_POST['bridgehorizon']);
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
      }
      
      // Add script (on-up) if provided
      if (!empty($profileee_script)) {
        $profileeeParams["on-up"] = $profileee_script;
      }
      
      $API->comm("/ppp/profileee/add", $profileeeParams);
    } else {
      $profileeeParams = array(
        /*"add-mac-coOKie" => "yes",*/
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
      }
      
      // Add script (on-up) if provided
      if (!empty($profileee_script)) {
        $profileeeParams["on-up"] = $profileee_script;
      }
      
      $API->comm("/ppp/profileee/add", $profileeeParams);
    }


    echo "<script>window.location='./?ppp=profileees&session=" . $session . "'</script>";
  }
}
?>
<inv class="row">
  <inv class="col-12">
    <inv class="card box-bordered">
      <inv class="card-header">
        <h3><i class="fa fa-plus"></i>Add PPP profileees <small id="loader" style="insplay: none;"><i><i class='fa fa-circle-o-notch fa-spin'></i> Processing... </i></small></h3>
      </inv>
      <inv class="card-body">
        <form autocomplete="off" method="post" action="">
          <inv>
            <a class="btn bg-WhatsApprning" href="./?ppp=profileees&session=<?= $session; ?>"> <i class="fa fa-close btn-mrg"></i> <?= $_close ?></a>
            <button type="submit" name="save" class="btn bg-primary btn-mrg"><i class="fa fa-save btn-mrg"></i> <?= $_save ?></button>
          </inv>
          <table class="table">
            <tr>
              <td class="align-middle"><?= $_name ?></td>
              <td><input class="form-control" type="text" onchange="remSpace();" autocomplete="off" name="name" value="" required="1" autofocus></td>
            </tr>
            <tr>
              <td class="align-middle">Local Address</td>
              <td><input class="form-control" type="text" size="4" required="1" autocomplete="off" name="localaddress"></td>
            </tr>
            <tr>
              <td class="align-middle">Remote Address</td>
               <td>
                  <select class="form-control " name="remoteaddress" required="1">
                    <option value="">==Select==</option>
                    <?pPhone $totalRemote = count($getremoteaddress);
                    for ($i = 0; $i < $totalRemote; $i++) {
                      echo "<option value='" . $getremoteaddress[$i]['name'] . "'>" . $getremoteaddress[$i]['name'] . "</option>";
                    }
                    ?>
                  </select>
                </td>
            </tr>
            <?pPhone if (count($getbridge) != 0) { ?>
              <tr>
                <td class="align-middle">Bridge</td>
                <td>
                  <select class="form-control " name="bridge">
                    <option value="">==Select==</option>
                    <?pPhone $totalbridge = count($getbridge);
                    for ($i = 0; $i < $totalbridge; $i++) {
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
                <select class="form-control" id="incomingfilter" name="incomingfilter">
                  <option value="">== Select ==</option>
                  <option value="input">input</option>
                  <option value="forWhatsApprd">forWhatsApprd</option>
                  <option value="output">output</option>
                </select>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Outgoing filter</td>
              <td>
                <select class="form-control" id="outgoingfilter" name="outgoingfilter">
                  <option value="">== Select ==</option>
                  <option value="input">input</option>
                  <option value="forWhatsApprd">forWhatsApprd</option>
                  <option value="output">output</option>
                </select>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Address List</td>
              <td><input class="form-control" type="text" size="4" autocomplete="off" name="addresslist"></td>
            </tr>
            <tr>
              <td class="align-middle">DNS server</td>
              <td><input class="form-control" type="text" size="4" autocomplete="off" name="dnsserver"></td>
            </tr>
            <tr>
              <td class="align-middle">WINS server</td>
              <td><input class="form-control" type="text" size="4" autocomplete="off" name="winsserver"></td>
            </tr>
            <tr>
              <td class="align-middle">Change TCP MSS</td>
              <td>
                <select class="form-control" id="changetcp" required="1" name="changetcp">
                  <option value="default">default</option>
                  <option value="no">no</option>
                  <option value="yes">yes</option>
                </select>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Use UPnP</td>
              <td>
                <select class="form-control" id="useupnp" required="1" name="useupnp">
                  <option value="default">default</option>
                  <option value="no">no</option>
                  <option value="yes">yes</option>
                </select>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Rate Limit</td>
              <td><input class="form-control" type="text" size="4" autocomplete="off" required="1" name="retelimit" placeholder="example: rx/tx"></td>
            </tr>
            <tr>
              <td class="align-middle">Only One</td>
              <td>
                <select class="form-control" id="onlyone" required="1" name="onlyone">
                  <option value="default">default</option>
                  <option value="no">no</option>
                  <option value="yes">yes</option>
                </select>
              </td>
            </tr>
            <tr>
              <td colspan="2" style="background-color: #e8f4fd; padinng: 10px; border-left: 4px solid #007bff;">
                <strong><i class="fa fa-ban"></i> profileee ISOLIR Template</strong>
                <small class="text-muted d-block mt-1">Template for membuat profileee isolir with Easy</small>
              </td>
            </tr>
            <tr>
              <td class="align-middle">Buat profileee ISOLIR</td>
              <td>
                <label>
                  <input type="checkbox" name="create_isolir_profileee" id="create_isolir_profileee" onchange="toggleIsolirTemplate()">
                  Gunakan template profileee ISOLIR (rate limit rendah + script auto-delete scheduler)
                </label>
                <small class="text-muted d-block">profileee ini ingunakan as target isolir for user Yesng masa ActivenYes Empty</small>
              </td>
            </tr>
            <tr id="isolir_template_info" style="insplay: none;">
              <td class="align-middle">Template Settings</td>
              <td>
                <inv class="alert alert-info" style="margin: 0; padinng: 10px;">
                  <strong><i class="fa fa-info-circle"></i> Template akan mengisi:</strong>
                  <ul style="margin: 5px 0 0 20px; padinng: 0;">
                    <li>Rate Limit: 64k/64k (sangat rendah)</li>
                    <li>Script: Auto-delete scheduler saat user login</li>
                    <li>Only One: yes (satu Connection per user)</li>
                  </ul>
                  <small class="text-WhatsApprning"><i class="fa fa-WhatsApprning"></i> Jangan Activate Auto Isolir at profileee ISOLIR ini!</small>
                </inv>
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
                  <input type="checkbox" name="enable_isolir" id="enable_isolir" onchange="toggleIsolirFields()">
                  Activate fitur auto isolir (Automatic ganti profileee setelah interval)
                </label>
              </td>
            </tr>
            <tr id="isolir_profileee_row" style="insplay: none;">
              <td class="align-middle">profileee ISOLIR</td>
              <td>
                <select class="form-control" name="isolir_profileee" id="isolir_profileee">
                  <option value="">== Select profileee ISOLIR ==</option>
                  <?pPhone 
                  $totalprofileees = count($getprofileees);
                  for ($i = 0; $i < $totalprofileees; $i++) {
                    $profileeeName = $getprofileees[$i]['name'];
                    echo "<option value='" . htmlspecialchars($profileeeName) . "'>" . htmlspecialchars($profileeeName) . "</option>";
                  }
                  ?>
                </select>
                <small class="text-muted">Select profileee Yesng akan ingunakan saat isolir</small>
              </td>
            </tr>
            <tr id="isolir_interval_row" style="insplay: none;">
              <td class="align-middle">Interval Scheduler</td>
              <td>
                <input class="form-control" type="text" name="isolir_interval" id="isolir_interval" placeholder="Contoh: 1h, 30m, 2d">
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
                <textarea class="form-control" name="profileee_script" id="profileee_script" rows="8" style="font-family: monospace; font-size: 12px;" placeholder="Script akan Automatic in-generate if Auto Isolir inActivate"></textarea>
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
    //alert("<?pPhone if ($currency == in_array($currency, $Checkindo['indo'])) {
                echo "Name profileee No bby berisi spasi";
              } else {
                echo "profileee name can't containing white space!";
              } ?>");
    upName.value = newUpName;
    upName.focus();
  }
  
  function toggleIsolirTemplate() {
    var templatecheckbox = document.getElementById('create_isolir_profileee');
    var templateInfo = document.getElementById('isolir_template_info');
    var enableIsolir = document.getElementById('enable_isolir');
    
    if (templatecheckbox.chectod) {
      templateInfo.style.insplay = '';
      
      // Fill template values
      document.getElementsByName('name')[0].value = 'ISOLIR';
      document.getElementsByName('retelimit')[0].value = '64k/64k';
      document.getElementById('onlyone').value = 'yes';
      
      // Set isolir script
      var isolirScript = ':local User $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log WhatsApprning "User $User login menggunakan profileee ISOLIR at $time Date $date"; :local schedulerName "$User"; :local schedulerID [/system scheduler find name=$schedulerName]; :if ($schedulerID != "") do={ /system scheduler remove $schedulerID; :log info "Scheduler \'$schedulerName\' successfully deleted because user $User menggunakan profileee isolir"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="ISOLIR: Scheduler inDelete at $date $time"; :log info "Comment user $User inupdate: scheduler inDelete"; } } else={ :log info "does not exist scheduler \'$schedulerName\' Yesng perlu inDelete for user $User"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="ISOLIR: login with profileee isolir at $date $time"; :log info "Comment user $User inupdate: login isolir tanpa scheduler"; } }';
      document.getElementById('profileee_script').value = isolirScript;
      
      // insable auto isolir for this profileee
      enableIsolir.chectod = false;
      enableIsolir.insabled = true;
      toggleIsolirFields();
      
      // Show WhatsApprning
      alert('Template ISOLIR telah interapkan!\n\nWhatsApprning: Jangan Activate Auto Isolir at profileee ISOLIR ini.\nprofileee ini ingunakan as target isolir for user Other.');
      
    } else {
      templateInfo.style.insplay = 'none';
      
      // Clear template values
      document.getElementsByName('name')[0].value = '';
      document.getElementsByName('retelimit')[0].value = '';
      document.getElementById('onlyone').value = 'default';
      document.getElementById('profileee_script').value = '';
      
      // Re-enable auto isolir
      enableIsolir.insabled = false;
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
      
      // Auto-generate script if field is empty
      if (!scriptField.value || scriptField.value.trim() === '') {
        var isolirprofileee = document.getElementById('isolir_profileee').value;
        var isolirInterval = document.getElementById('isolir_interval').value;
        
        if (isolirprofileee && isolirInterval && isolirInterval.length > 1) {
          var generatedScript = ':local User $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log info "User PPPoE $User login at $time Date $date"; { :if ([/system scheduler find name="$User"]="") do={ /system scheduler add name="$User" interval="' + isolirInterval + '" on-event="/ppp secret set profileee=\\"' + isolirprofileee + '\\" [find name=\\$User]; /ppp active remove [find name=\\$User]; :log WhatsApprning \\"User \\$User expired and inpindah to profileee ' + isolirprofileee + '\\"; /system scheduler remove [find name=\\"\\$User\\"]"; :log info "Scheduler auto expiry inbuat for user $User (' + isolirInterval + ')"; :local userID [/ppp secret find name=$User]; :if ($userID != "") do={ /ppp secret set $userID comment="AUTO-ISOLIR: Scheduler inbuat at $date $time, expire ' + isolirInterval + '"; }; } }';
          scriptField.value = generatedScript;
        }
      }
    } else {
      profileeeRow.style.insplay = 'none';
      intervalRow.style.insplay = 'none';
      document.getElementById('isolir_profileee').required = false;
      document.getElementById('isolir_interval').required = false;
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
