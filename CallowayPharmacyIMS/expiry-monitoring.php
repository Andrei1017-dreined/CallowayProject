<?php
include 'db_connection.php';

// Initialize variables
$message = '';
$message_type = '';

try {
    // Get all products with expiry dates
    $query = "SELECT product_id, name, category, stock_quantity, expiry_date, location 
              FROM products 
              WHERE (is_active = 1 OR is_active IS NULL) 
              AND expiry_date IS NOT NULL 
              ORDER BY expiry_date ASC";
    $result = $conn->query($query);
    
    // Calculate expiry statistics
    $totalProducts = 0;
    $expiredCount = 0;
    $expiringSoonCount = 0;
    $validCount = 0;
    
    $today = new DateTime();
    
    if ($result && $result->num_rows > 0) {
        $totalProducts = $result->num_rows;
        
        while ($row = $result->fetch_assoc()) {
            $expiryDate = new DateTime($row['expiry_date']);
            $diff = $today->diff($expiryDate)->format("%r%a"); // Difference in days
            
            if ($diff < 0) {
                $expiredCount++;
            } else if ($diff <= 30) {
                $expiringSoonCount++;
            } else {
                $validCount++;
            }
        }
        
        // Reset pointer for display
        $result->data_seek(0);
    }
} catch (Exception $e) {
    $message = "Database error: " . $e->getMessage();
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expiry Monitoring - Calloway Pharmacy</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="shared-polish.css">
    <link rel="stylesheet" href="polish.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e6f0ff;
            color: #0a74da;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        header {
            width: 100%;
            background: #094a92;
            color: white;
            padding: 0;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            height: 70px;
        }
        .header-inner {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 70px;
            position: relative;
        }
        .back-button {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            background: white;
            color: #094a92;
            text-decoration: none;
            font-weight: 700;
            padding: 0.5rem 1.2rem;
            border-radius: 20px;
            transition: background 0.3s, color 0.3s;
            font-size: 1rem;
            border: none;
            outline: none;
            box-shadow: 0 2px 8px rgba(10, 116, 218, 0.08);
            cursor: pointer;
        }
        .back-button:hover {
            background: #005bb5;
            color: white;
        }
        .header-title {
            font-weight: 900;
            font-size: 2.2rem;
            margin: 0;
            letter-spacing: 0.06em;
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            text-align: center;
            flex: 1;
        }
        main {
            width: 100%;
            max-width: 1400px;
            margin: 100px auto 0;
            padding: 0 2rem 2rem 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .stats-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 2rem;
            justify-content: center;
            width: 100%;
            animation: fadeInUp 0.8s cubic-bezier(.39,.575,.565,1) both;
        }
        @keyframes fadeInUp {
            0% {
                opacity: 0;
                transform: translateY(30px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .stats-card {
            flex: 1 1 200px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(10, 116, 218, 0.08);
            padding: 1rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border: 1px solid #dbeafe;
            transition: all 0.3s;
            position: relative;
            min-width: 180px;
            opacity: 0;
            animation: fadeInUp 0.7s cubic-bezier(.39,.575,.565,1) forwards;
        }
        .stats-card.total { border-left: 4px solid #0a74da; animation-delay: 0.1s; }
        .stats-card.expired { border-left: 4px solid #e74c3c; animation-delay: 0.2s; }
        .stats-card.expiring { border-left: 4px solid #f39c12; animation-delay: 0.3s; }
        .stats-card.valid { border-left: 4px solid #00CC66; animation-delay: 0.4s; }
        .stats-card .label {
            font-size: 0.9rem;
            color: #0a74da;
            opacity: 0.7;
            margin-bottom: 0.3rem;
        }
        .stats-card .value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #0a74da;
        }
        .section-title {
            color: #0a74da;
            font-size: 1.3rem;
            font-weight: 700;
            margin: 1.5rem 0 1rem;
            text-align: left;
            width: 100%;
            max-width: 600px;
        }
        .search-container {
            margin-bottom: 1.5rem;
            position: relative;
            max-width: 600px;
            width: 100%;
        }
        .search-input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.5rem;
            border: 1px solid #dbeafe;
            border-radius: 8px;
            font-size: 1rem;
            background-color: white;
            color: #0a74da;
            transition: all 0.3s;
        }
        .search-input:focus {
            outline: none;
            border-color: #0a74da;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        .search-container::before {
            content: "\f002";
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #0a74da;
            opacity: 0.5;
            font-size: 1.1rem;
            pointer-events: none;
        }
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(10, 116, 218, 0.08);
            overflow: hidden;
            border: 1px solid #dbeafe;
            margin: 1rem 0;
            width: 100%;
            max-width: 1200px;
            animation: fadeInUp 0.8s cubic-bezier(.39,.575,.565,1) both;
            animation-delay: 0.5s;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e3eafc;
        }
        th {
            background: #0a74da;
            color: white;
            font-weight: bold;
        }
        tr:hover {
            background: #f1f9ff;
        }
        @media (max-width: 900px) {
            main { padding: 0 0.5rem; }
            .stats-container { flex-direction: column; gap: 10px; }
            .table-container { padding: 0; }
        }
    </style>
</head>
<body>
    <?php 
    $page_title = 'Expiry Monitoring';
    include 'header-component.php'; 
    ?>
    <main style="margin-top: 80px;">
        <div class="stats-container">
            <div class="stats-card total">
                <div class="label">Total Medicines</div>
                <div class="value"><?php echo $totalProducts; ?></div>
            </div>
            <div class="stats-card expired">
                <div class="label">Expired</div>
                <div class="value"><?php echo $expiredCount; ?></div>
            </div>
            <div class="stats-card expiring">
                <div class="label">Expiring Soon</div>
                <div class="value"><?php echo $expiringSoonCount; ?></div>
            </div>
            <div class="stats-card valid">
                <div class="label">Valid</div>
                <div class="value"><?php echo $validCount; ?></div>
            </div>
        </div>
        <h2 class="section-title">Find Medicines</h2>
        <div class="search-container">
            <input type="text" id="searchInput" class="search-input" placeholder="Search by name, category, or location...">
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <th>Location</th>
                        <th>Expiry Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="productsTableBody">
                    <?php if ($result && $result->num_rows > 0):
                        while ($row = $result->fetch_assoc()):
                            $expiryDate = new DateTime($row['expiry_date']);
                            $diff = $today->diff($expiryDate)->format("%r%a");
                            $statusClass = '';
                            $statusText = '';
                            if ($diff < 0) {
                                $statusClass = 'expired';
                                $statusText = 'Expired';
                            } else if ($diff <= 30) {
                                $statusClass = 'expiring-soon';
                                $statusText = 'Expiring Soon';
                            } else {
                                $statusClass = 'valid';
                                $statusText = 'Valid';
                            }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['category']) ?></td>
                        <td><?= $row['stock_quantity'] ?></td>
                        <td><?= htmlspecialchars($row['location'] ?: 'Not set') ?></td>
                        <td><?= $expiryDate->format('M d, Y') ?></td>
                        <td>
                            <span class="status-badge <?= $statusClass ?>">
                                <?= $statusText ?>
                                <?php if ($diff >= 0): ?>
                                    <small>(<?= $diff ?> days left)</small>
                                <?php else: ?>
                                    <small>(<?= abs($diff) ?> days ago)</small>
                                <?php endif; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile;
                    else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:#aaa;">No medicines found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('productsTableBody');
        searchInput.addEventListener('input', function() {
          const searchTerm = this.value.toLowerCase();
          let visibleCount = 0;
          const rows = tableBody.querySelectorAll('tr');
          rows.forEach(row => {
            // Skip the 'no medicines found' row
            if (row.querySelector('td[colspan]')) return;
            const text = Array.from(row.cells)
              .map(cell => cell.textContent.toLowerCase())
              .join(' ');
            if (text.includes(searchTerm)) {
              row.style.display = '';
              visibleCount++;
            } else {
              row.style.display = 'none';
            }
          });
          // Handle empty state
          let noRow = tableBody.querySelector('.no-search-results');
          if (visibleCount === 0) {
            if (!noRow) {
              const tr = document.createElement('tr');
              tr.className = 'no-search-results';
              tr.innerHTML = '<td colspan="6" style="text-align:center; color:#aaa;">No medicines found</td>';
              tableBody.appendChild(tr);
            }
          } else if (noRow) {
            noRow.remove();
          }
        });
      });
      
      // Keyboard Shortcuts
      document.addEventListener('keydown', function(e) {
          // F5 - Refresh Data
          if (e.key === 'F5') {
              e.preventDefault();
              location.reload();
          }
      });
    </script>
    <script src="theme.js"></script>
    <script src="shared-polish.js"></script>
    <script src="global-polish.js"></script>
</body>
</html>

