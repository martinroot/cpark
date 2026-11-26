/* globals Chart:false, feather:false */

(function () {
  'use strict'

  feather.replace()

  // Existing sample line graph (kept as-is)
  var ctx = document.getElementById('myChart')
  if (ctx && typeof Chart !== 'undefined') {
    // eslint-disable-next-line no-unused-vars
    var myChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: [
          'Sunday',
          'Monday',
          'Tuesday',
          'Wednesday',
          'Thursday',
          'Friday',
          'Saturday'
        ],
        datasets: [{
          data: [
            153,
            213,
            184,
            240,
            234,
            240,
            120
          ],
          lineTension: 0,
          backgroundColor: 'transparent',
          borderColor: '#007bff',
          borderWidth: 4,
          pointBackgroundColor: '#007bff'
        }]
      },
      options: {
        scales: {
          yAxes: [{
            ticks: {
              beginAtZero: false
            }
          }]
        },
        legend: {
          display: false
        }
      }
    })
  }

  // New: Bar chart of traffic volume per minute for the last 2 hours (120 minutes)
  var minuteCanvas = document.getElementById('trafficMinuteChart')
  if (minuteCanvas && typeof Chart !== 'undefined') {
    // Helper: format Date to HH:MM
    function fmtHM(d) {
      var hh = d.getHours()
      var mm = d.getMinutes()
      return (hh < 10 ? '0' + hh : '' + hh) + ':' + (mm < 10 ? '0' + mm : '' + mm)
    }

    // Generate array of last N minutes Date objects (inclusive of current minute)
    function generateLastNMinutes(n) {
      var out = []
      var now = new Date()
      // round down to current minute (zero seconds/ms)
      now.setSeconds(0, 0)
      for (var i = n - 1; i >= 0; i--) {
        var d = new Date(now.getTime() - i * 60000)
        out.push(d)
      }
      return out
    }

    // Normalize input (Date|string|number) to comparable key "YYYY-MM-DD HH:MM" in local time
    function normalizeKey(input) {
      var d
      if (input instanceof Date) {
        d = new Date(input.getTime())
      } else if (typeof input === 'number') {
        d = new Date(input)
      } else if (typeof input === 'string') {
        // Try parse ISO or "YYYY-MM-DD HH:MM" or "HH:MM"
        // If only "HH:MM", attach today's date
        if (/^\d{2}:\d{2}$/.test(input)) {
          var today = new Date()
          today.setSeconds(0, 0)
          var parts = input.split(':')
          today.setHours(parseInt(parts[0], 10), parseInt(parts[1], 10), 0, 0)
          d = today
        } else {
          var parsed = new Date(input)
          if (isNaN(parsed.getTime())) return null
          d = parsed
        }
      } else {
        return null
      }
      d.setSeconds(0, 0)
      return d.getFullYear() + '-' +
        pad2(d.getMonth() + 1) + '-' +
        pad2(d.getDate()) + ' ' +
        pad2(d.getHours()) + ':' +
        pad2(d.getMinutes())
    }

    function pad2(n) {
      return n < 10 ? '0' + n : '' + n
    }

    // Normalize different possible API/embedded response shapes to {labels:[], data:[]}
    function normalizeMinutesData(raw, n) {
      var minutes = generateLastNMinutes(n)
      var map = Object.create(null)

      // Try multiple shapes:
      if (raw && Array.isArray(raw.labels) && Array.isArray(raw.data)) {
        // labels expected as strings HH:MM or ISO, try map by HH:MM
        for (var i = 0; i < raw.labels.length; i++) {
          var k = normalizeKey(raw.labels[i])
          var v = Number(raw.data[i] || 0)
          map[k] = (map[k] || 0) + v
        }
      } else if (Array.isArray(raw)) {
        for (var j = 0; j < raw.length; j++) {
          var row = raw[j] || {}
          var ts = row.minute || row.ts || row.timestamp || row.time
          var val = row.value
          if (val === undefined) val = row.count
          if (val === undefined) val = row.traffic
          var key = normalizeKey(ts)
          if (key != null) {
            map[key] = (map[key] || 0) + Number(val || 0)
          }
        }
      } else if (raw && typeof raw === 'object') {
        // maybe { "2025-08-26T12:34:00Z": 123, ... } or { "HH:MM": val }
        for (var prop in raw) {
          if (!Object.prototype.hasOwnProperty.call(raw, prop)) continue
          var nk = normalizeKey(prop)
          if (nk != null) {
            map[nk] = (map[nk] || 0) + Number(raw[prop] || 0)
          }
        }
      }

      var labels = []
      var data = []
      for (var k2 = 0; k2 < minutes.length; k2++) {
        var d = minutes[k2]
        var key = normalizeKey(d)
        labels.push(fmtHM(d))
        data.push(map[key] || 0)
      }

      return { labels: labels, data: data }
    }

    // Endpoint resolution: allow override via data-endpoint attribute, fallback to a sensible default
    var defaultEndpoint = '/rtb/api/traffic/minutes?limit=120'
    var endpoint = minuteCanvas.getAttribute('data-endpoint') || defaultEndpoint
    var POINTS = 120
    var REFRESH_MS = 60000

    // Avoid duplicate timers/charts if this script runs more than once
    if (window.__trafficMinuteChartTimer) {
      clearInterval(window.__trafficMinuteChartTimer)
      window.__trafficMinuteChartTimer = null
    }
    var minuteChart = window.__trafficMinuteChart || null

    function buildOrUpdateChart(series) {
      if (!minuteChart) {
        minuteChart = new Chart(minuteCanvas.getContext('2d'), {
          type: 'bar',
          data: {
            labels: series.labels,
            datasets: [{
              label: 'Трафик за минуту',
              data: series.data,
              backgroundColor: '#6c8ef5',
              borderColor: '#3f6ae0',
              borderWidth: 1,
              barPercentage: 1.0,
              categoryPercentage: 1.0
            }]
          },
          options: {
            animation: {
              duration: 200
            },
            responsive: true,
            maintainAspectRatio: false,
            legend: {
              display: false
            },
            tooltips: {
              mode: 'index',
              intersect: false,
              callbacks: {
                title: function (items) {
                  return 'Время: ' + (items[0] && items[0].xLabel ? items[0].xLabel : '')
                },
                label: function (tooltipItem) {
                  return 'Объем: ' + tooltipItem.yLabel
                }
              }
            },
            scales: {
              xAxes: [{
                gridLines: {
                  display: false
                },
                ticks: {
                  autoSkip: false,
                  maxRotation: 0,
                  minRotation: 0,
                  callback: function (value, index, values) {
                    // Show every 5th minute label to improve readability
                    return (index % 5 === 0 || index === values.length - 1) ? value : ''
                  }
                }
              }],
              yAxes: [{
                ticks: {
                  beginAtZero: true
                }
              }]
            }
          }
        })
        window.__trafficMinuteChart = minuteChart
      } else {
        minuteChart.data.labels = series.labels
        if (minuteChart.data.datasets && minuteChart.data.datasets[0]) {
          minuteChart.data.datasets[0].data = series.data
        }
        minuteChart.update(0)
      }
    }

    function fetchMinuteTraffic() {
      // If the page embedded precomputed data, use it and skip network
      if (window && window.TRAFFIC_2H) {
        return Promise.resolve(window.TRAFFIC_2H)
      }
      var url = endpoint
      // Ensure parameter for 120 minutes if not provided
      if (url.indexOf('limit=') === -1 && url.indexOf('window=') === -1 && url.indexOf('minutes=') === -1) {
        url += (url.indexOf('?') === -1 ? '?' : '&') + 'minutes=' + POINTS
      }
      return fetch(url, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) {
          if (!r.ok) throw new Error('HTTP ' + r.status)
          return r.json()
        })
    }

    function refresh() {
      fetchMinuteTraffic()
        .then(function (json) {
          var series = normalizeMinutesData(json, POINTS)
          // Remember last data for sibling charts
          window.__trafficMinuteLast = { json: json, labels: series.labels, ts: Date.now() }
          // Notify cost/revenue chart to update in sync (if registered)
          if (typeof window.__costRevUpdateFromTraffic === 'function') {
            try { window.__costRevUpdateFromTraffic(json, series.labels) } catch (e) {}
          }
          buildOrUpdateChart(series)
        })
        .catch(function () {
          // If chart not initialized yet, initialize with zeros to avoid empty space
          if (!minuteChart) {
            var zeros = new Array(POINTS).fill(0)
            var labels = (function gen(n) {
              var out = []
              var now = new Date()
              now.setSeconds(0, 0)
              for (var i = n - 1; i >= 0; i--) {
                var d = new Date(now.getTime() - i * 60000)
                var hh = d.getHours()
                var mm = d.getMinutes()
                var s = (hh < 10 ? '0' + hh : '' + hh) + ':' + (mm < 10 ? '0' + mm : '' + mm)
                out.push(s)
              }
              return out
            })(POINTS)
            // Notify cost/revenue with empty data as well
            window.__trafficMinuteLast = { json: null, labels: labels, ts: Date.now() }
            if (typeof window.__costRevUpdateFromTraffic === 'function') {
              try { window.__costRevUpdateFromTraffic(null, labels) } catch (e) {}
            }
            buildOrUpdateChart({ labels: labels, data: zeros })
          }
        })
    }

    // Initial draw and auto-refresh every 60 seconds
    refresh()
    window.__trafficMinuteChartTimer = setInterval(refresh, REFRESH_MS)
  }

  // New: Cost vs Revenue per minute chart (line), aligned with traffic minute chart labels
  var costRevCanvas = document.getElementById('costRevMinuteChart')
  if (costRevCanvas && typeof Chart !== 'undefined') {
    var POINTS_CR = 120
    var REFRESH_MS_CR = 60000
    var endpointCR = costRevCanvas.getAttribute('data-endpoint') || '/?p=dashboard&ajax=traffic2h'
    var costRevChart = window.__costRevMinuteChart || null

    function pad2cr(n) { return n < 10 ? '0' + n : '' + n }
    function fmtHMcr(d) {
      var hh = d.getHours(), mm = d.getMinutes()
      return (hh < 10 ? '0' + hh : '' + hh) + ':' + (mm < 10 ? '0' + mm : '' + mm)
    }
    function genMinutesLabels(n) {
      var arr = []
      var now = new Date()
      now.setSeconds(0, 0)
      for (var i = n - 1; i >= 0; i--) {
        var d = new Date(now.getTime() - i * 60000)
        arr.push(fmtHMcr(d))
      }
      return arr
    }
    function normalizeKeyCR(input) {
      var d
      if (input instanceof Date) d = new Date(input.getTime())
      else if (typeof input === 'number') d = new Date(input)
      else if (typeof input === 'string') {
        if (/^\d{2}:\d{2}$/.test(input)) {
          var t = new Date()
          var parts = input.split(':')
          t.setSeconds(0, 0)
          t.setHours(parseInt(parts[0], 10), parseInt(parts[1], 10), 0, 0)
          d = t
        } else {
          var p = new Date(input)
          if (isNaN(p.getTime())) return null
          d = p
        }
      } else return null
      d.setSeconds(0, 0)
      return d.getFullYear() + '-' + pad2cr(d.getMonth() + 1) + '-' + pad2cr(d.getDate()) + ' ' + pad2cr(d.getHours()) + ':' + pad2cr(d.getMinutes())
    }

    function normalizeCostRevData(raw, n, labelsRef) {
      var map = Object.create(null) // key -> {cost, rev}
      function acc(key, c, r) {
        if (!key) return
        if (!map[key]) map[key] = { cost: 0, rev: 0 }
        if (!isNaN(c)) map[key].cost += Number(c)
        if (!isNaN(r)) map[key].rev += Number(r)
      }

      if (raw && Array.isArray(raw.labels) && (Array.isArray(raw.cost) || Array.isArray(raw.revenue) || Array.isArray(raw.rev) || Array.isArray(raw.income))) {
        for (var i = 0; i < raw.labels.length; i++) {
          var k = normalizeKeyCR(raw.labels[i])
          var c = raw.cost ? Number(raw.cost[i] || 0) : Number((raw.expense && raw.expense[i]) || 0)
          var r = raw.revenue ? Number(raw.revenue[i] || 0) : Number((raw.rev && raw.rev[i]) || (raw.income && raw.income[i]) || 0)
          acc(k, c, r)
        }
      } else if (Array.isArray(raw)) {
        for (var j = 0; j < raw.length; j++) {
          var row = raw[j] || {}
          var ts = row.minute || row.ts || row.timestamp || row.time
          var key = normalizeKeyCR(ts)
          var c2 = row.cost
          if (c2 === undefined) c2 = row.cpc
          if (c2 === undefined) c2 = row.expense
          var r2 = row.revenue
          if (r2 === undefined) r2 = row.rev
          if (r2 === undefined) r2 = row.income
          acc(key, Number(c2 || 0), Number(r2 || 0))
        }
      } else if (raw && typeof raw === 'object') {
        // maybe { "time": {cost:.., revenue:..}, ... } or flat keys
        for (var prop in raw) {
          if (!Object.prototype.hasOwnProperty.call(raw, prop)) continue
          var nk = normalizeKeyCR(prop)
          var val = raw[prop]
          if (val && typeof val === 'object') {
            acc(nk, Number(val.cost != null ? val.cost : (val.cpc != null ? val.cpc : val.expense || 0)), Number(val.revenue != null ? val.revenue : (val.rev != null ? val.rev : val.income || 0)))
          }
        }
      }

      var labels = labelsRef && labelsRef.length ? labelsRef.slice() : genMinutesLabels(n)
      // Build arrays aligned to labels
      var costArr = new Array(labels.length)
      var revArr = new Array(labels.length)
      for (var kIdx = 0; kIdx < labels.length; kIdx++) {
        // Build a key from label "HH:MM" for today
        var parts = (labels[kIdx] || '').split(':')
        var t = new Date()
        if (parts.length === 2) {
          t.setSeconds(0, 0)
          t.setHours(parseInt(parts[0], 10), parseInt(parts[1], 10), 0, 0)
        }
        var key = normalizeKeyCR(t)
        var obj = map[key] || { cost: 0, rev: 0 }
        costArr[kIdx] = +obj.cost || 0
        revArr[kIdx] = +obj.rev || 0
      }
      return { labels: labels, cost: costArr, rev: revArr }
    }

    function buildOrUpdateCostRev(series) {
      if (!costRevChart) {
        costRevChart = new Chart(costRevCanvas.getContext('2d'), {
          type: 'line',
          data: {
            labels: series.labels,
            datasets: [
              {
                label: 'Расход',
                data: series.cost,
                fill: false,
                borderColor: '#e55353',
                backgroundColor: '#e55353',
                pointRadius: 2,
                borderWidth: 2,
                lineTension: 0
              },
              {
                label: 'Доход',
                data: series.rev,
                fill: false,
                borderColor: '#2eb85c',
                backgroundColor: '#2eb85c',
                pointRadius: 2,
                borderWidth: 2,
                lineTension: 0
              }
            ]
          },
          options: {
            animation: { duration: 200 },
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: true, position: 'top' },
            tooltips: {
              mode: 'index',
              intersect: false,
              callbacks: {
                title: function (items) {
                  return 'Время: ' + (items[0] && items[0].xLabel ? items[0].xLabel : '')
                },
                label: function (tooltipItem, data) {
                  var ds = data.datasets[tooltipItem.datasetIndex]
                  var v = Number(tooltipItem.yLabel || 0)
                  return (ds && ds.label ? ds.label + ': ' : '') + v.toFixed(2)
                }
              }
            },
            scales: {
              xAxes: [{
                gridLines: { display: false },
                ticks: {
                  autoSkip: false,
                  maxRotation: 0,
                  minRotation: 0,
                  callback: function (value, index, values) {
                    return (index % 5 === 0 || index === values.length - 1) ? value : ''
                  }
                }
              }],
              yAxes: [{
                ticks: {
                  beginAtZero: true,
                  callback: function (v) { return v.toFixed ? v.toFixed(0) : v }
                }
              }]
            }
          }
        })
        window.__costRevMinuteChart = costRevChart
      } else {
        costRevChart.data.labels = series.labels
        if (costRevChart.data.datasets && costRevChart.data.datasets.length >= 2) {
          costRevChart.data.datasets[0].data = series.cost
          costRevChart.data.datasets[1].data = series.rev
        }
        costRevChart.update(0)
      }
    }

    function fetchCostRev() {
      // Prefer already-fetched traffic payload if present
      if (window && window.__trafficMinuteLast && window.__trafficMinuteLast.json) {
        return Promise.resolve(window.__trafficMinuteLast)
      }
      // Else, try embedded page data
      if (window && window.TRAFFIC_2H) {
        return Promise.resolve({ json: window.TRAFFIC_2H, labels: null })
      }
      // Fallback to endpoint
      var url = endpointCR
      if (url.indexOf('minutes=') === -1 && url.indexOf('limit=') === -1 && url.indexOf('window=') === -1) {
        url += (url.indexOf('?') === -1 ? '?' : '&') + 'minutes=' + POINTS_CR
      }
      return fetch(url, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json() })
        .then(function (json) { return { json: json, labels: null } })
    }

    function refreshCR() {
      fetchCostRev()
        .then(function (pack) {
          var lbls = pack.labels && pack.labels.length ? pack.labels : (window.__trafficMinuteLast && window.__trafficMinuteLast.labels) || genMinutesLabels(POINTS_CR)
          var series = normalizeCostRevData(pack.json, POINTS_CR, lbls)
          buildOrUpdateCostRev(series)
        })
        .catch(function () {
          var labels = (window.__trafficMinuteLast && window.__trafficMinuteLast.labels) || genMinutesLabels(POINTS_CR)
          var zeros = new Array(labels.length).fill(0)
          buildOrUpdateCostRev({ labels: labels, cost: zeros, rev: zeros })
        })
    }

    // Expose hook to update from traffic chart fetch for perfect sync
    window.__costRevUpdateFromTraffic = function (json, labels) {
      try {
        var series = normalizeCostRevData(json || {}, POINTS_CR, labels && labels.length ? labels : null)
        buildOrUpdateCostRev(series)
      } catch (e) {
        // ignore
      }
    }

    // Initial render. If traffic chart already fetched, use its data immediately.
    if (window.__trafficMinuteLast) {
      window.__costRevUpdateFromTraffic(window.__trafficMinuteLast.json, window.__trafficMinuteLast.labels)
    } else {
      refreshCR()
    }

    // Periodic refresh as a safety net (will be effectively synced via hook too)
    if (window.__costRevMinuteTimer) clearInterval(window.__costRevMinuteTimer)
    window.__costRevMinuteTimer = setInterval(refreshCR, REFRESH_MS_CR)
  }

  // ----------------------------
  // Offers EPM chart (vanilla canvas) + TOP-5 GEO per offer
  // ----------------------------
  var offersCanvas = document.getElementById('offersEpmChart') // <canvas id="offersEpmChart"></canvas>
  var listsContainer = document.getElementById('offersTopGeoLists') // <div id="offersTopGeoLists"></div>

  if (offersCanvas || listsContainer) {
    var OFFERS_ENDPOINT = '/?p=dashboard&ajax=offers_topgeo'
    var OFFERS_REFRESH_MS = 60000
    // state
    var offersData = [] // [{offer_id, offer_name, epm_offer, geos:[{geo, epm_geo}]}]
    var resizeObserverAttached = false
    var offersTimer = null

    function groupNormalizeOffers(json) {
      // Accept either:
      // 1) { offers: [ {offer_id, offer_name, epm_offer, geos:[{geo, epm_geo}, ...]} ] }
      // 2) [ {offer_id, offer_name, epm_offer, geo, epm_geo}, ... ] flat rows
      // 3) { rows: [...] } like #2
      var src = json
      if (json && Array.isArray(json.offers)) src = json.offers
      else if (json && Array.isArray(json.rows)) src = json.rows

      var map = Object.create(null)
      function pushRow(row) {
        if (!row) return
        var oid = row.offer_id || row.oid || row.id
        if (oid == null) return
        var oname = row.offer_name || row.name || ('Offer #' + oid)
        var epmOffer = Number(row.epm_offer != null ? row.epm_offer : row.epm || row.offer_epm)
        if (!map[oid]) {
          map[oid] = { offer_id: oid, offer_name: oname, epm_offer: isNaN(epmOffer) ? 0 : epmOffer, geos: [] }
        } else if (!isNaN(epmOffer)) {
          map[oid].epm_offer = epmOffer
        }
        var g = row.geo
        var eg = Number(row.epm_geo != null ? row.epm_geo : row.geo_epm)
        if (g != null) {
          map[oid].geos.push({ geo: String(g), epm_geo: isNaN(eg) ? 0 : eg })
        }
      }

      if (Array.isArray(src)) {
        for (var i = 0; i < src.length; i++) {
          var it = src[i]
          if (it && Array.isArray(it.geos)) {
            // already grouped
            var oid = it.offer_id || it.oid || it.id
            var oname = it.offer_name || it.name || ('Offer #' + oid)
            var epmOffer = Number(it.epm_offer != null ? it.epm_offer : it.epm || it.offer_epm)
            var entry = { offer_id: oid, offer_name: oname, epm_offer: isNaN(epmOffer) ? 0 : epmOffer, geos: [] }
            for (var j = 0; j < it.geos.length; j++) {
              var gg = it.geos[j]
              if (!gg) continue
              var eg = Number(gg.epm_geo != null ? gg.epm_geo : gg.geo_epm)
              entry.geos.push({ geo: gg.geo, epm_geo: isNaN(eg) ? 0 : eg })
            }
            map[oid] = entry
          } else {
            pushRow(it)
          }
        }
      } else if (src && typeof src === 'object') {
        // maybe keyed by offer id
        for (var k in src) {
          if (!Object.prototype.hasOwnProperty.call(src, k)) continue
          pushRow(src[k])
        }
      }

      // to array
      var out = []
      for (var id in map) {
        if (!Object.prototype.hasOwnProperty.call(map, id)) continue
        var o = map[id]
        // sort geos desc by epm and keep top-5
        o.geos.sort(function (a, b) { return (b.epm_geo || 0) - (a.epm_geo || 0) })
        if (o.geos.length > 5) o.geos = o.geos.slice(0, 5)
        out.push(o)
      }
      // sort offers by epm desc
      out.sort(function (a, b) { return (b.epm_offer || 0) - (a.epm_offer || 0) })
      return out
    }

    // Simple number formatter
    function fmtNum(x) {
      var n = Number(x || 0)
      if (!isFinite(n)) n = 0
      return n.toFixed(2)
    }

    // RENDER: Vanilla bar chart on canvas
    function renderOffersChart() {
      if (!offersCanvas) return
      var ctx2d = offersCanvas.getContext('2d')
      var dpr = window.devicePixelRatio || 1
      var cssWidth = offersCanvas.clientWidth || 600
      var cssHeight = offersCanvas.clientHeight || 260
      offersCanvas.width = Math.max(300, Math.floor(cssWidth * dpr))
      offersCanvas.height = Math.max(180, Math.floor(cssHeight * dpr))

      var W = offersCanvas.width
      var H = offersCanvas.height
      ctx2d.setTransform(1, 0, 0, 1, 0, 0)
      ctx2d.clearRect(0, 0, W, H)
      ctx2d.scale(dpr, dpr)

      // Work in CSS pixels for drawing
      var leftPad = 48
      var rightPad = 16
      var topPad = 20
      var bottomPad = 80 // allow rotated labels
      var plotW = (W / dpr) - leftPad - rightPad
      var plotH = (H / dpr) - topPad - bottomPad

      // Background
      ctx2d.fillStyle = '#ffffff'
      ctx2d.fillRect(0, 0, W, H)

      // Title
      ctx2d.fillStyle = '#111'
      ctx2d.font = '600 14px -apple-system,system-ui,Segoe UI,Roboto,Helvetica,Arial'
      ctx2d.fillText('EPM по офферам', leftPad, 16)

      var labels = offersData.map(function (o) { return o.offer_name })
      var values = offersData.map(function (o) { return Number(o.epm_offer || 0) })
      var maxVal = 0
      for (var i = 0; i < values.length; i++) {
        if (values[i] > maxVal) maxVal = values[i]
      }
      if (maxVal <= 0) maxVal = 1

      // Grid lines and Y axis ticks (5 steps)
      var steps = 5
      ctx2d.strokeStyle = '#eee'
      ctx2d.fillStyle = '#666'
      ctx2d.font = '12px -apple-system,system-ui,Segoe UI,Roboto,Helvetica,Arial'
      for (var s = 0; s <= steps; s++) {
        var y = topPad + plotH - (plotH * s / steps)
        ctx2d.beginPath()
        ctx2d.moveTo(leftPad, y)
        ctx2d.lineTo(leftPad + plotW, y)
        ctx2d.stroke()
        var val = maxVal * s / steps
        ctx2d.fillText(fmtNum(val), 4, y + 4)
      }

      // Bars
      var n = values.length
      if (n === 0) {
        ctx2d.fillStyle = '#888'
        ctx2d.fillText('Нет данных', leftPad, topPad + 20)
        return
      }
      var gap = 10
      var barW = Math.max(12, (plotW - gap * (n - 1)) / n)
      var x = leftPad
      for (var b = 0; b < n; b++) {
        var valb = values[b]
        var h = (valb / maxVal) * plotH
        var yTop = topPad + (plotH - h)

        // bar
        ctx2d.fillStyle = '#6c8ef5'
        ctx2d.fillRect(x, yTop, barW, h)
        // border
        ctx2d.strokeStyle = '#3f6ae0'
        ctx2d.strokeRect(x + 0.5, yTop + 0.5, barW - 1, h - 1)

        // value label
        ctx2d.fillStyle = '#111'
        ctx2d.font = '12px -apple-system,system-ui,Segoe UI,Roboto,Helvetica,Arial'
        var txt = fmtNum(valb)
        var tw = ctx2d.measureText(txt).width
        ctx2d.fillText(txt, x + (barW - tw) / 2, yTop - 4)

        // x label (rotated)
        var lx = x + barW / 2
        var ly = topPad + plotH + 6
        ctx2d.save()
        ctx2d.translate(lx, ly)
        ctx2d.rotate(-Math.PI / 4)
        ctx2d.fillStyle = '#333'
        var label = String(labels[b] || '')
        // Trim long labels
        if (label.length > 20) label = label.slice(0, 19) + '…'
        ctx2d.fillText(label, -ctx2d.measureText(label).width / 2, 12)
        ctx2d.restore()

        x += barW + gap
      }
    }

    // RENDER: Top-5 geo lists
    function renderTopGeoLists() {
      if (!listsContainer) return
      // Clear
      while (listsContainer.firstChild) listsContainer.removeChild(listsContainer.firstChild)

      for (var i = 0; i < offersData.length; i++) {
        var o = offersData[i]
        var block = document.createElement('div')
        block.className = 'offer-geo-block'
        block.style.margin = '10px 0'
        block.style.padding = '10px 12px'
        block.style.border = '1px solid #e6e6e6'
        block.style.borderRadius = '6px'
        block.style.background = '#fff'

        var title = document.createElement('div')
        title.textContent = (o.offer_name || ('Offer #' + o.offer_id)) + ' — EPM: ' + fmtNum(o.epm_offer)
        title.style.fontWeight = '600'
        title.style.marginBottom = '6px'
        block.appendChild(title)

        if (!o.geos || o.geos.length === 0) {
          var empty = document.createElement('div')
          empty.textContent = 'Нет данных по GEO'
          empty.style.color = '#666'
          block.appendChild(empty)
        } else {
          var ul = document.createElement('ul')
          ul.style.margin = '0'
          ul.style.paddingLeft = '18px'
          for (var j = 0; j < Math.min(5, o.geos.length); j++) {
            var g = o.geos[j]
            var li = document.createElement('li')
            li.textContent = String(g.geo) + ': EPM ' + fmtNum(g.epm_geo)
            ul.appendChild(li)
          }
          block.appendChild(ul)
        }

        listsContainer.appendChild(block)
      }
    }

    function fetchOffers() {
      return fetch(OFFERS_ENDPOINT, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json() })
        .then(function (json) { return groupNormalizeOffers(json) })
    }

    function refreshOffers() {
      fetchOffers()
        .then(function (arr) {
          offersData = arr || []
          renderOffersChart()
          renderTopGeoLists()
        })
        .catch(function () {
          // Render placeholders if needed
          offersData = offersData || []
          renderOffersChart()
          renderTopGeoLists()
        })
    }

    // Initial fetch + periodic refresh
    refreshOffers()
    if (offersTimer) clearInterval(offersTimer)
    offersTimer = setInterval(refreshOffers, OFFERS_REFRESH_MS)

    // Redraw on resize for crisp layout
    if (!resizeObserverAttached && offersCanvas) {
      resizeObserverAttached = true
      var ro
      if ('ResizeObserver' in window) {
        ro = new ResizeObserver(function () { renderOffersChart() })
        ro.observe(offersCanvas)
      } else {
        window.addEventListener('resize', renderOffersChart)
      }
    }
  }
}())