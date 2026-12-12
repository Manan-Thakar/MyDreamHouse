<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['admin','builder']);
$id=(int)($_GET['id']??0);
$doc=q('SELECT d.document_name,d.file_path,i.p_id FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id WHERE d.document_id=?',[$id])->fetch();
if(!$doc){http_response_code(404);exit('Document not found.');}
if(role()==='builder' && !q('SELECT 1 FROM constructs WHERE b_id=? AND p_id=?',[(int)user()['id'],(int)$doc['p_id']])->fetchColumn()){
    http_response_code(403);exit('You do not have access to this document.');
}
$path=resolve_upload_path((string)$doc['file_path']);
if(!$path){http_response_code(404);exit('Document file not found.');}
$name=preg_replace('/[^A-Za-z0-9._ -]/','_',basename((string)$doc['document_name']));
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($path)?:'application/octet-stream';
header('Content-Type: '.$mime);
header('Content-Disposition: attachment; filename="'.str_replace(['"',"\r","\n"],'_',($name?:'document')).'"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Length: '.(string)filesize($path));
readfile($path);
exit;
