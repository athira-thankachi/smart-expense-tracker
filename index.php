<?php
$conn = mysqli_connect("localhost", "root", "", "expense_tracker");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

/* ADD EXPENSE */
if (isset($_POST['submit'])) {
    $date = $_POST['date'];
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $description = $_POST['description'];

    mysqli_query($conn, "INSERT INTO transactions (date, category, amount, description)
                        VALUES ('$date', '$category', '$amount', '$description')");
}

/* DELETE EXPENSE */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM transactions WHERE id=$id");
}

/* MONTH FILTER */
$selectedMonth = $_GET['month'] ?? date('m');

$result = mysqli_query($conn,
    "SELECT * FROM transactions
     WHERE MONTH(date) = '$selectedMonth'
     ORDER BY date DESC"
);

/* MONTHLY TOTAL */
$total_query = mysqli_query($conn,
    "SELECT SUM(amount) as total
     FROM transactions
     WHERE MONTH(date) = '$selectedMonth'"
);
$total = mysqli_fetch_assoc($total_query)['total'] ?? 0;

/* CATEGORY DATA FOR CHART */
$chart_query = mysqli_query($conn,
    "SELECT category, SUM(amount) as total
     FROM transactions
     WHERE MONTH(date) = '$selectedMonth'
     GROUP BY category"
);

$categories = [];
$amounts = [];

while($row = mysqli_fetch_assoc($chart_query)){
    $categories[] = $row['category'];
    $amounts[] = $row['total'];
}

/* BUDGET LIMIT */
$budgetLimit = 10000;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Smart Expense Tracker</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-light">

<div class="container mt-5">

    <h2 class="text-center mb-4">Smart Personal Expense Tracker</h2>

    <!-- MONTH FILTER -->
    <form method="GET" class="mb-3">
        <label>Select Month:</label>
        <select name="month" onchange="this.form.submit()" class="form-select w-25">
            <?php
            for($m=1; $m<=12; $m++){
                $monthValue = str_pad($m,2,"0",STR_PAD_LEFT);
                $selected = ($selectedMonth == $monthValue) ? "selected" : "";
                echo "<option value='$monthValue' $selected>$monthValue</option>";
            }
            ?>
        </select>
    </form>

    <!-- TOTAL -->
    <div class="alert alert-info text-center">
        <strong>Total Expenses:</strong> ₹<?php echo $total; ?>
    </div>

    <!-- BUDGET ALERT -->
    <?php if($total > $budgetLimit){ ?>
        <div class="alert alert-danger text-center">
            ⚠ Budget Exceeded! Limit: ₹<?php echo $budgetLimit; ?>
        </div>
    <?php } ?>

    <!-- EXPENSE FORM -->
    <div class="card p-4 mb-4 shadow">
        <form method="POST">
            <div class="row">
                <div class="col-md-3">
                    <label>Date</label>
                    <input type="date" name="date" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label>Category</label>
                    <select name="category" class="form-control" required>
                        <option>Food</option>
                        <option>Transport</option>
                        <option>Bills</option>
                        <option>Entertainment</option>
                        <option>Other</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label>Amount</label>
                    <input type="number" name="amount" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label>Description</label>
                    <input type="text" name="description" class="form-control">
                </div>
            </div>

            <button type="submit" name="submit" class="btn btn-primary mt-3">
                Add Expense
            </button>
        </form>
    </div>

    <!-- TABLE WITH SERIAL NUMBER -->
    <div class="card p-4 shadow mb-4">
        <h4>Expense Records</h4>
        <table class="table table-striped">
            <tr>
                <th>No</th>
                <th>Date</th>
                <th>Category</th>
                <th>Amount</th>
                <th>Description</th>
                <th>Action</th>
            </tr>

            <?php $serial = 1; ?>
            <?php while($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo $serial++; ?></td>
                <td><?php echo $row['date']; ?></td>
                <td><?php echo $row['category']; ?></td>
                <td>₹<?php echo $row['amount']; ?></td>
                <td><?php echo $row['description']; ?></td>
                <td>
                    <a href="?delete=<?php echo $row['id']; ?>&month=<?php echo $selectedMonth; ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Delete this expense?')">
                       Delete
                    </a>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>

    <!-- CHART -->
    <div class="card p-4 shadow">
        <div class="d-flex justify-content-between">
            <h4>Expense by Category</h4>
            <button class="btn btn-secondary btn-sm" onclick="toggleChart()">
                Toggle Chart
            </button>
        </div>

        <div style="width:350px; height:350px; margin:auto;">
            <canvas id="expenseChart"></canvas>
        </div>
    </div>

</div>

<script>
let chartType = 'pie';
const ctx = document.getElementById('expenseChart');

let expenseChart = new Chart(ctx, {
    type: chartType,
    data: {
        labels: <?php echo json_encode($categories); ?>,
        datasets: [{
            data: <?php echo json_encode($amounts); ?>,
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});

function toggleChart(){
    chartType = (chartType === 'pie') ? 'bar' : 'pie';
    expenseChart.destroy();
    expenseChart = new Chart(ctx, {
        type: chartType,
        data: {
            labels: <?php echo json_encode($categories); ?>,
            datasets: [{
                data: <?php echo json_encode($amounts); ?>,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}
</script>

</body>
</html>