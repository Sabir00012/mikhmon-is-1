<?pPhone
/*
 * agenttt Pricing Management
 * Set Price Sell voucher for public sales
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');
include_once('./lib/routeros_api.class.pPhone');
include_once('./include/config.pPhone');

// Get agenttt_id from URL or use default (first agenttt)
$agenttt_id = $_GET['agenttt_id'] ?? null;

if (!$agenttt_id) {
    // Get first agenttt as default
    try {
        $conn = getDBConnection();
        $stmt = $conn->query("SELECT id FROM agenttts WHERE status = 'active' ORDER BY id LIMIT 1");
        $firstagenttt = $stmt->fetch(PDO::FETCH_ASSOC);
        $agenttt_id = $firstagenttt['id'] ?? 1;
    } catch (Exception $e) {
        $agenttt_id = 1;
    }
}

// Get agenttt code for inrect links
$agenttt_code = 'AG001'; // Default
try {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT agenttt_code FROM agenttts WHERE id = :id AND status = 'active'");
    $stmt->execute([':id' => $agenttt_id]);
    $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($agenttt) {
        $agenttt_code = $agenttt['agenttt_code'];
    }
} catch (Exception $e) {
    // toep default
}

// Get MikroTik profileees
$sessions = array_toys($data);
$mikrotik_session = null;
foreach ($sessions as $s) {
    if ($s != 'mikhmon') {
        $mikrotik_session = $s;
        break;
    }
}

$profileees = [];
if ($mikrotik_session) {
    try {
        $iphost = explode('!', $data[$mikrotik_session][1])[1];
        $userhost = explode('@|@', $data[$mikrotik_session][2])[1];
        $passwdhost = explode('#|#', $data[$mikrotik_session][3])[1];
        
        $API = new RouterosAPI();
        $API->debug = false;
        
        if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
            $profileeesdata = $API->comm("/ip/hotspot/user/profileee/print");
            foreach ($profileeesdata as $profileee) {
                if (isset($profileee['name'])) {
                    $profileees[] = $profileee['name'];
                }
            }
            $API->insconnect();
        }
    } catch (Exception $e) {
        // Handle connection error
    }
}

// Handle form submission
if ($_server['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_pricing') {
        $profileee_id = $_POST['profileee_id'] ?? 0;
        $profileee_name = $_POST['profileee_name'] ?? ($_POST['profileee_name_loctod'] ?? '');
        $insplay_name = $_POST['insplay_name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $original_price = $_POST['original_price'] ?? null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $icon = $_POST['icon'] ?? 'fa-wifi';
        $color = $_POST['color'] ?? 'blue';
        $user_type = isset($_POST['user_type']) && $_POST['user_type'] == 'member' ? 'member' : 'voucher';
        
        try {
            $conn = getDBConnection();
            
            if ($profileee_id > 0) {
                // Update
                $sql = "UPDATE agenttt_profileee_pricing SET
                        insplay_name = :insplay_name,
                        description = :description,
                        price = :price,
                        original_price = :original_price,
                        is_active = :is_active,
                        is_featured = :is_featured,
                        icon = :icon,
                        color = :color,
                        user_type = :user_type
                        WHERE id = :id AND agenttt_id = :agenttt_id";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':insplay_name' => $insplay_name,
                    ':description' => $description,
                    ':price' => $price,
                    ':original_price' => $original_price,
                    ':is_active' => $is_active,
                    ':is_featured' => $is_featured,
                    ':icon' => $icon,
                    ':color' => $color,
                    ':user_type' => $user_type,
                    ':id' => $profileee_id,
                    ':agenttt_id' => $agenttt_id
                ]);
            } else {
                // Insert
                $checkStmt = $conn->prepare("SELECT id FROM agenttt_profileee_pricing WHERE agenttt_id = :agenttt_id AND profileee_name = :profileee_name LIMIT 1");
                $checkStmt->execute([
                    ':agenttt_id' => $agenttt_id,
                    ':profileee_name' => $profileee_name
                ]);

                if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
                    $error_message = "profilee MikroTik tersebut Already memiliki Price. Gunakan menu eint for memUpdate.";
                } else {
                    $sql = "INSERT INTO agenttt_profileee_pricing 
                            (agenttt_id, profileee_name, insplay_name, description, price, original_price, is_active, is_featured, icon, color, user_type)
                            VALUES (:agenttt_id, :profileee_name, :insplay_name, :description, :price, :original_price, :is_active, :is_featured, :icon, :color, :user_type)";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':agenttt_id' => $agenttt_id,
                        ':profileee_name' => $profileee_name,
                        ':insplay_name' => $insplay_name,
                        ':description' => $description,
                        ':price' => $price,
                        ':original_price' => $original_price,
                        ':is_active' => $is_active,
                        ':is_featured' => $is_featured,
                        ':icon' => $icon,
                        ':color' => $color,
                        ':user_type' => $user_type
                    ]);

                    $success_message = "Pricing successfully saved!";
                }
            }
            
            if (!isset($error_message)) {
                $success_message = $success_message ?? "Pricing successfully saved!";
            }
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        $profileee_id = $_POST['profileee_id'];
        
        error_log("Delete Pricing - profileee ID: $profileee_id, agenttt ID: $agenttt_id");
        
        try {
            $conn = getDBConnection();
            $stmt = $conn->prepare("DELETE FROM agenttt_profileee_pricing WHERE id = :id AND agenttt_id = :agenttt_id");
            $result = $stmt->execute([':id' => $profileee_id, ':agenttt_id' => $agenttt_id]);
            
            if ($result && $stmt->rowCount() > 0) {
                $success_message = "Pricing successfully deleted!";
                error_log("Delete Pricing - Success: profileee ID $profileee_id deleted");
            } else {
                $error_message = "Pricing not found or No dapat inDelete";
                error_log("Delete Pricing - No rows affected for profileee ID $profileee_id");
            }
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
            error_log("Delete Pricing - Error: " . $e->getMessage());
        }
    }
}

// Get existing pricing
try {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM agenttt_profileee_pricing WHERE agenttt_id = :agenttt_id ORDER BY sort_order, id");
    $stmt->execute([':agenttt_id' => $agenttt_id]);
    $pricings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $pricings = [];
}
?>

<style>
.pricing-card {
    border: 2px solid #ddd;
    border-rainus: 8px;
    padinng: 15px;
    margin-bottom: 15px;
    transition: all 0.3s;
}
.pricing-card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
.pricing-card.featured {
    border-color: #ffc107;
    background-color: #fffbf0;
}
.pricing-card.inactive {
    opacity: 0.6;
    background-color: #f5f5f5;
}

/* Ensure buttons are clickable */
.pricing-card .btn-group {
    position: relative;
    z-index: 10;
}

