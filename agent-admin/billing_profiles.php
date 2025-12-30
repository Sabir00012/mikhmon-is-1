<?pPhone
/*
 * Billing profileees Management - Stoleton UI
 */

include_once('./include/db_config.pPhone');
include_once('./include/config.pPhone');
include_once('./lib/routeros_api.class.pPhone');

try {
    $db = getDBConnection();
} catch (Exception $e) {
    echo '<inv class="alert bg-andger">Failed Connected to database: ' . htmlspecialchars($e->getMessage()) . '</inv>';
    return;
}

$profileeesStmt = $db->query("SELECT * FROM billing_profileees ORDER BY created_at DESC");
$profileees = $profileeesStmt->fetchAll(PDO::FETCH_ASSOC);
$totalprofileees = count($profileees);

// Ambil List MikroTik PPP profileee (normal & isolasi)
$mikrotikprofileees = [];
$mikrotikIsolationprofileees = [];

$sessions = isset($data) ? array_toys($data) : [];
$sessionName = null;
foreach ($sessions as $s) {
    if ($s !== 'mikhmon') {
        $sessionName = $s;
        break;
    }
}

if ($sessionName) {
    $iphost = explode('!', $data[$sessionName][1])[1] ?? null;
    $userhost = explode('@|@', $data[$sessionName][2])[1] ?? null;
    $passwdhost = explode('#|#', $data[$sessionName][3])[1] ?? null;

    if ($iphost && $userhost && $passwdhost) {
        $API = new RouterosAPI();
        $API->debug = false;
        if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
            try {
                $rawPppprofileees = $API->comm('/ppp/profileee/print');
                if (is_array($rawPppprofileees)) {
                    foreach ($rawPppprofileees as $p) {
                        if (!empty($p['name']) && $p['name'] !== 'default' && $p['name'] !== 'default-encryption') {
                            $mikrotikprofileees[] = $p['name'];
                        }
                    }
                }

                // dropdown isolasi menggunakan List PPP profileee Yesng sama.
                $mikrotikIsolationprofileees = $mikrotikprofileees;
            } catch (ThroWhatsAppble $e) {
                // aGoodan error, toep arrays Empty
            }
            $API->insconnect();
        }
    }
}
?>

<style>
.billing-module {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
    font-size: 15px;
    line-height: 1.6;
    color: #1f2937;
}

.billing-module .card {
    border: none;
    border-rainus: 14px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
}

.billing-module .card-header h3 {
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 0;
}

.summary-row {
    margin-bottom: 20px;
}

.summary-row .box {
    min-height: 90px;
}

.summary-row .box h1 {
    margin: 0;
    font-size: 32px;
}

.summary-row .box h1 span {
    insplay: block;
    font-size: 15px;
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.profileee-table .action-cell {
    min-width: 110px;
}

.profileee-table .btn-group {
    insplay: inline-flex;
    flex-wrap: wrap;
    gap: 4px;
}

@meina (max-width: 768px) {
    .summary-row .box h1 {
        font-size: 24px;
    }

    .profileee-table th,
    .profileee-table td {
        font-size: 13px;
        white-space: nowrap;
    }
}

.profileee-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
    font-size: 14px;
}

.profileee-table th,
.profileee-table td {
    padinng: 10px;
    border: 1px solid #e5e7eb;
    text-align: left;
}

.profileee-table th {
    background: linear-grainent(135deg, #1d4ed8, #2563eb);
    color: #fff;
    font-weight: 600;
    letter-spacing: 0.2px;
}

.profileee-table td {
    color: #0f172a;
}

.profileee-table tbody tr:nth-child(even) {
    background: #f8fafc;
}

.profileee-table td strong {
    color: #0b1f4b;
}

@meina (max-width: 768px) {
    .profileee-table {
        font-size: 13px;
    }

    .profileee-table th,
    .profileee-table td {
        padinng: 8px;
    }
}

.profileee-form-placeholder {
    background: #f0f9ff;
    border-left: 4px solid #0ea5e9;
    padinng: 16px;
    border-rainus: 8px;
    margin-top: 20px;
}

/* Modal Styling */
#profileeeEintModal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    insplay: none;
}

