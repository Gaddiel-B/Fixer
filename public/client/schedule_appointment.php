<?php
require_once __DIR__ . '/../../app/bootstrap.php';
use App\Helpers\{Session,Url,View,Validator,Csrf,Database}; use App\Middleware\{RoleMiddleware,CsrfMiddleware}; use App\Models\ServiceQuote;
RoleMiddleware::handle('cliente'); $user=Session::user(); $userId=(int)$user['id']; $quoteId=(int)($_GET['quote_id']??$_POST['quote_id']??0); $quote=ServiceQuote::findById($quoteId);
if(!$quote || (int)$quote['customer_id']!==$userId){ Session::flash('danger','La cotización no existe o no pertenece a tu cuenta.'); Url::redirect('client/requests.php'); }
$pdo=Database::getConnection(); $stmt=$pdo->prepare("SELECT id,label,street_address,neighborhood,city,state,is_default FROM customer_addresses WHERE user_id=:uid ORDER BY is_default DESC,id DESC"); $stmt->execute(['uid'=>$userId]); $addresses=$stmt->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){ CsrfMiddleware::handle(); $v=new Validator(); if(!$v->validate($_POST,['scheduled_date'=>'required|date','scheduled_time_start'=>'required','scheduled_time_end'=>'required'])) Session::flash('danger',$v->firstError()); else {
  try { $start=(string)$_POST['scheduled_time_start']; $end=(string)$_POST['scheduled_time_end']; if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$start)||!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$end)) throw new RuntimeException('Selecciona un horario válido.');
  $result=ServiceQuote::acceptAndSchedule($quoteId,$userId,(string)$_POST['scheduled_date'],$start.':00',$end.':00'); Session::flash('success','Tu cita quedó confirmada. Folio: '.$result['appointment_folio']); Url::redirect('client/appointment_tracking.php?id='.$result['appointment_id']);
  } catch(Throwable $e){ Session::flash('danger',$e->getMessage()); }
}}
View::render('client.schedule_appointment',['title'=>'Programar servicio — Fixer','quote'=>$quote,'addresses'=>$addresses],'dashboard');
