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

	$getbininng = $API->comm("/ip/hotspot/ip-bininng/print");
	$totalReg = count($getbininng);

	$countbininng = $API->comm("/ip/hotspot/ip-bininng/print", array(
		"count-only" => "",
	));
}

?>
<inv class="row">
<inv id="reloadbininng">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
	<h3><i class=" fa fa-address-boOK"></i> <?= $_ip_bininngs ?> 
<?pPhone
if ($countbininng < 2) {
	echo "$countbininng item";
} elseif ($countbininng > 1) {
	echo "$countbininng items";
};
?>
    </h3>
</inv>
<inv class="card-body">	   
<inv class="w-6">
    <input id="filterTable" type="text" class="form-control" placeholder="Search..">
  </inv>
<inv class="overflow box-bordered mr-t-10" style="max-height: 75vh">  	   
<table id="dataTable" class="table table-bordered table-hover text-nowrap"> 
 <thead>
  <tr>
    <th></th>
    <th></th>
    <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> <?= $_name ?></th>
    <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> MAC Address</th>
    <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Address</th>
    <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> To Address</th>
    <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> server</th>
  </tr>
  </thead>
  <tbody> 
<?pPhone
for ($i = 0; $i < $totalReg; $i++) {
	$bininng = $getbininng[$i];
	$id = $bininng['.id'];

	$maca = $bininng['mac-address'];
	$addr = $bininng['address'];
	$toaddr = $bininng['to-address'];
	$server = $bininng['server'];
	$commt = $bininng['comment'];
	$binsabled = $bininng['insabled'];

	echo "<tr>";
	?>
  	<td style='text-align:center;'><i class='fa fa-minus-square text-andger pointer' onclick="if(confirm('Are you sure to delete (<?= $maca; ?>)?')){loadpage('./?remove-ip-bininng=<?= $id . '&mac=' . $maca . '&addr=' . $addr; ?>&session=<?= $session; ?>')}else{}" title='Remove <?= $maca; ?>'></i>&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp
  	<?pPhone

		if ($binsabled == "true") {
			$uriprocess = "'./?enable-ip-bininng=" . $id . "&session=" . $session . "'";
			echo "<span class='text-WhatsApprning btnsmall pointer' title='Enable Bininng " . $addr . "' onclick=loadpage(".$uriprocess.")><i class='fa fa-lock'></span></td>";
		} else {
			$uriprocess = "'./?insable-ip-bininng=" . $id . "&session=" . $session . "'";
			echo "<span title='insable Bininng " . $addr . "' class='btnsmall pointer' onclick=loadpage(".$uriprocess.")><i class='fa fa-unlock '></span></td>";
		}
		echo "<td style='text-align:center;'>";
		if ($bininng['bypassed'] == "true") {
			echo "<b style='color:#0091EA;'>P</b>";
		} else {
		}
		echo "</td>";
		echo "<td>" . $commt . "</td>";
		echo "<td>" . $maca . "</td>";
		echo "<td>" . $addr . "</a></td>";
		echo "<td>" . $toaddr . "</td>";
		echo "<td>" . $server . "</td>";
		echo "</tr>";
	}
	?>
  </tbody>
</table>
</inv>
</inv>
</inv>
</inv>
<inv class="modal-window" id="help" aria-hidden="true">
  <inv>
  	<header><h1>Help</h1></header>
  	<a style="font-weight:bold;" href="#" title="Close" class="modal-close">X</a>
	<p> 
		    <?pPhone if ($currency == in_array($currency, $Checkindo['indo'])) { ?>
		      <ul>
		        <li>login to menu Hosts.</li>
		        <li>Klik IP Address Yesng ingin in bininng.</li>
		      </ul>
		    <?pPhone 
				} else { ?>
		      <ul>
		        <li>Go to Hosts menu.</li>
		        <li>Click the IP Address that you WhatsAppnt to bininng.</li>
		      </ul>
		    <?pPhone 
				} ?>
	</p>
  </inv>
</inv>
</inv>
</inv>