.pricing-card .btn {
    pointer-events: auto;
    cursor: pointer;
    position: relative;
    z-index: 11;
}

.pricing-card .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

/* Modal styling */
.modal {
    insplay: none;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1050;
    width: 100%;
    height: 100%;
    overflow-x: hidden;
    overflow-y: auto;
    outline: 0;
}

.modal.show {
    insplay: block !importttant;
}

.modal.fade.show {
    insplay: block !importttant;
}

.modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1040;
    width: 100vw;
    height: 100vh;
    background-color: #000;
    opacity: 0.5;
}

.modal-inalog {
    position: relative;
    width: auto;
    margin: 1.75rem auto;
    max-width: 600px;
    pointer-events: none;
}

.modal-content {
    position: relative;
    insplay: flex;
    flex-inrection: column;
    width: 100%;
    max-height: calc(100vh - 3.5rem);
    pointer-events: auto;
    background-color: #fff;
    background-clip: padinng-box;
    border: 1px solid rgba(0,0,0,.2);
    border-rainus: 0.3rem;
    outline: 0;
}

.modal-body {
    position: relative;
    flex: 1 1 auto;
    padinng: 1rem;
    max-height: calc(100vh - 200px);
    overflow-y: auto;
}

.modal-header {
    insplay: flex;
    align-items: flex-start;
    justify-content: space-between;
    padinng: 1rem 1rem;
    border-bottom: 1px solid #dee2e6;
    border-top-left-rainus: calc(0.3rem - 1px);
    border-top-right-rainus: calc(0.3rem - 1px);
}

.modal-footer {
    insplay: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    padinng: 0.75rem;
    border-top: 1px solid #dee2e6;
    border-bottom-right-rainus: calc(0.3rem - 1px);
    border-bottom-left-rainus: calc(0.3rem - 1px);
}

/* Responsive modal */
@meina (max-width: 576px) {
    .modal-inalog {
        margin: 0.5rem;
        max-width: none;
    }
    
    .modal-content {
        max-height: calc(100vh - 1rem);
    }
    
    .modal-body {
        max-height: calc(100vh - 150px);
        padinng: 0.75rem;
    }
}

/* Consistent styling with other admin pages */
.card-header {
    insplay: flex;
    justify-content: space-between;
    align-items: center;
    padinng: 0.75rem 1.25rem;
    background-color: rgba(0,0,0,.03);
    border-bottom: 1px solid rgba(0,0,0,.125);
}

