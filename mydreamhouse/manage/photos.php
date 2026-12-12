<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role(['admin','builder']);
$role=role(); $uid=(int)user()['id']; $allowed=allowed_properties();
$ids=array_keys($allowed); $marks=$ids?implode(',',array_fill(0,count($ids),'?')):'';
$firstUnit=[]; $unitCounts=[]; $photoCounts=[];
if($ids){
    foreach(q("SELECT indi_property_id,p_id FROM individual_property WHERE p_id IN ($marks) ORDER BY indi_property_id",$ids)->fetchAll() as $unit){
        $pid=(int)$unit['p_id']; $unitCounts[$pid]=($unitCounts[$pid]??0)+1;
        if(!isset($firstUnit[$pid]))$firstUnit[$pid]=(int)$unit['indi_property_id'];
    }
    foreach(q("SELECT i.p_id,COUNT(d.document_id) image_count FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE d.document_type='Property Image' AND i.p_id IN ($marks) GROUP BY i.p_id",$ids)->fetchAll() as $count)
        $photoCounts[(int)$count['p_id']]=(int)$count['image_count'];
}
$videoRows=$ids?q("SELECT p_id,p_video_url FROM property WHERE p_id IN ($marks)",$ids)->fetchAll():[];
$videoUrls=[];foreach($videoRows as $row)$videoUrls[(int)$row['p_id']]=$row['p_video_url'];
$brochureRows=$ids?q("SELECT d.document_id,d.document_name,d.file_path,d.description,i.p_id FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE d.document_type='Project Brochure' AND i.p_id IN ($marks) ORDER BY d.document_id DESC",$ids)->fetchAll():[];
$brochures=[];foreach($brochureRows as $row)if(!isset($brochures[(int)$row['p_id']]))$brochures[(int)$row['p_id']]=$row;

function valid_brochure_upload(array $file,?string &$error): bool {
    $uploadError=(int)($file['error']??UPLOAD_ERR_NO_FILE);
    if($uploadError!==UPLOAD_ERR_OK){$error=match($uploadError){UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE=>'The server rejected this upload before validation. Its PHP upload limit must be configured for files up to 50 MB.',UPLOAD_ERR_PARTIAL=>'The PDF upload was incomplete. Please try again.',UPLOAD_ERR_NO_FILE=>'Choose a PDF brochure to upload.',UPLOAD_ERR_NO_TMP_DIR,UPLOAD_ERR_CANT_WRITE,UPLOAD_ERR_EXTENSION=>'The server could not receive the PDF. Please contact the administrator.',default=>'The PDF upload failed. Please try again.'};return false;}
    if(($file['size']??0)<1 || $file['size']>50*1024*1024){$error='The PDF must be between 1 byte and 50 MB.';return false;}
    if(strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION))!=='pdf'){$error='Only PDF files are accepted.';return false;}
    $finfo=new finfo(FILEINFO_MIME_TYPE);if($finfo->file($file['tmp_name'])!=='application/pdf'){$error='The uploaded file is not a valid PDF.';return false;}
    $handle=@fopen($file['tmp_name'],'rb');$signature=$handle?fread($handle,5):'';if($handle)fclose($handle);
    if($signature!=='%PDF-'){$error='The PDF file signature is invalid.';return false;}
    return true;
}
function store_brochure_upload(array $file): string {
    if(!is_dir(UPLOAD_DIR)&&!mkdir(UPLOAD_DIR,0700,true)&&!is_dir(UPLOAD_DIR))throw new RuntimeException('Private file storage could not be created.');
    $name=bin2hex(random_bytes(24)).'.pdf';
    if(!move_uploaded_file($file['tmp_name'],rtrim(UPLOAD_DIR,'/\\').DIRECTORY_SEPARATOR.$name))throw new RuntimeException('The brochure could not be stored.');
    return 'uploads/'.$name;
}

function property_photo_access(int $documentId,array $allowed): ?array {
    $row=q("SELECT d.document_id,d.document_name,d.file_path,d.upload_date,d.indi_property_id,i.p_id,p.p_name FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id JOIN property p ON p.p_id=i.p_id WHERE d.document_id=? AND d.document_type='Property Image'",[$documentId])->fetch();
    return $row && isset($allowed[(int)$row['p_id']]) ? $row : null;
}

