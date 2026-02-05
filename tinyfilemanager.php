<?php
/**
 * Hardened User File Manager  (Bootstrap UX)
 * GPL‑3.0 licence
 * Each logged‑in user may only work in /boingai/assistant/{user_id}/  Change user root
 */

session_start();
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
    header('HTTP/1.1 403 Forbidden'); exit('HTTPS required');
}
if (!isset($_SESSION['user_id'])) { header('HTTP/1.1 403 Forbidden'); exit('Not authenticated'); }

$user_id = basename($_SESSION['user_id']);
$root = $_SERVER['DOCUMENT_ROOT'] . "/boingai/assistant/$user_id";
if (!is_dir($root)) mkdir($root,0750,true);
define('USER_ROOT', realpath($root));

$allow_upload = ['jpg','jpeg','png','txt','log','pdf','mp4','mp3','webm','video','html','css','js','json'];
$allow_edit   = ['txt','html','css','js','json'];

function enc($t){return htmlspecialchars($t,ENT_QUOTES,'UTF-8');}
function ext($f){return strtolower(pathinfo($f,PATHINFO_EXTENSION));}
function allowed($f,$arr){return in_array(ext($f),$arr,true);}
function clean_rel($p){return trim(str_replace(['\\'],'/',$p),'/');}
function abs_path($rel){
    $rel = clean_rel($rel);
    $test = realpath(USER_ROOT.'/'.$rel);
    return ($test && str_starts_with($test,USER_ROOT)) ? $test : USER_ROOT;
}
$rel = isset($_GET['p']) ? clean_rel($_GET['p']) : '';
$current = abs_path($rel);
$root_url = "https://".$_SERVER['HTTP_HOST']."/boingai/assistant/$user_id";

/* ---------- actions ---------- */
// upload
if (isset($_FILES['file']['name'])) {
    $f = basename($_FILES['file']['name']);
    if(!allowed($f,$allow_upload)) die("Extension not permitted");
    move_uploaded_file($_FILES['file']['tmp_name'],$current.'/'.$f);
    header("Location:?p=".urlencode($rel)); exit;
}
// new folder
if(isset($_POST['newfolder'])){
    @mkdir($current.'/'.basename($_POST['newfolder']),0750);
    header("Location:?p=".urlencode($rel)); exit;
}
// new file
if(isset($_POST['newfile'])){
    $nf = basename($_POST['newfile']);
    if(!allowed($nf,$allow_edit)) die("Not an allowed extension");
    if(!file_exists($current.'/'.$nf)) file_put_contents($current.'/'.$nf,'');
    header("Location:?p=".urlencode($rel)."&edit=".urlencode($nf)); exit;
}
// delete
if(isset($_GET['del'])){
    $del=basename($_GET['del']);
    $p=$current.'/'.$del;
    if(is_file($p)) unlink($p);
    elseif(is_dir($p)) { array_map('unlink',glob("$p/*")); rmdir($p);}
    header("Location:?p=".urlencode($rel)); exit;
}
// rename
if(isset($_POST['rename_from'],$_POST['rename_to'])){
    @rename($current.'/'.basename($_POST['rename_from']),
            $current.'/'.basename($_POST['rename_to']));
    header("Location:?p=".urlencode($rel)); exit;
}
// save edited file
if(isset($_POST['savefile'],$_POST['filename'])){
    $f = basename($_POST['filename']);
    if(!allowed($f,$allow_edit)) die("Not editable");
    file_put_contents($current.'/'.$f,$_POST['contents']);
    header("Location:?p=".urlencode($rel)); exit;
}
// download
if(isset($_GET['dl'])){
    $f=basename($_GET['dl']); $p=$current.'/'.$f;
    if(is_file($p)){
        header('Content-Type:application/octet-stream');
        header('Content-Disposition:attachment;filename="'.$f.'"');
        readfile($p); exit;
    }
}

