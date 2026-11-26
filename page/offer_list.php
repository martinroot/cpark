<?
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $url = $conn->real_escape_string($_POST['url']);
    $test = isset($_POST['test']) ? 1 : 0;

    $query2 = "INSERT INTO `offer` (`id`, `name`, `url`, `payout`, `test`) VALUES (NULL, '$name', '$url', '0', '$test')";
    $conn->query($query2);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_offers'])) {
    // Получаем все ID офферов
    $queryIds = "SELECT id FROM `offer`";
    $resultIds = $conn->query($queryIds);
    $allIds = [];

    while ($row = $resultIds->fetch_assoc()) {
        $allIds[] = $row['id'];
    }

    // Перебираем все ID и обновляем значения test
    foreach ($allIds as $id) {
        $testValue = isset($_POST['offers'][$id]['test']) ? 1 : 0;
        $conn->query("UPDATE `offer` SET `test` = '$testValue' WHERE `id` = '$id'");
    }
}

$query = 'SELECT * FROM `offer` ORDER BY `id` DESC';
$result = $conn->query($query);
?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Список офферов</h1>
    </div>
    <div class="table-responsive">
        <form method="POST">
            <table class="table table-striped table-sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>GEO</th>
                        <th>Название</th>
                        <th>URL</th>
                        <th>Тест</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($line = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $line['id'] ?></td>
                            <td><a href="https://gaka.io/rtb/?p=offer_geo_select&offer_id=<?= $line['id'] ?>">GEO</a></td>
                            <td><?= htmlspecialchars($line['name']) ?></td>
                            <td><?= htmlspecialchars($line['url']) ?></td>
                            <td>
                                <input type="checkbox" name="offers[<?= $line['id'] ?>][test]" value="1" <?= $line['test'] ? 'checked' : '' ?> />
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <button type="submit" name="update_offers" class="btn btn-primary">Сохранить</button>
        </form>
        <br>
        <form method="POST">
            <label>Название:</label>
            <input type="text" name="name" value="Название оффера" required><br>
            <label>URL:</label>
            <input type="text" name="url" value="URL" required><br>
            <label>Тест:</label>
            <input type="checkbox" name="test" value="1"><br>
            <button type="submit" class="btn btn-outline-dark btn-sm">Добавить оффер</button>
        </form>
    </div>
</main>
