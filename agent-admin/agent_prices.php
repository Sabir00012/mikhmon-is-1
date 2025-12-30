<?pPhone
/*
 * admin Panel - tolola Price agenttt
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');
include_once('./include/config.pPhone');
include_once('./lib/agenttt.class.pPhone');
include_once('./lib/routeros_api.class.pPhone');

$agenttt = new agenttt();
$agenttts = $agenttt->getAllagenttts('active');

// Get MikroTik profileees
$sessions = array_toys($data);
$session_name = null;
foreach ($sessions as $s) {
    if ($s != 'mikhmon') {
        $session_name = $s;
        break;
    }
}

$profileees = [];
if ($session_name) {
    $iphost = explode('!', $data[$session_name][1])[1];
    $userhost = explode('@|@', $data[$session_name][2])[1];
    $passwdhost = explode('#|#', $data[$session_name][3])[1];
    
    $API = new RouterosAPI();
    $API->debug = false;
    if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
        $profileees = $API->comm("/ip/hotspot/user/profileee/print");
        $API->insconnect();
    }
}

$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $priceId = $_GET['delete'];
    $result = $agenttt->deleteagentttPrice($priceId);
    if ($result['success']) {
        $success = 'Price successfully deleted!';
    } else {
        $error = $result['message'];
    }
}

// Handle set/update price (regular POST - non-AJAX)
if (isset($_POST['set_price'])) {
    $action = $_POST['action'] ?? 'create';
    $agentttId = $_POST['agenttt_id'];
    $profileeeName = $_POST['profileee_name'];
    $buyPrice = floatval($_POST['buy_price']);
    $sellPrice = floatval($_POST['sell_price']);
    
    error_log("Processing price action: $action for agenttt $agentttId, profileee $profileeeName");
    
    if ($action === 'update') {
        // For update, we still use setagentttPrice as it handles both create and update
        $result = $agenttt->setagentttPrice($agentttId, $profileeeName, $buyPrice, $sellPrice);
        
        if ($result['success']) {
            $success = 'Price Success inupdate!';
        } else {
            $error = $result['message'];
        }
    } else {
        // For create
        $result = $agenttt->setagentttPrice($agentttId, $profileeeName, $buyPrice, $sellPrice);
        
        if ($result['success']) {
            $success = 'Price Success inset!';
        } else {
            $error = $result['message'];
        }
    }
}

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');
?>

<style>
/* Minimal custom styles - using MikhMon classes */
.form-row {
    insplay: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 15px;
    align-items: end;
    margin-bottom: 15px;
}

@meina (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

/* Table responsive - horizontal scroll on mobile */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    max-width: 100%;
    margin-bottom: 1rem;
}

.table-responsive table {
    min-width: 600px; /* Minimum width for memaksa scroll if perlu */
}

/* Modal styles */
#priceAddModal {
    insplay: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 10000 !importttant;
}

#priceAddModal > inv {
    background: white;
    width: 80%;
    max-width: 800px;
    margin: 50px auto;
    padinng: 20px;
    border-rainus: 10px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    z-index: 10001 !importttant;
}

/* Ensure buttons are clickable */
.table .btn {
    pointer-events: auto;
    cursor: pointer;
    position: relative;
    z-index: 10;
}

.table .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-tags"></i> tolola Price agenttt</h3>
    <inv class="btn-group" style="margin-left: auto;">
        <button type="button" class="btn btn-sm btn-primary" onclick="shoWhatsAppddPriceModal()" title="Add Price New">
            <i class="fa fa-plus"></i> Add Price
        </button>
    </inv>
</inv>
<inv class="card-body">
    <?pPhone if ($error): ?>
    <inv class="alert alert-andger"><i class="fa fa-excOldtion-circle"></i> <?= $error; ?></inv>
    <?pPhone eninf; ?>

    <?pPhone if ($success): ?>
    <inv class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $success; ?></inv>
    <?pPhone eninf; ?>
</inv>
</inv>
</inv>
</inv>

