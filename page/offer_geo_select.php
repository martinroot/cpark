<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (isset($_GET['offer_id'])) {
    $offer_id = (int)$_GET['offer_id'];

    // Подключение к БД
    // $conn = new mysqli(...); // Убедись, что соединение есть

    // Получаем список всех стран
    $query = "SELECT cc, title FROM kadam_geolist ORDER BY title ASC";
    $geo_result = $conn->query($query);
    $geo_list = [];
    while ($row = $geo_result->fetch_assoc()) {
        $geo_list[$row['cc']] = $row['title'];
    }

    // Если форма отправлена
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($geo_list as $cc => $title) {
            $cc = $conn->real_escape_string($cc);
            $test = isset($_POST['geo'][$cc]) ? 1 : 0; // Если чекбокс отмечен, то 1

            // Проверяем, есть ли уже такая запись
            $query_check = "SELECT id FROM offer_geo WHERE offer_id = '$offer_id' AND cc = '$cc'";
            $check_result = $conn->query($query_check);

            if ($check_result->num_rows > 0) {
                // Обновляем test
                $query_update = "UPDATE offer_geo SET test = '$test' WHERE offer_id = '$offer_id' AND cc = '$cc'";
                $conn->query($query_update);
            } else {
                // Вставляем новую запись
                $query_insert = "INSERT INTO offer_geo (cc, country	,offer_id, test, payout) VALUES ('$cc','$cc', '$offer_id', '$test', '0.0001')";
                $conn->query($query_insert);
            }
        }
    }

    // ПОВТОРНО ЗАГРУЖАЕМ АКТУАЛЬНЫЕ ДАННЫЕ ПО GEO
    $query = "SELECT cc, test FROM offer_geo WHERE offer_id = $offer_id";
    $result = $conn->query($query);
    $existing_geo = [];
    while ($row = $result->fetch_assoc()) {
        $existing_geo[$row['cc']] = $row['test'];
    }
?>

    <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Выбор гео для оффера #<?= $offer_id ?></h1>
        </div>
        
        <button type="button" class="btn btn-secondary" onclick="toggleCheckboxes(true)">Выделить все</button>
        <button type="button" class="btn btn-secondary" onclick="toggleCheckboxes(false)">Убрать все</button>
        
        <form method="POST" class="mt-3">
            <div class="row">
                <?php foreach ($geo_list as $cc => $title): ?>
                    <div class="col-md-3">
                        <label>
                            <input type="checkbox" name="geo[<?= $cc ?>]" value="1" <?= isset($existing_geo[$cc]) && $existing_geo[$cc] == 1 ? 'checked' : '' ?>>
                            <?= htmlspecialchars($title) ?> (<?= $cc ?>)
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Сохранить</button>
        </form>
    </main>

    <script>
    function toggleCheckboxes(state) {
        document.querySelectorAll('input[name^="geo"]').forEach(checkbox => {
            checkbox.checked = state;
        });
    }
    </script>
<?php
}
?>
