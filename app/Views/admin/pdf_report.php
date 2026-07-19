<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biometric Verification Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            color: #333;
            background: #fff;
            padding: 30px;
        }
        .report-header {
            border-bottom: 2px double #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .university-title {
            font-weight: 700;
            font-size: 1.6rem;
            text-transform: uppercase;
        }
        .report-title {
            font-weight: 600;
            font-size: 1.2rem;
            color: #666;
            margin-top: 5px;
        }
        .meta-box {
            font-size: 0.9rem;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 25px;
        }
        table {
            font-size: 0.85rem;
        }
        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Printable Area Controls -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print bg-light p-3 rounded">
        <span>Click <strong>Print</strong> to generate PDF using browser options.</span>
        <div>
            <button class="btn btn-secondary me-2 btn-sm" onclick="window.close()">Close</button>
            <button class="btn btn-primary btn-sm" onclick="window.print()">Print Document</button>
        </div>
    </div>

    <!-- Document Header -->
    <div class="report-header text-center">
        <h2 class="university-title">State University of Technology</h2>
        <h4 class="report-title">Contactless Facial Biometric Verification Report</h4>
        <small class="text-muted">Generated on: <?php echo date('F j, Y, h:i A'); ?></small>
    </div>

    <!-- Metadata Details -->
    <div class="meta-box">
        <div class="row">
            <div class="col-6">
                <strong>Filter Scope:</strong> 
                <?php echo !empty($filters['date_range']) ? ucfirst($filters['date_range']) : 'All Time'; ?>
            </div>
            <div class="col-6 text-end">
                <strong>Status Filter:</strong>
                <?php echo !empty($filters['status']) ? strtoupper($filters['status']) : 'All Attempts'; ?>
            </div>
            <div class="col-6 mt-2">
                <strong>Records Count:</strong> <?php echo count($logs); ?> entries
            </div>
        </div>
    </div>

    <!-- Logs Grid -->
    <table class="table table-bordered table-striped align-middle">
        <thead>
            <tr>
                <th style="width: 5%;">S/N</th>
                <th style="width: 15%;">Matric No.</th>
                <th>Student Name</th>
                <th style="width: 15%;">Department</th>
                <th style="width: 15%;">Timestamp</th>
                <th style="width: 15%;">IP Address</th>
                <th style="width: 10%;">Score</th>
                <th style="width: 10%;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="8" class="text-center py-4">No records matched filters.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $index => $row): ?>
                    <tr>
                        <td class="text-center"><?php echo $index + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($row['matric_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['department_name']); ?></td>
                        <td><?php echo date('Y-m-d', strtotime($row['date'])) . ' ' . date('H:i', strtotime($row['time'])); ?></td>
                        <td><?php echo htmlspecialchars($row['ip_address']); ?></td>
                        <td class="text-center"><?php echo $row['score'] > 0 ? round($row['score'] * 100, 1) . '%' : 'N/A'; ?></td>
                        <td class="text-center">
                            <span class="badge <?php echo $row['status'] === 'success' ? 'bg-success' : 'bg-danger'; ?> text-white text-uppercase">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <script>
        // Trigger print immediately on ready
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>
