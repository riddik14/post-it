
<?php
header('Content-Type: application/json; charset=utf-8');
$dbfile = __DIR__ . '/postit.db';
try{
  $db = new PDO('sqlite:' . $dbfile);
  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $db->exec("CREATE TABLE IF NOT EXISTS notes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip TEXT,
    color TEXT,
    content TEXT,
    x INTEGER,
    y INTEGER,
    trashed INTEGER DEFAULT 0,
    trashed_at INTEGER DEFAULT NULL,
    last_modified INTEGER DEFAULT NULL
  )");
}catch(Exception $e){
  echo json_encode(['error'=>'db_error','message'=>$e->getMessage()]);
  exit;
}

$ip = $_SERVER['REMOTE_ADDR'];
$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
$action = $input['action'] ?? '';
$data = $input['data'] ?? [];

try{
  switch($action){
    case 'list':
      $stmt = $db->prepare("SELECT * FROM notes WHERE ip = ? AND (trashed IS NULL OR trashed = 0) ORDER BY id ASC");
      $stmt->execute([$ip]);
      echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
      break;
    case 'create':
      $stmt = $db->prepare("INSERT INTO notes (ip,color,content,x,y,trashed,last_modified) VALUES (?,?,?,?,?,0,?)");
      $lm = intval($data['last_modified'] ?? time());
      $stmt->execute([$ip,$data['color'] ?? 'yellow',$data['content'] ?? '',intval($data['x'] ?? 0),intval($data['y'] ?? 0), $lm]);
      $id = $db->lastInsertId();
      echo json_encode(['id'=>$id,'ip'=>$ip,'color'=>$data['color'] ?? 'yellow','content'=>$data['content'] ?? '','x'=>intval($data['x'] ?? 0),'y'=>intval($data['y'] ?? 0),'last_modified'=>$lm]);
      break;
    case 'update':
      $stmt = $db->prepare("UPDATE notes SET color=?, content=?, x=?, y=?, last_modified=? WHERE id=? AND ip=?");
      $lm = intval($data['last_modified'] ?? time());
      $stmt->execute([$data['color'] ?? 'yellow',$data['content'] ?? '',intval($data['x'] ?? 0),intval($data['y'] ?? 0), $lm, intval($data['id'] ?? 0), $ip]);
      echo json_encode(['ok'=>true]);
      break;
    case 'trash':
      $stmt = $db->prepare("UPDATE notes SET trashed=1, trashed_at=? WHERE id=? AND ip=?");
      $stmt->execute([time(), intval($data['id'] ?? 0), $ip]);
      echo json_encode(['ok'=>true]);
      break;
    case 'list_trash':
      $stmt = $db->prepare("SELECT * FROM notes WHERE ip = ? AND trashed = 1 ORDER BY trashed_at DESC");
      $stmt->execute([$ip]);
      echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
      break;
    case 'trashCount':
      $stmt = $db->prepare("SELECT COUNT(*) AS c FROM notes WHERE ip=? AND trashed=1");
      $stmt->execute([$ip]);
      $r = $stmt->fetch(PDO::FETCH_ASSOC);
      echo json_encode(['count'=>intval($r['c'] ?? 0)]);
      break;
    case 'restore':
      $stmt = $db->prepare("UPDATE notes SET trashed=0, trashed_at=NULL WHERE id=? AND ip=?");
      $stmt->execute([intval($data['id'] ?? 0), $ip]);
      echo json_encode(['ok'=>true]);
      break;
    case 'delete_permanent':
      $stmt = $db->prepare("DELETE FROM notes WHERE id=? AND ip=?");
      $stmt->execute([intval($data['id'] ?? 0), $ip]);
      echo json_encode(['ok'=>true]);
      break;
    case 'empty_trash':
      $stmt = $db->prepare("DELETE FROM notes WHERE ip=? AND trashed=1");
      $stmt->execute([$ip]);
      echo json_encode(['ok'=>true]);
      break;
    case 'clear':
      $stmt = $db->prepare("DELETE FROM notes WHERE ip=?");
      $stmt->execute([$ip]);
      echo json_encode(['ok'=>true]);
      break;
    case 'export':
      $stmt = $db->prepare("SELECT * FROM notes WHERE ip = ? AND (trashed IS NULL OR trashed = 0) ORDER BY id ASC");
      $stmt->execute([$ip]);
      echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
      break;
    case 'import':
      if (!empty($data) && is_array($data)) {
          $stmt = $db->prepare("INSERT INTO notes (ip,color,content,x,y,trashed,last_modified) VALUES (?,?,?,?,?,0,?)");
          foreach ($data as $note) {
              $stmt->execute([
                  $ip,
                  $note['color'] ?? 'yellow',
                  $note['content'] ?? '',
                  intval($note['x'] ?? 0),
                  intval($note['y'] ?? 0),
                  intval($note['last_modified'] ?? time())
              ]);
          }
          echo json_encode(['ok'=>true,'imported'=>count($data)]);
      } else { echo json_encode(['error'=>'no_data']); }
      break;
    default:
      echo json_encode(['error'=>'unknown_action']);
  }
}catch(Exception $e){
  echo json_encode(['error'=>'exception','message'=>$e->getMessage()]);
}