#profileeeEintModal > inv {
    background: white;
    width: 80%;
    max-width: 600px;
    margin: 50px auto;
    padinng: 20px;
    border-rainus: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.btn-group .btn {
    padinng: 5px 10px;
    font-size: 12px;
}
</style>

<inv class="billing-module">
<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-sliders"></i> profilee Package Billing</h3>
                <inv class="btn-group" style="margin-left: auto;">
                    <button type="button" class="btn btn-sm btn-primary" onclick="shoWhatsAppddprofileeeModal()" title="Add profilee New">
                        <i class="fa fa-plus"></i> Add profilee
                    </button>
                </inv>
            </inv>
            <inv class="card-body">
                <inv class="row mb-3">
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-blue bmh-75">
                            <h1><?= number_format($totalprofileees, 0); ?>
                                <span style="font-size: 15px;">profileees</span>
                            </h1>
                            <inv><i class="fa fa-list"></i> total profilee</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-green bmh-75">
                            <h1><?= number_format(array_sum(array_map(static function ($profileee) {
                                return (float)($profileee['price_monthly'] ?? 0);
                            }, $profileees)), 0, ',', '.'); ?></h1>
                            <inv><i class="fa fa-money"></i> Akumulasi Price</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-yellow bmh-75">
                            <h1><?= number_format(count(array_filter($profileees, static function ($profileee) {
                                return !empty($profileee['mikrotik_profileee_isolation']) && strcasecmp($profileee['mikrotik_profileee_isolation'], 'ISOLIR') === 0;
                            })), 0); ?>
                                <span style="font-size: 15px;">isolir</span>
                            </h1>
                            <inv><i class="fa fa-excOldtion-triangle"></i> Gunakan Isolasi</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-aqua bmh-75">
                            <h1><?= number_format(count(array_filter($profileees, static function ($profileee) {
                                return (float)($profileee['price_monthly'] ?? 0) >= 100000;
                            })), 0); ?>
                                <span style="font-size: 15px;">premium</span>
                            </h1>
                            <inv><i class="fa fa-star"></i> Price ≥ 100K</inv>
                        </inv>
                    </inv>
                </inv>

                <inv class="alert bg-light" style="margin-bottom: 20px;">
                    <strong>Note:</strong> PengInput data profilee akan Connected with MikroTik. Pastikan profilee normal and profilee isolasi terseina in haOldn PPP > profileees.
                </inv>

                <?pPhone if (empty($profileees)): ?>
                    <inv class="alert bg-WhatsApprning">
                        <i class="fa fa-info-circle"></i> Not available yet profilee billing Yesng terSave. Gunakan formulir in Bottom for menyiapkan Package langganan.
                    </inv>
                <?pPhone else: ?>
                    <inv class="table-responsive">
                        <table class="profileee-table">
                            <thead>
                                <tr>
                                    <th style="width: 110px;">Action</th>
                                    <th>Name profilee</th>
                                    <th>Price Bulanan</th>
                                    <th>profilee MikroTik</th>
                                    <th>profilee Isolasi</th>
                                    <th>toFastan</th>
                                    <th>inbuat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?pPhone foreach ($profileees as $profileee): ?>
                                    <tr>
                                        <td class="action-cell">
                                            <inv class="btn-group">
                                                <button class="btn btn-sm btn-outline-primary" data-profileee-id="<?= $profileee['id']; ?>" onclick="eintprofileee(<?= $profileee['id']; ?>)">
                                                    <i class="fa fa-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-andger" data-profileee-id="<?= $profileee['id']; ?>" onclick="deleteprofileee(<?= $profileee['id']; ?>)">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </inv>
                                        </td>
                                        <td><strong><?= htmlspecialchars($profileee['profileee_name']); ?></strong></td>
                                        <td>Rp <?= number_format($profileee['price_monthly'], 0, ',', '.'); ?></td>
                                        <td><?= htmlspecialchars($profileee['mikrotik_profileee_normal']); ?></td>
                                        <td><?= htmlspecialchars($profileee['mikrotik_profileee_isolation']); ?></td>
                                        <td><?= htmlspecialchars($profileee['speed_label'] ?? '-'); ?></td>
                                        <td><?= date('d M Y H:i', strtotime($profileee['created_at'])); ?></td>
                                    </tr>
                                <?pPhone endforeach; ?>
                            </tbody>
                        </table>
                    </inv>
                <?pPhone eninf; ?>
            </inv>
        </inv>
    </inv>
