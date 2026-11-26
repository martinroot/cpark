<?
$where_bl='{"zone":["4790122"]}';
 

     $service_url = 'https://ssp-api.propellerads.com/v5/adv/campaigns/5751724/targeting/exclude/zone';
     $ch = curl_init();
     curl_setopt($ch, CURLOPT_URL, $service_url);
     //curl_setopt($ch, CURLOPT_POST, 1);
     //curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData)); 
     curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
     curl_setopt($ch, CURLOPT_POSTFIELDS,$where_bl);
     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
     curl_setopt($ch, CURLINFO_HEADER_OUT, true);
     curl_setopt($ch, CURLOPT_HTTPHEADER, array(
     'accept: application/json',
     'Authorization: Bearer <API_BEARER_TOKEN>',
     'Content-Type: application/json'
     ));
     $data = curl_exec($ch);
     echo $data;
     