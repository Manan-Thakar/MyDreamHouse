<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role(['admin','builder']);
$role=role(); $uid=(int)user()['id']; $allowed=allowed_properties();
$units=[];
if($allowed){
    $pids=array_keys($allowed); $marks=implode(',',array_fill(0,count($pids),'?'));
    foreach(q("SELECT i.indi_property_id,i.house_number,p.p_name FROM individual_property i JOIN property p ON p.p_id=i.p_id WHERE i.p_id IN ($marks) ORDER BY p.p_name,i.house_number",$pids)->fetchAll() as $unit)
        $units[(int)$unit['indi_property_id']]=$unit['p_name'].' · '.$unit['house_number'];
}
$fields=[
    'indi_property_id'=>['label'=>'Individual property','type'=>'select','required'=>true,'options'=>$units],
    'document_name'=>['label'=>'Document name','max'=>100],
    'document_type'=>['label'=>'Document type','type'=>'select','required'=>true,'options'=>DOCUMENT_TYPES],
    'description'=>['label'=>'Description','type'=>'textarea','full'=>true],
];
function manageable_document(int $id,array $units): ?array {
    $doc=q('SELECT * FROM property_documents WHERE document_id=?',[$id])->fetch();
    return $doc && !in_array($doc['document_type'], ['Property Image','Project Brochure'], true) && isset($units[(int)$doc['indi_property_id']]) ? $doc : null;
}
function receive_document_upload(?string &$error): ?string {
    if(!isset($_FILES['file']) || $_FILES['file']['error']===UPLOAD_ERR_NO_FILE) return null;
    $file=$_FILES['file'];
    if($file['error']!==UPLOAD_ERR_OK){$error='The upload failed.';return null;}
    if($file['size']<1 || $file['size']>UPLOAD_MAX_BYTES){$error='File size must be between 1 byte and 5 MB.';return null;}
    $extension=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    $allowed=[
        'pdf'=>['application/pdf'],
        'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],
        'png'=>['image/png'],
        'doc'=>['application/msword','application/x-ole-storage'],
        'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
    ];
    if(!isset($allowed[$extension])){$error='Allowed files are PDF, JPG, PNG, DOC, and DOCX.';return null;}
    $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']);
    if(!in_array($mime,$allowed[$extension],true)){$error='The file content does not match its extension.';return null;}
    if($extension==='docx'){
        if(!class_exists('ZipArchive')){$error='DOCX validation is unavailable on this PHP installation.';return null;}
        $zip=new ZipArchive();
        $opened=$zip->open($file['tmp_name']);
        if($opened!==true){$error='The DOCX file is invalid.';return null;}
        $valid=$zip->locateName('word/document.xml')!==false;
        $zip->close();
        if(!$valid){$error='The DOCX file is invalid.';return null;}
    }
    if(!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR,0700,true) && !is_dir(UPLOAD_DIR)){$error='Private document storage could not be created.';return null;}
    $name=bin2hex(random_bytes(24)).'.'.$extension;
    if(!move_uploaded_file($file['tmp_name'],rtrim(UPLOAD_DIR,'/\\').DIRECTORY_SEPARATOR.$name)){$error='Could not store the document.';return null;}
    return 'uploads/'.$name;
}

$editing=false;$editId=0;$values=[];$oldDoc=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();$action=(string)($_POST['action']??'');$id=(int)($_POST['id']??0);
    if($action==='delete'){
        $doc=manageable_document($id,$units);
        if($doc){q('DELETE FROM property_documents WHERE document_id=?',[$id]);remove_upload_path($doc['file_path']);flash('success','Document deleted.');}
        else flash('error','You cannot delete that document.');
        redirect('manage/documents.php');
    }
    if($action==='save'){
        if($id && !($oldDoc=manageable_document($id,$units))){http_response_code(403);exit('You do not have access to this document.');}
        $errors=[];$data=collect_fields($fields,!$id,$errors);$uploadError=null;$path=receive_document_upload($uploadError);
        if($uploadError)$errors[]=$uploadError;
        if(!$id && !$path)$errors[]='Choose a document file.';
        if(!isset($units[(int)($data['indi_property_id']??0)]))$errors[]='Choose an individual property linked to your role.';
        if(!$errors){
            try{
                if($path){$data['file_path']=$path;$data['upload_date']=date('Y-m-d');}
                save_row('property_documents','document_id',$data,$id?:null);
                if($path && $oldDoc)remove_upload_path($oldDoc['file_path']);
                flash('success',$id?'Document updated.':'Document uploaded.');redirect('manage/documents.php');
            }catch(Throwable $e){if($path)remove_upload_path($path);$errors[]='The document record could not be saved.';}
        }elseif($path)remove_upload_path($path);
        foreach($errors as $error)flash('error',$error);
        $editing=true;$editId=$id;$values=$_POST;
    }
}
if(!$editing && (isset($_GET['new'])||isset($_GET['edit']))){
    $editing=true;$editId=(int)($_GET['edit']??0);
    if($editId){$doc=manageable_document($editId,$units);if(!$doc){http_response_code(403);exit('You do not have access to this document.');}$values=$doc;}
    elseif(isset($_GET['unit']) && isset($units[(int)$_GET['unit']]))$values=['indi_property_id'=>(int)$_GET['unit']];
}
$rows=[];
if(!$editing && $units){$ids=array_keys($units);$marks=implode(',',array_fill(0,count($ids),'?'));$rows=q("SELECT * FROM property_documents WHERE indi_property_id IN ($marks) AND document_type NOT IN ('Property Image','Project Brochure') ORDER BY document_id DESC",$ids)->fetchAll();}
page_start('Property documents',true);
?>
<div class="page-head row"><div><p class="eyebrow"><?= e(ROLES[$role]['label']) ?> process</p><h1>Property documents</h1></div><div class="actions-row"><a class="btn ghost" href="<?= url('manage/photos.php') ?>">Property photos</a><?php if(!$editing && $units): ?><a class="btn primary" href="<?= url('manage/documents.php?new=1') ?>">Add document</a><?php endif; ?></div></div>
<?php if(!$units): ?><div class="empty"><p>No individual properties are linked to this account.</p></div>
<?php elseif($editing): ?><form method="post" enctype="multipart/form-data" class="card form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $editId ?>"><?php render_fields($fields,$values,!$editId); ?><div class="field full"><label for="file">Document file<?= $editId?' (optional replacement)':' *' ?></label><input id="file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" <?= $editId?'':'required' ?>></div><div class="full actions-row"><button class="btn primary">Save document</button><a class="btn ghost" href="<?= url('manage/documents.php') ?>">Cancel</a></div></form>
<?php elseif($rows): ?><div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Type</th><th>Individual property</th><th>Upload date</th><th></th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['document_name']) ?></td><td><?= e($row['document_type']) ?></td><td><?= e($units[(int)$row['indi_property_id']]??'') ?></td><td><?= e($row['upload_date']) ?></td><td class="actions"><a class="btn sm ghost" href="<?= url('download.php?id='.(int)$row['document_id']) ?>">View</a><a class="btn sm ghost" href="<?= url('manage/documents.php?edit='.(int)$row['document_id']) ?>">Edit</a><?= delete_form((int)$row['document_id'],'Delete this document?') ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: ?><div class="empty"><p>No property documents are recorded.</p></div><?php endif; ?>
<?php page_end(true);