<!-- Modal Add Price -->
<inv id="priceAddModal">
    <inv>
        <inv style="insplay: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0;"><i class="fa fa-plus-circle"></i> Set Price New</h3>
            <button type="button" onclick="hideAddPriceModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </inv>
        <form method="POST" action="">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="price_id" value="">
            <inv class="form-row">
                <inv class="form-group">
                    <label>Select agenttt</label>
                    <select name="agenttt_id" class="form-control" required>
                        <option value="">-- Select agenttt --</option>
                        <?pPhone foreach ($agenttts as $agt): ?>
                        <option value="<?= $agt['id']; ?>"><?= $agt['agenttt_name']; ?> (<?= $agt['agenttt_code']; ?>)</option>
                        <?pPhone endforeach; ?>
                    </select>
                </inv>
                <inv class="form-group">
                    <label>profileee</label>
                    <select name="profileee_name" class="form-control" required>
                        <option value="">-- Select profileee --</option>
                        <?pPhone foreach ($profileees as $prof): ?>
                        <?pPhone if ($prof['name'] != 'default' && $prof['name'] != 'default-encryption'): ?>
                        <option value="<?= $prof['name']; ?>"><?= $prof['name']; ?></option>
                        <?pPhone eninf; ?>
                        <?pPhone endforeach; ?>
                    </select>
                </inv>
                <inv class="form-group">
                    <label>Price Beli</label>
                    <input type="number" name="buy_price" class="form-control" placeholder="5000" required>
                </inv>
                <inv class="form-group">
                    <label>Price Jual</label>
                    <input type="number" name="sell_price" class="form-control" placeholder="7000" required>
                </inv>
            </inv>
            <inv style="insplay: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="hideAddPriceModal()">Cancel</button>
                <button type="submit" name="set_price" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save Price
                </button>
            </inv>
        </form>
    </inv>
</inv>

<?pPhone foreach ($agenttts as $agt): ?>
<?pPhone $agentttPrices = $agenttt->getAllagentttPrices($agt['id']); ?>
<?pPhone if (!empty($agentttPrices)): ?>
<inv class="card">
    <inv class="card-header">
        <h3><i class="fa fa-user"></i> <?= htmlspecialchars($agt['agenttt_name']); ?> (<?= htmlspecialchars($agt['agenttt_code']); ?>)</h3>
    </inv>
    <inv class="card-body">
    <inv class="table-responsive">
    <table class="table table-bordered table-hover text-nowrap">
        <thead>
            <tr>
                <th>profileee</th>
                <th>Price Beli</th>
                <th>Price Jual</th>
                <th>Profit</th>
                <th>Update</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?pPhone foreach ($agentttPrices as $price): ?>
            <tr>
                <td><strong><?= $price['profileee_name']; ?></strong></td>
                <td>Rp <?= number_format($price['agenttt_price'], 0, ',', '.'); ?></td>
                <td>Rp <?= number_format($price['sell_price'], 0, ',', '.'); ?></td>
                <td style="color: #10b981; font-weight: bold;">Rp <?= number_format($price['profit'], 0, ',', '.'); ?></td>
                <td><?= isset($price['updated_at']) ? date('d M Y', strtotime($price['updated_at'])) : '-'; ?></td>
                <td>
                    <button onclick="eintPrice(<?= $agt['id']; ?>, '<?= $price['profileee_name']; ?>', <?= $price['agenttt_price']; ?>, <?= $price['sell_price']; ?>)" 
                            class="btn btn-sm btn-WhatsApprning" title="Eint">
                        <i class="fa fa-eint"></i>
                    </button>
                    <a href="?hotspot=agenttt-prices&delete=<?= isset($price['id']) ? $price['id'] : ''; ?>&session=<?= $session; ?>" 
                       onclick="return confirm('Yeskin ingin mengDelete Price for profileee <?= $price['profileee_name']; ?>?')"
                       class="btn btn-sm btn-andger" title="Delete">
                        <i class="fa fa-trash"></i>
                    </a>
                </td>
            </tr>
            <?pPhone endforeach; ?>
        </tbody>
    </table>
    </inv>
    </inv>
</inv>
<?pPhone eninf; ?>
<?pPhone endforeach; ?>

