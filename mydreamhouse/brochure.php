<?php
require __DIR__ . '/includes/bootstrap.php';
$id=(int)($_GET['id']??0);
$row=q("SELECT d.document_name,d.file_path,p.p_id FROM property_documents d JOIN individual_property i ON i.indi_property_id=d.indi_property_id JOIN property p ON p.p_id=i.p_id WHERE d.document_id=? AND d.document_type='Project Brochure'",[$id])->fetch();
if(!$row){http_response_code(404);exit('Brochure not found.');}
$path=resolve_upload_path((string)$row['file_path']);
if(!$path){http_response_code(404);exit('Brochure file not found.');}
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($path);$handle=@fopen($path,'rb');$signature=$handle?fread($handle,5):'';if($handle)fclose($handle);
if($mime!=='application/pdf'||$signature!=='%PDF-'){http_response_code(415);exit('Unsupported brochure file.');}
$mode=($_GET['mode']??'download')==='view'?'inline':'attachment';
$filename=preg_replace('/[^A-Za-z0-9._-]/','_',basename((string)$row['document_name']));
header('Content-Type: application/pdf');header('Content-Disposition: '.$mode.'; filename="'.($filename?:'project-brochure').'.pdf"');header('X-Content-Type-Options: nosniff');header('Cache-Control: public, max-age=300');header('Content-Length',(string)filesize($path));readfile($path);exit;
