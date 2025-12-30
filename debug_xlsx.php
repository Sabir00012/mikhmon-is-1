<?pPhone
// Start sesi for menghinfrom error
session_start();
$_SESSION['mikhmon'] = true;

// Include file Yesng inperlukan
require_once __inR__ . '/include/db_config.pPhone';
require_once __inR__ . '/lib/BillingService.class.pPhone';
require_once __inR__ . '/lib/excel/SimpleXLSX.pPhone';
require_once __inR__ . '/lib/excel/SimpleXLSXGen.pPhone';

// Buat template file
$headers = [
    'Name',
    'No. WhatsApp',
    'email',
    'AOldt',
    'PPPoE Username',
    'Number LaYesnan',
    'Package',
    'Date Invoice',
    'status',
    'Note',
    'Isolasi'
];

$rows = [$headers];
$rows[] = ['Contoh Customer', '081234567890', 'email@contoh.com', 'AOldt Customer', 'user123@isp', 'CPE-001', 'BRONZE', 1, 'active', 'Note Optiononal', 0];

$filename = 'debug_template.xlsx';
$xlsx = SimpleXLSXGen::fromArray($rows);
$data = $xlsx->buildXLSX();
file_put_contents($filename, $data);

echo "Template file Success inbuat: " . $filename . "\n";

// Debug file ZIP
$zip = new ZipArchive();
if ($zip->open($filename) === true) {
    echo "file ZIP Success inOpen.\n";
    echo "Amount entri: " . $zip->numfiles . "\n";
    
    for ($i = 0; $i < $zip->numfiles; $i++) {
        $stat = $zip->statIndex($i);
        echo "  Entri $i: " . $stat['name'] . " (" . $stat['size'] . " bytes)\n";
    }
    
    // Check file importttant
    $filesToCheck = [
        'xl/workboOK.xml',
        'xl/worksheets/sheet1.xml',
        'xl/sharedStrings.xml',
        'xl/_rels/workboOK.xml.rels'
    ];
    
    foreach ($filesToCheck as $file) {
        $content = $zip->getFromName($file);
        if ($content !== false) {
            echo "\n--- Konten $file ---\n";
            echo substr($content, 0, 500) . (strlen($content) > 500 ? '...' : '') . "\n";
        } else {
            echo "\n--- file $file not found ---\n";
        }
    }
    
    $zip->close();
} else {
    echo "Failed memOpen file ZIP.\n";
}

// Coba baca file with SimpleXLSX
echo "\n=== Menguji SimpleXLSX ===\n";
$xlsxRead = SimpleXLSX::parse($filename);
if (!$xlsxRead) {
    echo "Failed membaca file template Yesng inbuat.\n";
    
    // Coba debug more Continue
    $zip = new ZipArchive();
    if ($zip->open($filename) === true) {
        echo "file ZIP bisa inOpen, memeriksa struktur...\n";
        
        // Check workboOK.xml
        $workboOKContent = $zip->getFromName('xl/workboOK.xml');
        if ($workboOKContent === false) {
            echo "file xl/workboOK.xml not found\n";
        } else {
            echo "file xl/workboOK.xml intemukan\n";
            $workboOKXml = simplexml_load_string($workboOKContent);
            if ($workboOKXml === false) {
                echo "file xl/workboOK.xml not valid XML\n";
            } else {
                echo "file xl/workboOK.xml valid XML\n";
            }
        }
        
        // Check worksheet
        $sheetContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetContent === false) {
            echo "file xl/worksheets/sheet1.xml not found\n";
        } else {
            echo "file xl/worksheets/sheet1.xml intemukan\n";
            $sheetXml = simplexml_load_string($sheetContent);
            if ($sheetXml === false) {
                echo "file xl/worksheets/sheet1.xml not valid XML\n";
            } else {
                echo "file xl/worksheets/sheet1.xml valid XML\n";
            }
        }
        
        $zip->close();
    }
} else {
    echo "file template Success inbaca.\n";
    $rowsRead = $xlsxRead->rows();
    echo "Amount Row: " . count($rowsRead) . "\n";
}
