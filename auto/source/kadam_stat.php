<?
echo '----------------------------';
   $your_secret_key = "<KADAM_SECRET_KEY>";
   $your_app_id = '141381';
   $auth_url = "http://api.kadam.net/auth.token?app_id={$your_app_id}&secret_key={$your_secret_key}";
   $auth = file_get_contents($auth_url);
   $auth = json_decode($auth, true);
   if ( !is_array( $auth ) || !isset( $auth['access_token'] ) ) {
       die( 'something wrong! ' . print_r( $res, true ) );
   }
   $token    = $auth['access_token'];
   $params = array(
    'client_id' => $your_app_id,
    'app_id' => $your_app_id,
    'campaigns' => '583365,583366',
    'date_from' => '2022-06-16',
    'date_to' => '2022-06-16',
    'group' => 'date',
   );

   
   ksort( $params );
   $result = array ();
   foreach( $params as $key => $value ) {
       $result[] = $key . '=' . urlencode( $value );
   }
   $params = implode( '&', $result );
   $signature = md5( $params . $token );
   $campaign_url = 'http://api.kadam.net/ads.stats.campaign.get?' . $params . '&signature=' . $signature;
   echo '<textarea>'.$campaign_url.'</textarea>';
   $campaigns = file_get_contents($campaign_url);
   $campaigns = json_decode($campaigns, true);
   if ( !is_array( $campaigns ) || !isset( $campaigns['response'] ) ) {
       die( 'something wrong! ' . print_r( $campaigns, true ) );
   }
   print_r($campaigns);
   ?>