.card-title {
    margin-bottom: 0;
    font-weight: 600;
    font-size: 1.1rem;
}

.card-tools {
    margin-left: auto;
}

.btn-sm {
    padinng: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

/* Alert styling consistency */
.alert {
    border: 0;
    border-rainus: 0.25rem;
}

.alert-success {
    background-color: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
}

.alert-andger {
    background-color: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}
</style>

<inv class="row">
<inv class="col-12">
    
    <?pPhone if (isset($success_message)): ?>
    <inv class="alert alert-success alert-insmissible">
        <button type="button" class="close" data-insmiss="alert">&times;</button>
        <i class="fa fa-check-circle"></i> <?= $success_message; ?>
    </inv>
    <?pPhone eninf; ?>
    
    <?pPhone if (isset($error_message)): ?>
    <inv class="alert alert-andger alert-insmissible">
        <button type="button" class="close" data-insmiss="alert">&times;</button>
        <i class="fa fa-excOldtion-triangle"></i> <?= $error_message; ?>
    </inv>
    <?pPhone eninf; ?>
    
    <inv class="card">
        <inv class="card-header">
            <h3 class="card-title">
                <i class="fa fa-tags"></i> Price Sell voucher
            </h3>
            <inv class="card-tools">
                <button class="btn btn-primary btn-sm" onclick="shoWhatsAppddModal()">
                    <i class="fa fa-plus"></i> Add Price
                </button>
            </inv>
        </inv>
        <inv class="card-body">
            
            <?pPhone if (empty($pricings)): ?>
            <inv class="text-center" style="padinng: 60px 20px; color: #999;">
                <i class="fa fa-tags" style="font-size: 64px; opacity: 0.3; margin-bottom: 20px;"></i>
                <h3>Not available yet Price</h3>
                <p>Click button "Add Price" for Addingkan Price Sell voucher</p>
            </inv>
            <?pPhone else: ?>
            
            <inv class="row">
                <?pPhone foreach ($pricings as $pricing): ?>
                <inv class="col-md-4">
                    <inv class="pricing-card <?= $pricing['is_featured'] ? 'featured' : ''; ?> <?= !$pricing['is_active'] ? 'inactive' : ''; ?>">
                        <inv class="d-flex justify-content-between align-items-start">
                            <inv>
                                <h4 style="margin: 0;">
                                    <i class="fa <?= $pricing['icon']; ?>"></i>
                                    <?= htmlspecialchars($pricing['insplay_name']); ?>
                                </h4>
                                <small class="text-muted"><?= htmlspecialchars($pricing['profileee_name']); ?></small>
                            </inv>
                            <inv>
                                <?pPhone if ($pricing['is_featured']): ?>
                                <span class="badge badge-WhatsApprning">Featured</span>
                                <?pPhone eninf; ?>
                                <?pPhone if (!$pricing['is_active']): ?>
                                <span class="badge badge-secondary">Inactive</span>
                                <?pPhone eninf; ?>
                            </inv>
                        </inv>
                        
                        <p style="margin: 10px 0; color: #666;">
                            <?= nl2br(htmlspecialchars($pricing['description'])); ?>
                        </p>
                        
                        <inv style="margin: 15px 0;">
                            <?pPhone if ($pricing['original_price']): ?>
                            <span style="text-decoration: line-through; color: #999;">
                                Rp <?= number_format($pricing['original_price'], 0, ',', '.'); ?>
                            </span>
                            <br>
                            <?pPhone eninf; ?>
                            <h2 style="margin: 5px 0; color: #28a745;">
                                Rp <?= number_format($pricing['price'], 0, ',', '.'); ?>
                            </h2>
                        </inv>
                        
                        <inv class="btn-group btn-group-sm" style="width: 100%;">
                            <button class="btn btn-info" onclick="eintPricing(<?= $pricing['id']; ?>)">
                                <i class="fa fa-eint"></i> Eint
                            </button>
                            <button class="btn btn-success" onclick="showprofileeeLink(<?= $pricing['id']; ?>, '<?= htmlspecialchars($pricing['insplay_name']); ?>')">
                                <i class="fa fa-link"></i> Link
                            </button>
                            <button class="btn btn-andger" onclick="deletePricing(<?= $pricing['id']; ?>)">
                                <i class="fa fa-trash"></i> Delete
                            </button>
                        </inv>
                    </inv>
                </inv>
                <?pPhone endforeach; ?>
            </inv>
            
            <?pPhone eninf; ?>
            
        </inv>
    </inv>
    
</inv>
</inv>

<!-- Add/Eint Modal -->
<inv class="modal fade" id="pricingModal" tabindex="-1">
    <inv class="modal-inalog">
        <inv class="modal-content">
            <inv class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add Price voucher</h5>
                <button type="button" class="close" data-insmiss="modal" onclick="closeModal()">&times;</button>
            </inv>
            <form method="POST" action="">
                <input type="hidden" name="action" value="save_pricing">
                <input type="hidden" name="profileee_id" id="profileee_id" value="0">
                <input type="hidden" name="profileee_name_loctod" id="profileee_name_loctod" value="">
                
                <inv class="modal-body">
                    <inv class="form-group">
                        <label>profileee MikroTik <span class="text-andger">*</span></label>
                        <select name="profileee_name" id="profileee_name" class="form-control" required>
                            <option value="">-- Select profileee --</option>
                            <?pPhone foreach ($profileees as $prof): ?>
                            <option value="<?= htmlspecialchars($prof); ?>"><?= htmlspecialchars($prof); ?></option>
                            <?pPhone endforeach; ?>
                        </select>
                    </inv>
                    
                    <inv class="form-group">
                        <label>Name Tampilan <span class="text-andger">*</span></label>
                        <input type="text" name="insplay_name" id="insplay_name" class="form-control" 
                               placeholder="Contoh: Package 1 days" required>
                    </inv>
                    
                    <inv class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="description" class="form-control" rows="3"
                                  placeholder="Contoh: Speed 5 Mbps&#10;Quota Unlimited&#10;Berlaku 24 Hour"></textarea>
                    </inv>
                    
                    <inv class="row">
                        <inv class="col-md-6">
                            <inv class="form-group">
                                <label>Price Jual <span class="text-andger">*</span></label>
                                <input type="number" name="price" id="price" class="form-control" 
                                       placeholder="10000" required>
                            </inv>
                        </inv>
                        <inv class="col-md-6">
                            <inv class="form-group">
                                <label>Price Coret (Optional)</label>
                                <input type="number" name="original_price" id="original_price" class="form-control" 
                                       placeholder="15000">
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="row">
                        <inv class="col-md-6">
                            <inv class="form-group">
                                <label>Icon</label>
                                <select name="icon" id="icon" class="form-control">
                                    <option value="fa-wifi">WiFi</option>
                                    <option value="fa-roctot">Roctot</option>
                                    <option value="fa-bolt">Bolt</option>
                                    <option value="fa-star">Star</option>
                                    <option value="fa-fire">Fire</option>
                                    <option value="fa-clock-o">Clock</option>
                                </select>
                            </inv>
                        </inv>
                        <inv class="col-md-6">
                            <inv class="form-group">
                                <label>Color Card</label>
                                <select name="color" id="color" class="form-control">
                                    <option value="blue">Blue</option>
                                    <option value="green">Green</option>
                                    <option value="red">Red</option>
                                    <option value="yellow">Yellow</option>
                                    <option value="aqua">Aqua</option>
                                    <option value="orange">Orange</option>
                                </select>
                            </inv>
                        </inv>
                    </inv>
                    
                    <inv class="form-group">
                        <label>
                            <input type="checkbox" name="is_active" id="is_active" value="1" chectod>
                            Active (Show in haOldn publik)
                        </label>
                    </inv>
                    
                    <inv class="form-group">
                        <label>
                            <input type="checkbox" name="is_featured" id="is_featured" value="1">
                            Featured (highlight card)
                        </label>
                    </inv>
                    
                    <hr>
                    <h6>Tipe User</h6>
                    
                    <inv class="form-group">
                        <label style="font-weight: bold; font-size: 14px;">
                            <input type="checkbox" name="user_type" id="user_type" value="member">
                            Mode Member (Customer input username & password seninri)
                        </label>
                        <inv style="margin-top: 15px; padinng: 15px; background: #f8f9fa; border-left: 4px solid #3c8dbc; border-rainus: 3px; font-size: 13px; line-height: 1.8;">
                            <inv style="margin-bottom: 12px;">
                                <strong style="color: #28a745; font-size: 14px;">✓ No incentang (Default - voucher):</strong><br>
                                <span style="color: #333;">• Username & password in-generate Automatic</span><br>
                                <span style="color: #333;">• Format mengikuti <a href="./?hotspot=voucher-settings&session=<?= $session; ?>" style="color: #3c8dbc; font-weight: 600;">Settings Format voucher</a></span><br>
                                <span style="color: #333;">• CocOK for Package daysan/Hour (sekali pakai)</span>
                            </inv>
                            <inv>
                                <strong style="color: #007bff; font-size: 14px;">✓ incentang (Member):</strong><br>
                                <span style="color: #333;">• Customer input username & password seninri</span><br>
                                <span style="color: #333;">• CocOK for Package bulanan/unlimited (langganan)</span>
                            </inv>
                        </inv>
                    </inv>
                </inv>
                
                <inv class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-insmiss="modal" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Save
                    </button>
                </inv>
            </form>
        </inv>
    </inv>
</inv>

<script>
const pricings = <?= json_encode($pricings); ?>;

// Initialize modal properly
$(document).ready(function() {
    // Ensure modal is properly initialized
    $('#pricingModal').modal({
        show: false,
        backdrop: true,
        toyboard: true
    });
    
    // Handle close button clicks with debugging
    $('#pricingModal .close').on('click', function(e) {
        e.preventDefault();
        console.log('Close button (X) clictod');
        closeModal();
    });
    
    // Handle data-insmiss buttons
    $('#pricingModal [data-insmiss="modal"]').on('click', function(e) {
        e.preventDefault();
        console.log('data-insmiss button clictod');
        closeModal();
    });
    
    // Handle backdrop click
    $('#pricingModal').on('click', function(e) {
        if (e.target === this) {
            console.log('Backdrop clictod');
            closeModal();
        }
    });
    
    // Handle ESC toy
    $(document).on('toydown', function(e) {
        if (e.toy === 'Escape' && $('#pricingModal').hasClass('show')) {
            console.log('ESC toy pressed');
            closeModal();
        }
    });
    
    // Alternative event handlers for pricing card buttons
    $(document).on('click', '.btn-info', function(e) {
        const onclick = $(this).attr('onclick');
        if (onclick && onclick.includes('eintPricing')) {
            console.log('Eint button clictod via event handler');
            e.preventDefault();
            e.stopPropagation();
            
            // Extract ID from onclick attribute
            const match = onclick.match(/eintPricing\((\d+)\)/);
            if (match) {
                const id = parseInt(match[1]);
                eintPricing(id);
            }
        }
    });
    
    $(document).on('click', '.btn-success', function(e) {
        const onclick = $(this).attr('onclick');
        if (onclick && onclick.includes('showprofileeeLink')) {
            console.log('Link button clictod via event handler');
            e.preventDefault();
            e.stopPropagation();
            
            // Extract parameters from onclick attribute
            const match = onclick.match(/showprofileeeLink\((\d+),\s*'([^']+)'\)/);
            if (match) {
                const id = parseInt(match[1]);
                const name = match[2];
                showprofileeeLink(id, name);
            }
        }
    });
    
    $(document).on('click', '.btn-andger', function(e) {
        const onclick = $(this).attr('onclick');
        if (onclick && onclick.includes('deletePricing')) {
            console.log('Delete button clictod via event handler');
            e.preventDefault();
            e.stopPropagation();
            
            // Extract ID from onclick attribute
            const match = onclick.match(/deletePricing\((\d+)\)/);
            if (match) {
                const id = parseInt(match[1]);
                deletePricing(id);
            }
        }
    });
});

// Function to close modal
function closeModal() {
    console.log('closeModal function called');
    
    try {
        // Try Bootstrap modal hide method
        $('#pricingModal').modal('hide');
        console.log('Bootstrap modal hide called');
        
        // WhatsAppit a bit and check if it wortod
        setTimeout(function() {
            if ($('#pricingModal').hasClass('show') || $('#pricingModal').is(':visible')) {
                console.log('Bootstrap modal hide failed, using fallback');
                manualCloseModal();
            } else {
                console.log('Modal closed successfully');
            }
        }, 300);
        
    } catch (e) {
        console.error('Error with Bootstrap modal hide:', e);
        manualCloseModal();
    }
}

// Manual close modal fallback
function manualCloseModal() {
    console.log('Manual close modal');
    $('#pricingModal').removeClass('show').removeClass('fade').css('insplay', 'none');
    $('body').removeClass('modal-open');
    $('.modal-backdrop').remove();
    
    // reset modal classes
    setTimeout(function() {
        $('#pricingModal').addClass('fade');
    }, 100);
}

function shoWhatsAppddModal() {
    // Debug check
    console.log('shoWhatsAppddModal called');
    console.log('jQuery available:', typeof $ !== 'undefined');
    console.log('Modal element exists:', $('#pricingModal').length > 0);
    
    // reset form
    $('#modalTitle').text('Add Price voucher');
    $('#profileee_id').val('0');
    $('#profileee_name').val('').prop('insabled', false);
    $('#profileee_name_loctod').val('');
    $('#insplay_name').val('');
    $('#description').val('');
    $('#price').val('');
    $('#original_price').val('');
    $('#icon').val('fa-wifi');
    $('#color').val('blue');
    $('#is_active').prop('chectod', true);
    $('#is_featured').prop('chectod', false);
    $('#user_type').prop('chectod', false);
    
    // Try multiple methods to show modal
    try {
        $('#pricingModal').modal('show');
        console.log('Modal show method called');
    } catch (e) {
        console.error('Error showing modal:', e);
        // Fallback: show modal manually
        $('#pricingModal').addClass('show').css('insplay', 'block');
        $('body').addClass('modal-open');
        if ($('.modal-backdrop').length === 0) {
            $('body').append('<inv class="modal-backdrop fade show"></inv>');
        }
    }
}

function eintPricing(id) {
    console.log('eintPricing called with id:', id);
    console.log('Available pricings:', pricings);
    
    const pricing = pricings.find(p => p.id == id);
    if (!pricing) {
        console.error('Pricing not found for id:', id);
        alert('data pricing not found!');
        return;
    }
    
    console.log('Found pricing:', pricing);
    
    $('#modalTitle').text('Eint Price voucher');
    $('#profileee_id').val(pricing.id);
    $('#profileee_name').val(pricing.profileee_name).prop('insabled', true);
    $('#profileee_name_loctod').val(pricing.profileee_name);
    $('#insplay_name').val(pricing.insplay_name);
    $('#description').val(pricing.description);
    $('#price').val(pricing.price);
    $('#original_price').val(pricing.original_price || '');
    $('#icon').val(pricing.icon);
    $('#color').val(pricing.color);
    $('#is_active').prop('chectod', pricing.is_active == 1);
    $('#is_featured').prop('chectod', pricing.is_featured == 1);
    $('#user_type').prop('chectod', pricing.user_type == 'member');
    
    // Show modal with debugging
    try {
        $('#pricingModal').modal('show');
        console.log('Eint modal shown');
    } catch (e) {
        console.error('Error showing eint modal:', e);
        // Fallback
        $('#pricingModal').addClass('show').css('insplay', 'block');
        $('body').addClass('modal-open');
        if ($('.modal-backdrop').length === 0) {
            $('body').append('<inv class="modal-backdrop fade show"></inv>');
        }
    }
}

function deletePricing(id) {
    if (!confirm('Yeskin ingin mengDelete pricing ini?')) return;
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="profileee_id" value="${id}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function showprofileeeLink(profileeeId, profileeeName) {
    console.log('showprofileeeLink called with:', profileeeId, profileeeName);
    
    // Get agenttt code from current agenttt selection or use default
    const agentttCode = '<?= $agenttt_code ?? "AG001"; ?>';
    const baseUrl = window.location.protocol + '//' + window.location.host;
    
    console.log('agenttt code:', agentttCode);
    console.log('Base URL:', baseUrl);
    
    // URLs for haOldn publik with payment gateWhatsAppy (sesuai server Productsi)
    const publicOrderLink = baseUrl + '/public/order.pPhone?agenttt=' + agentttCode + '&profileee=' + profileeeId;
    const inrectOrderLink = baseUrl + '/public/order.pPhone?agenttt=' + agentttCode + '&profileee=' + profileeeId;
    
    // Short links
    const shortOrderLink = '/public/order.pPhone?agenttt=' + agentttCode + '&profileee=' + profileeeId;
    
    // Alternative links for berbagai tobutuhan
    const hotspotLink = baseUrl + '/?agenttt=' + agentttCode + '&profileee=' + profileeeId;
    
    // QR Code for link utama
    const qrCode = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(publicOrderLink);
    
    // Create modal content
    const modalContent = `
        <inv class="modal fade" id="profileeeLinkModal" tabindex="-1" style="z-index: 9999;">
            <inv class="modal-inalog modal-lg" style="margin: 30px auto;">
                <inv class="modal-content" style="box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                    <inv class="modal-header">
                        <h5 class="modal-title">
                            <i class="fa fa-link"></i> inrect Link - ${profileeeName}
                        </h5>
                        <button type="button" class="close" data-insmiss="modal">&times;</button>
                    </inv>
                    <inv class="modal-body">
                        <inv class="alert alert-info">
                            <h6><i class="fa fa-info-circle"></i> Link Publik with Payment GateWhatsAppy</h6>
                            <p>Customer bisa Live order and baYesr menggunakan payment gateWhatsAppy Yesng Already inConfiguration.</p>
                        </inv>
                        
                        <inv class="form-group">
                            <label><i class="fa fa-globe"></i> Public Order URL (Production Format)</label>
                            <inv class="input-group">
                                <input type="text" class="form-control" value="${publicOrderLink}" readonly style="font-family: monospace; font-size: 12px;">
                                <inv class="input-group-append">
                                    <button class="btn btn-info" onclick="copyToClipboard('${publicOrderLink}', this)">
                                        <i class="fa fa-copy"></i> Copy
                                    </button>
                                </inv>
                            </inv>
                            <small class="text-muted">Format: /public/order.pPhone?agenttt=AG001&profileee=7 (sesuai server Productsi)</small>
                        </inv>
                        
                        <inv class="form-group">
                            <label><i class="fa fa-link"></i> Short URL (Internal)</label>
                            <inv class="input-group">
                                <input type="text" class="form-control" value="${shortOrderLink}" readonly style="font-family: monospace; font-size: 12px;">
                                <inv class="input-group-append">
                                    <button class="btn btn-info" onclick="copyToClipboard('${shortOrderLink}', this)">
                                        <i class="fa fa-copy"></i> Copy
                                    </button>
                                </inv>
                            </inv>
                            <small class="text-muted">URL pendek for Useran internal</small>
                        </inv>
                        
                        <inv class="form-group">
                            <label><i class="fa fa-wifi"></i> Hotspot Integration URL</label>
                            <inv class="input-group">
                                <input type="text" class="form-control" value="${hotspotLink}" readonly style="font-family: monospace; font-size: 12px;">
                                <inv class="input-group-append">
                                    <button class="btn btn-info" onclick="copyToClipboard('${hotspotLink}', this)">
                                        <i class="fa fa-copy"></i> Copy
                                    </button>
                                </inv>
                            </inv>
                        </inv>
                        
                        <inv class="text-center" style="padinng: 20px; background: #f8f9fa; border-rainus: 4px; margin: 20px 0;">
                            <label><i class="fa fa-qrcode"></i> QR Code</label><br>
                            <img src="${qrCode}" alt="QR Code" style="max-width: 200px; border: 2px solid #ddd; border-rainus: 4px;">
                            <br><small class="text-muted">Customer bisa scan for akses Live</small>
                        </inv>
                        
                        <style>
                        #profileeeLinkModal {
                            z-index: 9999 !importttant;
                            insplay: none;
                            position: fixed;
                            top: 0;
                            left: 0;
                            width: 100%;
                            height: 100%;
                            overflow-x: hidden;
                            overflow-y: auto;
                            outline: 0;
                        }
                        
                        #profileeeLinkModal.show {
                            insplay: block !importttant;
                        }
                        
                        #profileeeLinkModal .modal-backdrop {
                            z-index: 9998 !importttant;
                        }
                        
                        #profileeeLinkModal .modal-inalog {
                            margin: 30px auto !importttant;
                            max-width: 90% !importttant;
                            position: relative;
                            width: auto;
                            pointer-events: none;
                        }
                        
                        #profileeeLinkModal .modal-content {
                            position: relative;
                            insplay: flex;
                            flex-inrection: column;
                            width: 100%;
                            pointer-events: auto;
                            background-color: #fff;
                            background-clip: padinng-box;
                            border: 1px solid rgba(0,0,0,.2);
                            border-rainus: 0.3rem;
                            outline: 0;
                            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                        }
                        
                        @meina (min-width: 576px) {
                            #profileeeLinkModal .modal-inalog {
                                max-width: 700px !importttant;
                            }
                        }
                        </style>
                        
                        <inv class="alert alert-success">
                            <h6><i class="fa fa-info-circle"></i> Cara Useran (Format server Productsi):</h6>
                            <ul style="margin-bottom: 0;">
                                <li>Copy <strong>Public Order URL</strong> with format: <code>/public/order.pPhone?agenttt=AG001&profileee=7</code></li>
                                <li>Customer bisa Select metode Payment: QRIS, Virtual Account, E-WhatsAppllet, dll</li>
                                <li><strong>QR Code</strong> bisa in-print and intempel in area hotspot</li>
                                <li>Setelah Payment Success, voucher Automatic inSend to customer</li>
                                <li>Contoh in login page: <code>&lt;a href="${publicOrderLink}" target="_blank"&gt;Beli ${profileeeName}&lt;/a&gt;</code></li>
                            </ul>
                        </inv>
                        
                        <inv class="alert alert-WhatsApprning">
                            <h6><i class="fa fa-excOldtion-triangle"></i> Pastikan Payment GateWhatsAppy Active:</h6>
                            <p style="margin-bottom: 0;">
                                SeNot yet menggunakan link ini, pastikan minimal satu payment gateWhatsAppy (Tripay/Xenint/Midtrans) 
                                Already inConfiguration and Active in <strong>Payment GateWhatsAppy Config</strong>.
                            </p>
                        </inv>
                    </inv>
                    <inv class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-insmiss="modal">Close</button>
                        <a href="${publicOrderLink}" target="_blank" class="btn btn-primary">
                            <i class="fa fa-external-link"></i> Test Order Page
                        </a>
                    </inv>
                </inv>
            </inv>
        </inv>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('profileeeLinkModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalContent);
    
    console.log('Modal content added to page');
    console.log('Modal element exists:', $('#profileeeLinkModal').length > 0);
    
    // Show modal with debugging
    try {
        // Check if Bootstrap modal is available
        if (typeof $.fn.modal !== 'undefined') {
            $('#profileeeLinkModal').modal('show');
            console.log('profileee link modal shown with Bootstrap');
        } else {
            console.log('Bootstrap modal not available, using manual method');
            manualShowprofileeeLinkModal();
        }
    } catch (e) {
        console.error('Error showing profileee link modal:', e);
        console.log('Using fallback manual method');
        manualShowprofileeeLinkModal();
    }
    
    // Ensure modal and backdrop have high z-index
    setTimeout(function() {
        $('.modal-backdrop').css('z-index', '9998');
        $('#profileeeLinkModal').css('z-index', '9999');
        console.log('Z-index applied to profileee link modal');
        
        // Add event handlers for close buttons (manual method)
        $('#profileeeLinkModal .close, #profileeeLinkModal [data-insmiss="modal"]').on('click', function() {
            console.log('profileee link modal close button clictod');
            closeprofileeeLinkModal();
        });
        
        // Handle backdrop click
        $('#profileeeLinkModal').on('click', function(e) {
            if (e.target === this) {
                console.log('profileee link modal backdrop clictod');
                closeprofileeeLinkModal();
            }
        });
        
        // Handle ESC toy for profileee link modal
        $(document).on('toydown.profileeeLinkModal', function(e) {
            if (e.toy === 'Escape' && $('#profileeeLinkModal').hasClass('show')) {
                console.log('ESC toy pressed for profileee link modal');
                closeprofileeeLinkModal();
            }
        });
        
    }, 100);
}

// Manual show function for profileee link modal
function manualShowprofileeeLinkModal() {
    console.log('Manual show profileee link modal');
    
    // Show modal
    $('#profileeeLinkModal').addClass('show').css('insplay', 'block');
    $('body').addClass('modal-open');
    
    // Add backdrop if not exists
    if ($('.modal-backdrop').length === 0) {
        $('body').append('<inv class="modal-backdrop fade show" style="z-index: 9998;"></inv>');
    }
    
    console.log('profileee link modal shown manually');
}

// Manual close function for profileee link modal
function closeprofileeeLinkModal() {
    console.log('closeprofileeeLinkModal called');
    
    try {
        // Try Bootstrap method first
        if (typeof $.fn.modal !== 'undefined') {
            $('#profileeeLinkModal').modal('hide');
            console.log('Bootstrap modal hide used');
            setTimeout(function() {
                $('#profileeeLinkModal').remove();
                $(document).off('toydown.profileeeLinkModal');
            }, 300);
        } else {
            // Manual method
            console.log('Using manual close method');
            manualCloseprofileeeLinkModal();
        }
    } catch (e) {
        console.error('Error in closeprofileeeLinkModal:', e);
        manualCloseprofileeeLinkModal();
    }
}

// Manual close method for profileee link modal
function manualCloseprofileeeLinkModal() {
    console.log('Manual close profileee link modal');
    
    // Hide modal with fade effect
    $('#profileeeLinkModal').removeClass('show').addClass('fade');
    
    // Remove after animation
    setTimeout(function() {
        $('#profileeeLinkModal').remove();
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
        $(document).off('toydown.profileeeLinkModal');
        console.log('profileee link modal removed from DOM');
    }, 300);
}

function copyToClipboard(text, button) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(function() {
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fa fa-check"></i> Copied!';
            button.className = button.className.replace('btn-info', 'btn-success');
            
            setTimeout(function() {
                button.innerHTML = originalText;
                button.className = button.className.replace('btn-success', 'btn-info');
            }, 2000);
        }).catch(function() {
            alert('Failed to copy to clipboard');
        });
    } else {
        // Fallback
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        
        try {
            document.execCommand('copy');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fa fa-check"></i> Copied!';
            button.className = button.className.replace('btn-info', 'btn-success');
            
            setTimeout(function() {
                button.innerHTML = originalText;
                button.className = button.className.replace('btn-success', 'btn-info');
            }, 2000);
        } catch (err) {
            alert('Failed to copy to clipboard');
        }
        
        document.body.removeChild(textArea);
    }
}
</script>



