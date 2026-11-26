

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
<div id="chart">
<h1>CHAR</h1>
<script>
 $(document).ready(function () {
 var uri = "//api.worldweatheronline.com/free/v1/weather.ashx?q=Volgograd&format=json&num_of_days=5&key=<API_KEY>&lang=ru";
 jQuery.get(uri, function (r) {
 if (r.data.error) {
 alert(r.data.error[0].msg);
 }
 else {
 $("#chart").shieldChart({
 theme: "bootstrap",
 primaryHeader: {
 text: "Удаленный доступ к данным"
 },
 exportOptions: {
 image: false,
 print: false
 },
 axisY: {
 title: {
 text: "Температура по ℃"
 }
 },
 axisX: {
 categoricalValues: ["Завтра", "через 2 дня", "через 3 дня", "через 4 дня", "через 5 дней"],
 title: {
 text: "Прогноз на 5 дней: Волгоград, Россия"
 }
 }, 
 dataSeries: [{
 seriesType: "area",
 collectionAlias: "Температурный максимум (℃)",
 data: [
 parseInt(r.data.weather[0].tempMaxC, 10),
 parseInt(r.data.weather[1].tempMaxC, 10),
 parseInt(r.data.weather[2].tempMaxC, 10),
 parseInt(r.data.weather[3].tempMaxC, 10),
 parseInt(r.data.weather[4].tempMaxC, 10)
 ]
 }, {
 seriesType: "area",
 collectionAlias: "Температурный минимум (℃)",
 data: [
 parseInt(r.data.weather[0].tempMinC, 10),
 parseInt(r.data.weather[1].tempMinC, 10),
 parseInt(r.data.weather[2].tempMinC, 10),
 parseInt(r.data.weather[3].tempMinC, 10),
 parseInt(r.data.weather[4].tempMinC, 10)
 ]
 }]
 });
 }
 }, "jsonp"); // end jQuery.get() 
 });
 </script><!-- /.График -->

</div>
</main>