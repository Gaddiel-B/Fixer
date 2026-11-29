<?php
require_once __DIR__ . '/../../app/bootstrap.php';
use App\Helpers\{Session,Url,View}; use App\Middleware\RoleMiddleware; use App\Models\ServiceRequest; use App\Models\ServiceQuote;
RoleMiddleware::handle('cliente'); $user=Session::user(); $rid=(int)($_GET['request_id']??0); $request=ServiceRequest::findByIdAndUser($rid,(int)$user['id']);
if(!$request){Session::flash('danger','La solicitud no existe o no pertenece a tu cuenta.');Url::redirect('client/requests.php');}
$ids=$_GET['quote_ids']??[]; if(!is_array($ids)) $ids=explode(',',(string)$ids); $ids=array_values(array_unique(array_filter(array_map('intval',$ids),fn($v)=>$v>0))); $quotes=[]; $error=null;
if(count($ids)>=1 && count($ids)<=3){ try{$quotes=ServiceQuote::findComparison($ids,$rid);}catch(Throwable $e){$error=$e->getMessage();} if(count($quotes)!==count($ids)) $error='Una o más cotizaciones no corresponden a esta solicitud.'; }
$all=ServiceRequest::getQuotesForRequest($rid);
View::render('client.compare_quotes',['title'=>'Comparar cotizaciones — Fixer','request'=>$request,'quotes'=>$quotes,'allQuotes'=>$all,'error'=>$error],'dashboard');