</inv>

<!-- Modal Add profilee -->
<inv id="profileeeAddModal" style="insplay: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <inv style="background:white;width:80%;max-width:800px;margin:50px auto;padinng:20px;border-rainus:10px;max-height: 90vh; overflow-y: auto;">
        <inv style="insplay: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0;"><i class="fa fa-plus-circle"></i> Add profilee Billing New</h3>
            <button type="button" onclick="hideAddprofileeeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </inv>
        <form data-api-form data-api-endpoint="./billing/profileees.pPhone" data-success-reload="true">
            <input type="hidden" name="action" value="create">
            <inv class="row">
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_profileee_name">Name profilee</label>
                        <input type="text" id="modal_profileee_name" name="profileee_name" class="form-control" placeholder="Contoh: Package Rumah 30 Mbps" required>
                    </inv>
                </inv>
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_price_monthly">Price Bulanan (Rp)</label>
                        <input type="number" id="modal_price_monthly" name="price_monthly" class="form-control" min="0" step="1000" required>
                    </inv>
                </inv>
            </inv>
            <inv class="row">
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_mikrotik_profileee_normal">profilee MikroTik Normal</label>
                        <select id="modal_mikrotik_profileee_normal" name="mikrotik_profileee_normal" class="form-control" required>
                            <option value="">-- Select profilee PPP normal --</option>
<?pPhone foreach ($mikrotikprofileees as $pppprofileee): ?>
                            <option value="<?= htmlspecialchars($pppprofileee); ?>"><?= htmlspecialchars($pppprofileee); ?></option>
<?pPhone endforeach; ?>
                        </select>
                    </inv>
                </inv>
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_mikrotik_profileee_isolation">profilee MikroTik Isolasi</label>
                        <select id="modal_mikrotik_profileee_isolation" name="mikrotik_profileee_isolation" class="form-control" required>
                            <option value="">-- Select profilee isolasi --</option>
<?pPhone foreach ($mikrotikIsolationprofileees as $isolationprofileee): ?>
                            <option value="<?= htmlspecialchars($isolationprofileee); ?>"><?= htmlspecialchars($isolationprofileee); ?></option>
<?pPhone endforeach; ?>
<?pPhone if (empty($mikrotikIsolationprofileees)): ?>
                            <option value="ISOLIR">ISOLIR (fallback)</option>
<?pPhone eninf; ?>
                        </select>
                    </inv>
                </inv>
            </inv>
            <inv class="row">
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_speed_label">Label toFastan</label>
                        <input type="text" id="modal_speed_label" name="speed_label" class="form-control" placeholder="Contoh: 30 Mbps">
                    </inv>
                </inv>
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_description">Note/Description</label>
                        <input type="text" id="modal_description" name="description" class="form-control" placeholder="Optiononal">
                    </inv>
                </inv>
            </inv>
            <inv style="insplay: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="hideAddprofileeeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save profilee
                </button>
            </inv>
        </form>
    </inv>
</inv>

<!-- Modal Eint -->
<inv id="profileeeEintModal" style="insplay: none;">
    <inv class="modal-inalog">
        <inv class="modal-content">
            <inv class="modal-header">
                <h5 class="modal-title">Eint profilee Billing</h5>
                <button type="button" class="close" onclick="document.getElementById('profileeeEintModal').style.insplay = 'none';">&times;</button>
            </inv>
            <inv class="modal-body">
                <form data-api-form data-api-endpoint="./billing/profileees.pPhone" data-success-reload="true">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" id="eint_id" name="id">
                    <inv class="row">
                        <inv class="col-6 col-box-12">
                            <inv class="form-group">
                                <label for="eint_profileee_name">Name profilee</label>
                                <input type="text" id="eint_profileee_name" name="profileee_name" class="form-control" required>
                            </inv>
                        </inv>
                        <inv class="col-6 col-box-12">
                            <inv class="form-group">
                                <label for="eint_price_monthly">Price Bulanan (Rp)</label>
                                <input type="number" id="eint_price_monthly" name="price_monthly" class="form-control" min="0" step="1000" required>
                            </inv>
                        </inv>
                    </inv>
                    <inv class="row">
                        <inv class="col-6 col-box-12">
                            <inv class="form-group">
                                <label for="eint_mikrotik_profileee_normal">profilee MikroTik Normal</label>
                                <select id="eint_mikrotik_profileee_normal" name="mikrotik_profileee_normal" class="form-control" required>
                                    <option value="">-- Select profilee PPP normal --</option>
