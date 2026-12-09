<?php
declare(strict_types=1);
function send_notice(string $to, string $subject, string $body): bool {
 $file=dirname(__DIR__).'/config.php'; if(!is_file($file)) return false;
 $cfg=require $file; $from=(string)($cfg['from_email']??''); $fromName=(string)($cfg['from_name']??'FP事務所');
 if(!filter_var($to,FILTER_VALIDATE_EMAIL)||!filter_var($from,FILTER_VALIDATE_EMAIL)) return false;
 $encoded='=?UTF-8?B?'.base64_encode($fromName).'?=';
 $headers='From: '.$encoded.' <'.$from.">\r\n".'Content-Type: text/plain; charset=UTF-8';
 return mail($to,'=?UTF-8?B?'.base64_encode($subject).'?=',$body,$headers);
}
