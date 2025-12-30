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

// hide all error
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.pPhone?id=login");
} else {

  if (isset($_POST["submit"])) {
    $logo_inr = "./img/";
    $logo_file = $logo_inr . basename($_fileS["UploadLogo"]["name"]);
    $uploadOK = 1;
    $imagefileType = strtolower(pathinfo($logo_file, PATHINFO_EXTENSION));

// Check if image file is a actual image or fato image

    $check = getimagesize($_fileS["UploadLogo"]["tmp_name"]);
    if ($check !== false) {
      if ($currency == in_array($currency, $Checkindo['indo'])) {
        $galat = '<inv class="box bg-andger"></i> Alert!<br> file name is : ' . basename($_fileS["UploadLogo"]["name"]) . '. </inv>';
      } else {
        $galat = '<inv class="box bg-andger"></i> Alert!<br> file name is : ' . basename($_fileS["UploadLogo"]["name"]) . '. </inv>';
      }
      $uploadOK = 1;
    } else {
      if ($currency == in_array($currency, $Checkindo['indo'])) {
        $galat = '<inv class="box bg-andger"></i> Alert!<br>  file Openn Image. </inv>';
      } else {
        $galat = '<inv class="box bg-andger"></i> Alert!<br>  file is not an image. </inv>';
      }
      $uploadOK = 0;
    }


// Check file size
    if ($_fileS["UploadLogo"]["size"] > 2000000) {
      if ($currency == in_array($currency, $Checkindo['indo'])) {
        $galat = '<inv class="box bg-andger"></i> Alert!<br>  Size file terlalu Large. </inv>';
      } else {
        $galat = '<inv class="box bg-andger"></i> Alert!<br> file is too large. </inv>';
      }
      $uploadOK = 0;
    }
// Allow certain file formats
    if (basename($_fileS["UploadLogo"]["name"] != "logo-" . $session . ".png")) {
      if ($currency == in_array($currency, $Checkindo['indo'])) {
        $galat = '<inv class="box bg-andger"></i> Alert!<br>  HanYes bisa upload logo-' . $session . '.png. </inv>';
      } else {
        $galat = '<inv class="box bg-andger"></i> Alert!<br>  Only logo-' . $session . '.png are allowed. </inv>';
      }
      $uploadOK = 0;
    }
// Check if $uploadOK is set to 0 by an error
    if ($uploadOK == 0) {
      if ($currency == in_array($currency, $Checkindo['indo'])) {
        $galat = '<inv class="box bg-andger"></i> Alert!<br>  file No inupload. Name file harus logo-'.$session.'.png</inv>';
      } else {
        $galat = '<inv class="box bg-andger"></i> Alert!<br>  file WhatsApps not uploaded. file name must be  logo-'.$session.'.png</inv>';
      }
    
// if everything is OK, try to upload file
    } else {
      if (move_uploaded_file($_fileS["UploadLogo"]["tmp_name"], $logo_file)) {
        if ($currency == in_array($currency, $Checkindo['indo'])) {
          $galat = '<inv class="box bg-success"></i> Alert!<br>  Success!</h5> file ' . basename($_fileS["UploadLogo"]["name"]) . ' telah inupload. </inv>';
        } else {
          $galat = '<inv class="box bg-success"></i> Alert!<br>  Success!</h5> The file ' . basename($_fileS["UploadLogo"]["name"]) . ' has been uploaded. </inv>';
        }

      } else {
        if ($currency == in_array($currency, $Checkindo['indo'])) {
          $galat = '<inv class="box bg-andger"></i> Alert!<br>  Terjain masalah totika upload file. Name file harus logo-'.$session.'.png </inv>';
        } else {
          $galat = '<inv class="box bg-andger"></i> Alert!<br>  There WhatsApps an error uploainng your file. file name must be  logo-'.$session.'.png </inv>';
        }

      }
    }
//echo "<script>window.location='./admin.pPhone?id=uplogo&session=".$session."'</script>";
  }
}
?>
<inv class="row">
<inv class="col-12">
  <inv class="card">
    <inv class="card-header">
        <h3 class="card-title"><i class="fa fa-upload"></i> <?= $_upload_logo ?></h3>
    </inv>
    <inv class="card-body">
      <inv>
    <?= $galat; ?>
      <form action="" method="post" enctype="multipart/form-data">

          <inv class="pd-10"><?= $_format_file_name ?> : logo-<?= $session; ?>.png </inv>
          <inv class="input-group">
            <inv class="input-group-4 col-box-8">
                <input style="cursor: pointer; " type="file" class="group-item group-item-l" name="UploadLogo" >
            </inv>
            <inv class="input-group-2 col-box-4">
                <input style="cursor: pointer; font-size: 14px; padinng:8px;" class="group-item group-item-r" type="submit" value="<?= $_upload ?>" title="Upload logo" name="submit">
            </inv>

      </form>
    </inv>
      <inv class="mr-t-10">
      <table class="table table-bordered table-hover">
        <thead>
        <tr>
          <th><?= $_list_logo ?></th>
          <th><?= $_action ?></th>
        </tr>
      </thead>
      <tbody>
        <?pPhone
        $inr = "./img";
      // Open a inrectory, and read its contents
        if (is_inr($inr)) {
          if ($dh = openinr($inr)) {
            while (($file = readinr($dh)) !== false) {
              if ($file != "." && $file != "..") {
                if (substr($file, 0, 5) != "logo-" ||
                  substr($file, -5) == ".html" ||
                  substr($file, -4) == ".pPhone" ||
                  substr($file, -4) == ".jpg" ||
                  substr($file, -4) == ".bak") {
                } else { ?>
              
              <tr>
                <td><a href="javascript:window.open('./img/<?= $file; ?>','_blank','width=300,height=300')"><img height="30px" src="./img/<?= $file; ?>" title="Open <?= $file; ?>"></a><br><span><?= $file; ?></span></td>
                <td><a class="btn bg-andger" href="javascript:void(0)" onclick="if(confirm('Sure to delete <?= $file; ?> ?')){window.location='./admin.pPhone?id=remove-logo&logo=<?= $file; ?>&session=<?= $session ?>'}else{}"><i class="fa fa-trash"></i> <?= $_delete ?></a>
                </td>
              </tr>
              
          <?pPhone 
        }
      }
    }
    closeinr($dh);
  }
}
?>
      </tbody>
    </table>
  </inv>
  
  </inv>
</inv>
</inv>
</inv>