function validate_property_photo(array $file,?string &$error): ?string {
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK){$error='Choose a valid JPG or PNG image.';return null;}
    if(($file['size']??0)<1 || $file['size']>UPLOAD_MAX_BYTES){$error='Each image must be between 1 byte and 5 MB.';return null;}
    $extension=strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));
    $mimes=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
    if(!isset($mimes[$extension])){$error='Property photos must be JPG or PNG images.';return null;}
    $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']);
    $image=@getimagesize($file['tmp_name']);
    if($mime!==$mimes[$extension] || !$image || $image['mime']!==$mimes[$extension]){$error='The image content does not match its file extension.';return null;}
    if($image[0]>12000 || $image[1]>12000 || $image[0]*$image[1]>50000000){$error='The image dimensions are too large.';return null;}
    return $extension;
}

function move_property_photo(array $file,string $extension,?string &$error): ?string {
    if(!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR,0700,true) && !is_dir(UPLOAD_DIR)){$error='Private image storage could not be created.';return null;}
    $filename=bin2hex(random_bytes(24)).'.'.$extension;
    if(!move_uploaded_file($file['tmp_name'],rtrim(UPLOAD_DIR,'/\\').DIRECTORY_SEPARATOR.$filename)){$error='Could not store the image.';return null;}
    return 'uploads/'.$filename;
}

$selectedProperty=(int)($_GET['p_id']??0); $errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check(); $action=(string)($_POST['action']??'');
    if($action==='delete'){
        $documentId=(int)($_POST['id']??0); $photo=property_photo_access($documentId,$allowed);
        if($photo){
            try{q('DELETE FROM property_documents WHERE document_id=?',[$documentId]);remove_upload_path($photo['file_path']);flash('success','Property photo deleted.');}
            catch(Throwable $e){flash('error','The photo could not be deleted.');}
            redirect('manage/photos.php?p_id='.(int)$photo['p_id']);
        }
        flash('error','You cannot delete that photo.');redirect('manage/photos.php');
    }
    if($action==='upload'){
        $selectedProperty=(int)($_POST['p_id']??0);
        if(!isset($allowed[$selectedProperty]))$errors[]='Choose a property linked to your account.';
        if(!isset($firstUnit[$selectedProperty]))$errors[]='Add an individual property to this society before uploading photos.';
        $currentCount=(int)q("SELECT COUNT(*) FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE i.p_id=? AND d.document_type='Property Image'",[$selectedProperty])->fetchColumn();
        $batch=$_FILES['photos']??null; $uploads=[];
        if(!$batch || !isset($batch['name']) || !is_array($batch['name']))$errors[]='Choose at least one image.';
        else{
            foreach($batch['name'] as $index=>$originalName){
                $upload=['name'=>$originalName,'type'=>$batch['type'][$index]??'','tmp_name'=>$batch['tmp_name'][$index]??'','error'=>$batch['error'][$index]??UPLOAD_ERR_NO_FILE,'size'=>$batch['size'][$index]??0];
                if($upload['error']===UPLOAD_ERR_NO_FILE)continue;
                $validationError=null;$extension=validate_property_photo($upload,$validationError);
                if($validationError){$errors[]=$validationError;break;}
                $uploads[]=['file'=>$upload,'extension'=>$extension];
            }
        }
        if(!$uploads && !$errors)$errors[]='Choose at least one image.';
        if($currentCount+count($uploads)>30)$errors[]='A society can have up to 30 photos. This one currently has '.$currentCount.'.';

        if(!$errors){
            $savedPaths=[];$pdo=db();$pdo->beginTransaction();
            try{
                foreach($uploads as $index=>$upload){
                    $moveError=null;$path=move_property_photo($upload['file'],$upload['extension'],$moveError);
                    if(!$path)throw new RuntimeException($moveError?:'Could not store an image.');
                    $savedPaths[]=$path;
                    $stem=pathinfo((string)$upload['file']['name'],PATHINFO_FILENAME);
                    $label=trim(preg_replace('/[\x00-\x1F\\\\\/]+/u',' ',(string)$stem));
                    if($label==='')$label='Property photo '.($currentCount+$index+1);
                    $label=function_exists('mb_substr')?mb_substr($label,0,100):substr($label,0,100);
                    q('INSERT INTO property_documents (document_name,document_type,file_path,upload_date,description,indi_property_id) VALUES (?,?,?,?,?,?)',[$label,'Property Image',$path,date('Y-m-d'),null,$firstUnit[$selectedProperty]]);
                }
                $pdo->commit();flash('success',count($uploads).' photo'.(count($uploads)===1?'':'s').' uploaded for '.($allowed[$selectedProperty]?:'the property').'.');redirect('manage/photos.php?p_id='.$selectedProperty);
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();foreach($savedPaths as $path)remove_upload_path($path);$errors[]='The photos could not be saved. Please try again.';}
        }
    }
    if($action==='save_video'){
        $selectedProperty=(int)($_POST['p_id']??0);$video=trim((string)($_POST['p_video_url']??''));
        if(isset($_POST['remove_video']))$video='';
        if(!isset($allowed[$selectedProperty]))$errors[]='Choose a property linked to your account.';
        if($video!==''&&youtube_video_id($video)===null)$errors[]='Enter a valid YouTube or youtu.be URL.';
        if(!$errors){q('UPDATE property SET p_video_url=? WHERE p_id=?',[$video?:null,$selectedProperty]);flash('success',$video?'Property video link saved.':'Property video link removed.');redirect('manage/photos.php?p_id='.$selectedProperty);}
    }
    if($action==='save_brochure'){
        $selectedProperty=(int)($_POST['p_id']??0);$description=trim((string)($_POST['description']??''));$old=$brochures[$selectedProperty]??null;
        if(!isset($allowed[$selectedProperty]))$errors[]='Choose a property linked to your account.';
        if(!isset($firstUnit[$selectedProperty]))$errors[]='Add an individual property to this society before uploading a brochure.';
        $label=trim((string)($allowed[$selectedProperty]??'Project')).' Brochure';
        $label=function_exists('mb_substr')?mb_substr($label,0,100):substr($label,0,100);
        $file=$_FILES['brochure']??[];$uploadError=null;if(!valid_brochure_upload($file,$uploadError))$errors[]=$uploadError;
        if($old&&!isset($_POST['confirm_replace']))$errors[]='Confirm that you want to replace the current brochure.';
        if(!$errors){$newPath=null;$pdo=db();$pdo->beginTransaction();try{$newPath=store_brochure_upload($file);if($old)q('DELETE FROM property_documents WHERE document_id=?',[(int)$old['document_id']]);q("INSERT INTO property_documents (document_name,document_type,file_path,upload_date,description,indi_property_id) VALUES (?,'Project Brochure',?,?,?,?)",[$label,$newPath,date('Y-m-d'),$description?:null,$firstUnit[$selectedProperty]]);$pdo->commit();if($old)remove_upload_path($old['file_path']);flash('success','Project brochure uploaded.');redirect('manage/photos.php?p_id='.$selectedProperty);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($newPath)remove_upload_path($newPath);$errors[]='The brochure could not be saved.';}}
    }
    if($action==='delete_brochure'){
        $selectedProperty=(int)($_POST['p_id']??0);$old=$brochures[$selectedProperty]??null;
        if($old&&isset($allowed[$selectedProperty])){q('DELETE FROM property_documents WHERE document_id=?',[(int)$old['document_id']]);remove_upload_path($old['file_path']);flash('success','Project brochure deleted.');}else flash('error','You cannot delete that brochure.');redirect('manage/photos.php?p_id='.$selectedProperty);
    }
}

