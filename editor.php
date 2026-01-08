<?php
session_start();

// --- CONFIGURAZIONE ---
$PASSWORD_ACCESSO = "tua_password_qui"; // CAMBIA QUESTA PASSWORD
$dbfile = __DIR__ . '/postit.db';
// ----------------------

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if (!isset($_SESSION['autenticato'])) {
    if (isset($_POST['login_pass']) && $_POST['login_pass'] === $PASSWORD_ACCESSO) {
        $_SESSION['autenticato'] = true;
    } else {
        ?>
        <!DOCTYPE html>
        <html>
        <head><title>Accesso Riservato</title><style>body{font-family:sans-serif;display:flex;justify-content:center;padding:100px;background:#f4f4f4;}.login{background:white;padding:30px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}</style></head>
        <body>
            <div class="login">
                <h3>Amministrazione Post-it</h3>
                <form method="POST">
                    <input type="password" name="login_pass" autofocus style="padding:10px;width:200px" placeholder="Password">
                    <button type="submit" style="padding:10px">Entra</button>
                </form>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

$messaggio = "";
try {
    $db = new PDO('sqlite:' . $dbfile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // AZIONE: MIGRAZIONE
    if (isset($_POST['action']) && $_POST['action'] === 'migrate') {
        $stmt = $db->prepare("UPDATE notes SET ip = ? WHERE ip = ?");
        $stmt->execute([$_POST['new_ip'], $_POST['old_ip']]);
        $count = $stmt->rowCount();
        $messaggio = "<div class='success'>✅ Aggiornate $count note da {$_POST['old_ip']} a {$_POST['new_ip']}!</div>";
    }

    // AZIONE: ELIMINAZIONE MASSIVA
    if (isset($_POST['action']) && $_POST['action'] === 'delete_ip') {
        $stmt = $db->prepare("DELETE FROM notes WHERE ip = ?");
        $stmt->execute([$_POST['target_ip']]);
        $count = $stmt->rowCount();
        $messaggio = "<div class='error' style='background:#fff3cd; color:#856404;'>🗑️ Eliminate definitivamente $count note dell'IP {$_POST['target_ip']}.</div>";
    }

    $stmt = $db->query("SELECT ip, COUNT(*) as totale, GROUP_CONCAT(content, ' | ') as testi FROM notes GROUP BY ip ORDER BY totale DESC");
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $messaggio = "<div class='error'>Errore: " . $e->getMessage() . "</div>";
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Admin Post-it PRO</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #eef2f3; margin: 0; padding: 20px; }
        .container { max-width: 1100px; margin: 0 auto; background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; margin-bottom: 20px; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; table-layout: fixed; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; vertical-align: top; }
        th { background: #f8f9fa; }
        .col-ip { width: 140px; }
        .col-qty { width: 60px; }
        .col-content { width: auto; font-size: 0.85rem; color: #555; }
        .col-action { width: 180px; }
        .preview-text { display: block; max-height: 80px; overflow-y: auto; white-space: pre-wrap; background: #fafafa; padding: 8px; border: 1px solid #eee; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
        .btn { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.85rem; font-weight: bold; margin-bottom: 5px; display: inline-block; }
        .btn-move { background: #007bff; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .form-box { background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #ddd; }
        input[type="text"] { width: calc(45% - 10px); padding: 10px; margin: 10px 5px; border: 1px solid #ccc; border-radius: 4px; }
        .btn-main { background: #28a745; color: white; border: none; padding: 12px; border-radius: 4px; cursor: pointer; width: 100%; font-weight: bold; }
        .logout { color: #d9534f; text-decoration: none; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>🛠️ Pannello Controllo Database Post-it</h2>
        <a href="?logout=1" class="logout">Logout</a>
    </div>

    <?php echo $messaggio; ?>

    <table>
        <thead>
            <tr>
                <th class="col-ip">IP Utente</th>
                <th class="col-qty">Q.tà</th>
                <th class="col-content">Anteprima Contenuti</th>
                <th class="col-action">Azioni Rapide</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stats as $row): ?>
            <tr>
                <td><code><?php echo htmlspecialchars($row['ip']); ?></code></td>
                <td><?php echo $row['totale']; ?></td>
                <td class="col-content">
                    <div class="preview-text"><?php echo htmlspecialchars($row['testi']); ?></div>
                </td>
                <td>
                    <button class="btn btn-move" onclick="selezionaIp('<?php echo htmlspecialchars($row['ip']); ?>')">Sposta</button>
                    
                    <form method="POST" style="display:inline;" onsubmit="return confermaElimina('<?php echo htmlspecialchars($row['ip']); ?>')">
                        <input type="hidden" name="action" value="delete_ip">
                        <input type="hidden" name="target_ip" value="<?php echo htmlspecialchars($row['ip']); ?>">
                        <button type="submit" class="btn btn-delete">Elimina Tutto</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="form-box">
        <h3>Migrazione Massiva (Sposta Note)</h3>
        <form method="POST" onsubmit="return confermaCambio()">
            <input type="hidden" name="action" value="migrate">
            <input type="text" name="old_ip" id="old_ip" placeholder="IP Origine" required>
            <input type="text" name="new_ip" placeholder="IP Destinazione" required>
            <button type="submit" class="btn-main">ESEGUI SPOSTAMENTO</button>
        </form>
    </div>
</div>

<script>
function selezionaIp(ip) {
    document.getElementById('old_ip').value = ip;
    document.getElementById('old_ip').scrollIntoView({ behavior: 'smooth' });
}

function confermaCambio() {
    return confirm("Sei sicuro di voler SPOSTARE tutte le note a questo nuovo IP?");
}

function confermaElimina(ip) {
    return confirm("❗❗❗ ATTENZIONE PERICOLO ❗❗❗\n\nStai per CANCELLARE DEFINITIVAMENTE tutte le note dell'IP: " + ip + "\n\nQuesta azione NON è reversibile. Vuoi procedere?");
}
</script>

</body>
</html>
