
<?php
function create_capm_prop($name_offer,$name_source,$geo,$url,$cpm)
{
$exit_json='
{
    "name": "'.$name_offer.'|'.$name_source.'|'.$geo.'|'.$cpm.'| CPM",
    "direction": "onclick",
    "rate_model": "cpm",
    "target_url": "'.$url.'",
    "status": 2,
    "frequency": 0,
    "capping":0,
    "started_at": "07/07/2021",
    "expired_at": "31/12/2022",
    "is_adblock_buy": 1,
    "targeting": {
      "user_activity":{
        "list": [
            1
        ]
      },
      "country": {
        "list": [
         "'.$geo.'"
        ],
        "is_excluded": false
      },
      "time_table": {
        "list": [
            "Mon00",
            "Mon01",
            "Mon02",
            "Mon03",
            "Mon04",
            "Mon05",
            "Mon06",
            "Mon07",
            "Mon08",
            "Mon09",
            "Mon10",
            "Mon11",
            "Mon12",
            "Mon13",
            "Mon14",
            "Mon15",
            "Mon16",
            "Mon17",
            "Mon18",
            "Mon19",
            "Mon20",
            "Mon21",
            "Mon22",
            "Mon23",
            "Tue00",
            "Tue01",
            "Tue02",
            "Tue03",
            "Tue04",
            "Tue05",
            "Tue06",
            "Tue07",
            "Tue08",
            "Tue09",
            "Tue10",
            "Tue11",
            "Tue12",
            "Tue13",
            "Tue14",
            "Tue15",
            "Tue16",
            "Tue17",
            "Tue18",
            "Tue19",
            "Tue20",
            "Tue21",
            "Tue22",
            "Tue23",
            "Wed00",
            "Wed01",
            "Wed02",
            "Wed03",
            "Wed04",
            "Wed05",
            "Wed06",
            "Wed07",
            "Wed08",
            "Wed09",
            "Wed10",
            "Wed11",
            "Wed12",
            "Wed13",
            "Wed14",
            "Wed15",
            "Wed16",
            "Wed17",
            "Wed18",
            "Wed19",
            "Wed20",
            "Wed21",
            "Wed22",
            "Wed23",
            "Thu00",
            "Thu01",
            "Thu02",
            "Thu03",
            "Thu04",
            "Thu05",
            "Thu06",
            "Thu07",
            "Thu08",
            "Thu09",
            "Thu10",
            "Thu11",
            "Thu12",
            "Thu13",
            "Thu14",
            "Thu15",
            "Thu16",
            "Thu17",
            "Thu18",
            "Thu19",
            "Thu20",
            "Thu21",
            "Thu22",
            "Thu23",
            "Fri00",
            "Fri01",
            "Fri02",
            "Fri03",
            "Fri04",
            "Fri05",
            "Fri06",
            "Fri07",
            "Fri08",
            "Fri09",
            "Fri10",
            "Fri11",
            "Fri12",
            "Fri13",
            "Fri14",
            "Fri15",
            "Fri16",
            "Fri17",
            "Fri18",
            "Fri19",
            "Fri20",
            "Fri21",
            "Fri22",
            "Fri23",
            "Sat00",
            "Sat01",
            "Sat02",
            "Sat03",
            "Sat04",
            "Sat05",
            "Sat06",
            "Sat07",
            "Sat08",
            "Sat09",
            "Sat10",
            "Sat11",
            "Sat12",
            "Sat13",
            "Sat14",
            "Sat15",
            "Sat16",
            "Sat17",
            "Sat18",
            "Sat19",
            "Sat20",
            "Sat21",
            "Sat22",
            "Sat23",
            "Sun00",
            "Sun01",
            "Sun02",
            "Sun03",
            "Sun04",
            "Sun05",
            "Sun06",
            "Sun07",
            "Sun08",
            "Sun09",
            "Sun10",
            "Sun11",
            "Sun12",
            "Sun13",
            "Sun14",
            "Sun15",
            "Sun16",
            "Sun17",
            "Sun18",
            "Sun19",
            "Sun20",
            "Sun21",
            "Sun22",
            "Sun23"
        ],
        "is_excluded": false
      },
      "connection": "mobile",
      "os_type": {
        "list": [
          "mobile"
        ],
        "is_excluded": false
      },
      "os": {
        "list": [
          "android"
        ],
        "is_excluded": false
      },
      "os_version": {
        "list": [
          
        ],
        "is_excluded": false
      },
      "traffic_categories": [
        "propeller"
      ]
    },
    "timezone": 3,
    "rates": [
        {
          "countries": 
          [
            "'.$geo.'"
          ],
          "amount": '.$cpm.'
        }
    ]
  }';
  echo '<textarea>'.$exit_json.'</textarea>';
  $service_url = 'https://ssp-api.propellerads.com/v5/adv/campaigns';
$ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $service_url);
            curl_setopt($ch, CURLOPT_POST, 1);
            //curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData)); 
            //curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS,$exit_json);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLINFO_HEADER_OUT, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'accept: application/json',
            'Authorization: Bearer <API_BEARER_TOKEN>',
            'Content-Type: application/json'
            ));
            $data = curl_exec($ch);
            $json=$data;
            curl_close($ch);

            $arr=json_decode($json);
            var_dump($arr);
            echo '<HR>'.$arr->id.'<hr>';
            return $arr->id;

}
?>