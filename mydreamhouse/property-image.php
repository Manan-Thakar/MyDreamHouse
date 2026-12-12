<?php
require __DIR__ . '/includes/bootstrap.php';
$id=(int)($_GET['id']??0);
$row=q("SELECT file_path,document_name FROM property_documents WHERE document_id=? AND document_type='Property Image'",[$id])->fetch();
if(!$row){http_response_code(404);exit('Image not found.');}
$path=resolve_upload_path((string)$row['file_path']);
if(!$path){http_response_code(404);exit('Image file not found.');}
$extension=strtolower(pathinfo($path,PATHINFO_EXTENSION));
$allowed=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($path);
$image=@getimagesize($path);
if(!isset($allowed[$extension]) || $mime!==$allowed[$extension] || !$image || $image['mime']!==$allowed[$extension]){
    http_response_code(415);exit('Unsupported image file.');
}
header('Content-Type: '.$mime);
header('Content-Disposition: inline; filename="property-image.'.$extension.'"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');
header('Content-Length: '.(string)filesize($path));
readfile($path);
exit;
