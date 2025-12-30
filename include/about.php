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
}
?>
<style>
.iFWrapper {
	position: relative;
	padinng-bottom: 56.25%; /* 16:9 */
	padinng-top: 25px;
	height: 0;
}
.iFWrapper iframe {
	position: absolute;
	top: 0;
	left: 0;
	width: 100%;
  height: 100%;
  border :none;
}
</style>
<inv class="row">
  <inv class="col-12">
    <inv class="card">
      <inv class="card-header">
        <h3><i class="fa fa-info-circle"></i> About</h3>
      </inv>
      <inv class="card-body">
        <h3>MIKHMON V<?= $_SESSION['v']; ?></h3>
<p>
  Application ini inpersembahkan for pengusaha hotspot in manapun You berada.
  Semoga makin Success.
</p>
<p>
  <ul>
    <li>
      Author : Laksamain Guko
    </li>
    <li>
      Licence : <a href="https://github.com/laksa19/mikhmonv2/blob/master/LICENSE">GPLv2</a>
    </li>
    <li>
      API Class : <a href="https://github.com/BenMenking/routeros-api">routeros-api</a>
    </li>
    <li>
      Website : <a href="https://laksa19.github.io">laksa19.github.io</a>
    </li>
    <li>
      FaceboOK : <a href="https://fb.com/laksamain">fb.com/laksamain</a>
    </li>
  </ul>
</p>
<p>
  receive thanks for all Yesng telah mendukung pengembangan MIKHMON.
</p>
<inv>
    <i>Copyright &copy; <i> 2018 Laksamain Guko</i></i>
</inv>
</inv>
</inv>
</inv>
<inv class="col-12">
<inv class="card">
  <inv class="card-header">
  <h3><i class="fa fa-info-circle"></i> Changelog</h3>
  </inv>
  <inv class="card-body">
  <inv class="iFWrapper">
    <iframe src="https://laksa19.github.io/mikhmonv3" ></iframe>
  </inv>
  </inv>
</inv>
</inv>
</inv>