$selectedProperty=$selectedProperty ?: (int)($_GET['p_id']??0);
$photoRows=[];
if($ids){
    $sql="SELECT d.document_id,d.document_name,d.upload_date,d.p_id,d.p_name FROM (SELECT d.document_id,d.document_name,d.upload_date,i.p_id,p.p_name FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id JOIN property p ON p.p_id=i.p_id WHERE d.document_type='Property Image' AND i.p_id IN ($marks)) d";
    $params=$ids;
    if($selectedProperty && isset($allowed[$selectedProperty])){$sql.=' WHERE d.p_id=?';$params[]=$selectedProperty;}
    $photoRows=q($sql.' ORDER BY d.p_id DESC,d.document_id DESC',$params)->fetchAll();
}
page_start('Property photos',true);
?>
<div class="page-head row"><div><p class="eyebrow"><?= e(ROLES[$role]['label']) ?> process</p><h1>Property photos</h1><p class="muted">Upload up to 30 society photos. They are attached internally to the first individual property and shown for the society.</p></div><a class="btn ghost" href="<?= url('manage/documents.php') ?>">Property documents</a></div>
<?php foreach($errors as $error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<?php if(!$allowed): ?><div class="empty"><p>No properties are linked to this account.</p></div>
<?php else: ?>
<form class="card form-grid photo-upload-form" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <div class="field"><label for="p_id">Society / property</label><select id="p_id" name="p_id" required>
    <option value="">Select a property</option>
    <?php foreach($allowed as $pid=>$name): $count=(int)($photoCounts[$pid]??0); $homes=(int)($unitCounts[$pid]??0); ?>
      <option value="<?= (int)$pid ?>" <?= $selectedProperty===(int)$pid?'selected':'' ?> <?= $homes===0?'disabled':'' ?>><?= e($name) ?> · <?= $count ?>/30 photos<?= $homes===0?' · add an individual property first':'' ?></option>
    <?php endforeach; ?>
  </select></div>
  <div class="field"><label for="photos">Photos (JPG or PNG, up to 5 MB each)</label><input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" multiple required></div>
  <div class="full actions-row"><button class="btn primary" type="submit">Upload photos</button><span class="muted small">Up to 30 photos per society. You can add them in multiple uploads.</span></div>
</form>
<section class="media-management-section"><div class="page-head"><p class="eyebrow">PROPERTY MEDIA</p><h2>YouTube video</h2><p class="muted">Add, update, or remove the video shown on the public property page.</p></div><form class="card form-grid" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_video"><div class="field"><label for="video-property">Society / property</label><select id="video-property" name="p_id" required data-media-property><?php foreach($allowed as $pid=>$name): ?><option value="<?= (int)$pid ?>" <?= $selectedProperty===(int)$pid?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select></div><div class="field"><label for="p_video_url">YouTube video URL</label><input id="p_video_url" type="url" name="p_video_url" maxlength="255" value="<?= e($videoUrls[$selectedProperty]??'') ?>" placeholder="https://youtu.be/…"></div><div class="full actions-row"><button class="btn primary" type="submit">Save video</button><?php if(!empty($videoUrls[$selectedProperty]??'')): ?><button class="btn danger" type="submit" name="p_video_url" value="" formnovalidate onclick="this.form.querySelector('[name=action]').value='save_video'">Remove video</button><?php endif; ?></div></form></section>
<section class="media-management-section"><div class="page-head"><p class="eyebrow">PROJECT BROCHURE</p><h2>Society brochure PDF</h2><p class="muted">Upload one brochure for each society. Replacing an existing brochure requires confirmation.</p></div><form class="card form-grid" method="post" enctype="multipart/form-data" data-brochure-form><?= csrf_field() ?><input type="hidden" name="action" value="save_brochure"><div class="field"><label for="brochure-property">Society / property</label><select id="brochure-property" name="p_id" required data-media-property><?php foreach($allowed as $pid=>$name): ?><option value="<?= (int)$pid ?>" <?= $selectedProperty===(int)$pid?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select></div><div class="field"><label for="brochure">PDF file</label><input id="brochure" name="brochure" type="file" accept="application/pdf,.pdf" data-brochure-file data-max-bytes="52428800" required><small class="muted">Upload your project brochure in PDF format (Maximum size: 50 MB).</small><small class="muted" data-brochure-error role="alert" hidden></small></div><div class="field"><label for="brochure-description">Description (optional)</label><input id="brochure-description" name="description" value="<?= e($brochures[$selectedProperty]['description']??'') ?>"></div><?php if(isset($brochures[$selectedProperty])): ?><div class="field full"><a class="btn ghost" href="<?= url('brochure.php?id='.(int)$brochures[$selectedProperty]['document_id'].'&mode=view') ?>" target="_blank" rel="noopener">View current brochure</a><label class="agency-choice"><input type="checkbox" name="confirm_replace" value="1" required><span>Confirm replacement of the current brochure</span></label></div><?php endif; ?><div class="full actions-row"><button class="btn primary" type="submit">Upload brochure</button><?php if(isset($brochures[$selectedProperty])): ?><button class="btn danger" type="submit" name="action" value="delete_brochure" formnovalidate data-confirm="Delete this project brochure?">Delete brochure</button><?php endif; ?></div></form></section>
<form method="get" class="filters photo-filter"><label class="sr-only" for="photo_property">Filter by property</label><select id="photo_property" name="p_id"><option value="">Photos from all my properties</option><?php foreach($allowed as $pid=>$name): ?><option value="<?= (int)$pid ?>" <?= $selectedProperty===(int)$pid?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select><button class="btn ghost" type="submit">Show photos</button></form>
<?php if($photoRows): ?><div class="photo-grid">
  <?php foreach($photoRows as $photo): ?><article class="photo-card"><a href="<?= url('property-image.php?id='.(int)$photo['document_id']) ?>" target="_blank" rel="noopener"><img src="<?= url('property-image.php?id='.(int)$photo['document_id']) ?>" alt="<?= e($photo['document_name']) ?>" loading="lazy"></a><div class="photo-card-info"><div><strong><?= e($photo['p_name']) ?></strong><small><?= e($photo['document_name']) ?> · <?= e($photo['upload_date']) ?></small></div><form method="post" data-confirm="Delete this property photo?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$photo['document_id'] ?>"><button class="btn sm danger" type="submit">Delete</button></form></div></article><?php endforeach; ?>
</div><?php else: ?><div class="empty"><p>No property photos are uploaded yet.</p></div><?php endif; ?>
<?php endif; ?>
<?php page_end(true);