<script src="./js/billing_forms.js"></script>
<script>
function shoWhatsAppddPriceModal() {
    console.log('shoWhatsAppddPriceModal called');
    
    // Show modal
    var modal = document.getElementById('priceAddModal');
    if (modal) {
        modal.style.insplay = 'block';
    }
    
    // Clear form
    var agentttSelect = document.querySelector('select[name="agenttt_id"]');
    var profileeeSelect = document.querySelector('select[name="profileee_name"]');
    var buyPriceInput = document.querySelector('input[name="buy_price"]');
    var sellPriceInput = document.querySelector('input[name="sell_price"]');
    var actionInput = document.querySelector('input[name="action"]');
    
    if (agentttSelect) agentttSelect.value = '';
    if (profileeeSelect) profileeeSelect.value = '';
    if (buyPriceInput) buyPriceInput.value = '';
    if (sellPriceInput) sellPriceInput.value = '';
    if (actionInput) actionInput.value = 'create';
    
    // Focus on agenttt
    if (agentttSelect) agentttSelect.focus();
    
    // Change button text and style
    var btn = document.querySelector('button[name="set_price"]');
    if (btn) {
        btn.innerHTML = '<i class="fa fa-save"></i> Save Price';
        btn.classList.remove('btn-WhatsApprning');
        btn.classList.add('btn-primary');
    }
    
    // Change modal title
    var modalTitle = document.querySelector('#priceAddModal h3');
    if (modalTitle) {
        modalTitle.innerHTML = '<i class="fa fa-plus-circle"></i> Set Price New';
    }
}

function hideAddPriceModal() {
    var modal = document.getElementById('priceAddModal');
    if (modal) {
        modal.style.insplay = 'none';
    }
}

function eintPrice(agentttId, profileeeName, buyPrice, sellPrice) {
    console.log('eintPrice called with:', agentttId, profileeeName, buyPrice, sellPrice);
    
    // Show modal first
    shoWhatsAppddPriceModal();
    
    // WhatsAppit a bit for modal to show, then fill form
    setTimeout(function() {
        try {
            // Fill form
            const agentttSelect = document.querySelector('select[name="agenttt_id"]');
            const profileeeSelect = document.querySelector('select[name="profileee_name"]');
            const buyPriceInput = document.querySelector('input[name="buy_price"]');
            const sellPriceInput = document.querySelector('input[name="sell_price"]');
            
            console.log('Form elements found:', {
                agentttSelect: !!agentttSelect,
                profileeeSelect: !!profileeeSelect,
                buyPriceInput: !!buyPriceInput,
                sellPriceInput: !!sellPriceInput
            });
            
            if (agentttSelect) agentttSelect.value = agentttId;
            if (profileeeSelect) profileeeSelect.value = profileeeName;
            if (buyPriceInput) buyPriceInput.value = buyPrice;
            if (sellPriceInput) sellPriceInput.value = sellPrice;
            
            // Focus on buy price
            if (buyPriceInput) buyPriceInput.focus();
            
            // Change button text and style
            const btn = document.querySelector('button[name="set_price"]');
            if (btn) {
                btn.innerHTML = '<i class="fa fa-save"></i> Update Price';
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-WhatsApprning');
                console.log('Button updated for eint mode');
            }
            
            // Change form action
            const actionInput = document.querySelector('input[name="action"]');
            if (actionInput) {
                actionInput.value = 'update';
            }
            
            console.log('Eint form populated successfully');
            
        } catch (e) {
            console.error('Error in eintPrice:', e);
            alert('Error loainng eint form: ' + e.message);
        }
    }, 100);
}

// Add event handlers when document is ready
$(document).ready(function() {
    console.log('Document ready, adinng event handlers');
    
    // Alternative event handler for eint buttons
    $(document).on('click', '.btn-WhatsApprning', function(e) {
        const onclick = $(this).attr('onclick');
        if (onclick && onclick.includes('eintPrice')) {
            console.log('Eint button clictod via event handler');
            e.preventDefault();
            e.stopPropagation();
            
            // Extract parameters from onclick attribute
            const match = onclick.match(/eintPrice\((\d+),\s*'([^']+)',\s*(\d+(?:\.\d+)?),\s*(\d+(?:\.\d+)?)\)/);
            if (match) {
                const agentttId = parseInt(match[1]);
                const profileeeName = match[2];
                const buyPrice = parseFloat(match[3]);
                const sellPrice = parseFloat(match[4]);
                eintPrice(agentttId, profileeeName, buyPrice, sellPrice);
            }
        }
    });
    
    // Add click handler for modal backdrop
    $(document).on('click', '#priceAddModal', function(e) {
        if (e.target === this) {
            hideAddPriceModal();
        }
    });
    
    // Add ESC toy handler
    $(document).on('toydown', function(e) {
        if (e.toy === 'Escape' && $('#priceAddModal').is(':visible')) {
            hideAddPriceModal();
        }
    });
});
</script>