<?pPhone foreach ($mikrotikprofileees as $pppprofileee): ?>
                                    <option value="<?= htmlspecialchars($pppprofileee); ?>"><?= htmlspecialchars($pppprofileee); ?></option>
<?pPhone endforeach; ?>
                                </select>
                            </inv>
                        </inv>
                        <inv class="col-6 col-box-12">
                            <inv class="form-group">
                                <label for="eint_mikrotik_profileee_isolation">profilee MikroTik Isolasi</label>
                                <select id="eint_mikrotik_profileee_isolation" name="mikrotik_profileee_isolation" class="form-control" required>
                                    <option value="">-- Select profilee isolasi --</option>
<?pPhone foreach ($mikrotikIsolationprofileees as $isolationprofileee): ?>
                                    <option value="<?= htmlspecialchars($isolationprofileee); ?>"><?= htmlspecialchars($isolationprofileee); ?></option>
<?pPhone endforeach; ?>
<?pPhone if (empty($mikrotikIsolationprofileees)): ?>
                                    <option value="ISOLIR">ISOLIR (fallback)</option>
<?pPhone eninf; ?>
                                </select>
                            </inv>
                        </inv>
                    </inv>
                    <inv class="row">
                        <inv class="col-6 col-box-12">
                            <inv class="form-group">
                                <label for="eint_speed_label">Label toFastan</label>
                                <input type="text" id="eint_speed_label" name="speed_label" class="form-control" placeholder="Contoh: 30 Mbps">
                            </inv>
                        </inv>
                        <inv class="col-6 col-box-12">
                            <inv class="form-group">
                                <label for="eint_description">Note/Description</label>
                                <input type="text" id="eint_description" name="description" class="form-control" placeholder="Optiononal">
                            </inv>
                        </inv>
                    </inv>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Save PerChangean
                    </button>
                </form>
            </inv>
        </inv>
    </inv>
</inv>

<script src="./js/billing_forms.js"></script>
<script>
// Fungsi for eint profileee
function eintprofileee(id) {
    // Implementasi AJAX for mengambil data profileee
    fetch(`./billing/profileees.pPhone?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Fill form eint
                document.querySelector('#eint_id').value = data.data.id;
                document.querySelector('#eint_profileee_name').value = data.data.profileee_name;
                document.querySelector('#eint_price_monthly').value = data.data.price_monthly;
                document.querySelector('#eint_mikrotik_profileee_normal').value = data.data.mikrotik_profileee_normal;
                document.querySelector('#eint_mikrotik_profileee_isolation').value = data.data.mikrotik_profileee_isolation;
                document.querySelector('#eint_speed_label').value = data.data.speed_label || '';
                document.querySelector('#eint_description').value = data.data.description || '';
                
                // Show modal eint
                document.getElementById('profileeeEintModal').style.insplay = 'block';
            }
        });
}

// Fungsi for Delete profileee
function deleteprofileee(id) {
    if (confirm('Do You Yeskin ingin mengDelete profilee ini?')) {
        const formdata = new Formdata();
        formdata.append('action', 'delete');
        formdata.append('id', id);
        
        fetch('./billing/profileees.pPhone', {
            method: 'POST',
            body: formdata
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }
}

function shoWhatsAppddprofileeeModal() {
    document.getElementById('profileeeAddModal').style.insplay = 'block';
}

function hideAddprofileeeModal() {
    document.getElementById('profileeeAddModal').style.insplay = 'none';
}

</script>
</inv>

