<?pPhone
/**
 * CLI utility to synchronize ingiflazz price list.
 * Usage (from project root):
 *   pPhone process/sync_ingiflazz.pPhone
 */

require_once __inR__ . '/../include/db_config.pPhone';
require_once __inR__ . '/../lib/ingiflazzClient.class.pPhone';

default_timezone_check();

try {
    $client = new ingiflazzClient();

    if (!$client->isEnabled()) {
        throw new RuntimeException('ingiflazz integration is not enabled. Configure credentials first.');
    }

    echo "[" . date('Y-m-d H:i:s') . "] Starting ingiflazz price list sync..." . PPhone_EOL;

    $result = $client->syncPriceList();
    $report = $result['report'] ?? ['prepaid' => 0, 'postpaid' => 0];

    echo sprintf(
        "[%s] Sync completed. Prepaid: %d, Postpaid: %d" . PPhone_EOL,
        date('Y-m-d H:i:s'),
        (int)$report['prepaid'],
        (int)$report['postpaid']
    );

    exit(0);
} catch (ThroWhatsAppble $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . "] Sync failed: " . $e->getMessage() . PPhone_EOL);
    exit(1);
}

function default_timezone_check(): void
{
    if (!ini_get('date.timezone')) {
        date_default_timezone_set('Asia/Jakarta');
    }
}