$items = array_diff(scandir($current),['.','..']);
$parent = $rel ? dirname($rel) : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Workspace – <?=enc($user_id)?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
body{background:#f8f9fa}
.filename i{margin-right:6px;color:#0d6efd}
textarea{width:100%;font-family:monospace;height:70vh}
</style>
</head>
<body>
<div class="container py-4">
<h4 class="mb-3"><i class="fa fa-folder-open"></i> <?=enc("/$rel")?></h4>

<div class="mb-3">
  <?php if($rel!==''):?><a href="?p=<?=urlencode($parent)?>" class="btn btn-outline-secondary btn-sm"><i class="fa fa-level-up"></i> Back</a><?php endif;?>
</div>

<!-- upload / new -->
<div class="card mb-3"><div class="card-body">
  <form method="post" enctype="multipart/form-data" class="row g-2 align-items-center">
    <div class="col-auto"><input type="file" name="file" class="form-control" required></div>
    <div class="col-auto"><button class="btn btn-success btn-sm"><i class="fa fa-upload"></i> Upload</button></div>
  </form>
  <form method="post" class="row g-2 align-items-center mt-2">
    <div class="col-auto"><input name="newfolder" placeholder="New folder" class="form-control" required></div>
    <div class="col-auto"><button class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Folder</button></div>
  </form>
  <form method="post" class="row g-2 align-items-center mt-2">
    <div class="col-auto"><input name="newfile" placeholder="newfile.txt" class="form-control" required></div>
    <div class="col-auto"><button class="btn btn-secondary btn-sm"><i class="fa fa-file-text-o"></i> File</button></div>
  </form>
</div></div>

<!-- listing -->
<table class="table table-sm table-hover align-middle">
<thead class="table-light"><tr><th>Name</th><th>Type</th><th>Modified</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($items as $f):
  $p="$current/$f"; $isDir=is_dir($p); ?>
<tr>
<td class="filename">
  <?php if($isDir){?>
    <i class="fa fa-folder"></i><a href="?p=<?=urlencode(trim("$rel/$f",'/'))?>"><?=enc($f)?></a>
  <?php } else { ?>
    <i class="fa fa-file-o"></i><?=enc($f)?>
  <?php } ?>
</td>
<td><?=$isDir?'Folder':strtoupper(ext($f))?></td>
<td><?=date('Y-m-d H:i',filemtime($p))?></td>
<td>
  <?php if(!$isDir){?>
    <a href="<?=$root_url.'/'.($rel?enc($rel).'/':'').enc($f)?>" target="_blank" class="btn btn-sm btn-outline-success" title="Direct link"><i class="fa fa-link"></i></a>
    <a href="?p=<?=urlencode($rel)?>&dl=<?=urlencode($f)?>" class="btn btn-sm btn-outline-primary" title="Download"><i class="fa fa-download"></i></a>
    <?php if(allowed($f,$allow_edit)):?>
    <a href="?p=<?=urlencode($rel)?>&edit=<?=urlencode($f)?>" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa fa-pencil"></i></a>
    <?php endif;?>
  <?php } ?>
  <a href="?p=<?=urlencode($rel)?>&del=<?=urlencode($f)?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Delete <?=enc($f)?> ?');"><i class="fa fa-trash"></i></a>
  <button class="btn btn-sm btn-outline-dark" onclick="showRename('<?=enc($f)?>');return false;" title="Rename"><i class="fa fa-text-width"></i></button>
</td>
</tr>
<?php endforeach;?>
</tbody></table>

<!-- Rename modal -->
<div class="modal fade" id="rename" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Rename item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="rename_from" id="rename_from">
        <label class="form-label">New name</label>
        <input type="text" name="rename_to" id="rename_to" class="form-control" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Rename</button>
      </div>
    </form>
  </div>
</div>

<?php
// file editor
if (isset($_GET['edit'])) {
    $f = basename($_GET['edit']);
    $editp = $current . '/' . $f;
    if (is_file($editp) && allowed($f, $allow_edit)) {
        $contents = htmlspecialchars(file_get_contents($editp));
        echo '
        <hr>
        <h5><i class="fa fa-pencil"></i> Editing: ' . enc($f) . '</h5>
        <form method="post">
          <input type="hidden" name="filename" value="' . enc($f) . '">
          <textarea name="contents" class="form-control mb-2" rows="25">' . $contents . '</textarea>
          <button type="submit" name="savefile" class="btn btn-success"><i class="fa fa-save"></i> Save</button>
          <a href="?p=' . urlencode($rel) . '" class="btn btn-outline-secondary">Cancel</a>
        </form>';
    }
}
?>
</div><!-- container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showRename(name){
  document.getElementById('rename_from').value = name;
  document.getElementById('rename_to').value = name;
  var modal = new bootstrap.Modal(document.getElementById('rename'));
  modal.show();
}
</script>
</body>
</html>
