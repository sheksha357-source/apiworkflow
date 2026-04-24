<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>User CSV Import</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Arial, Helvetica, sans-serif;
        }
        body {
            margin: 0;
            background: #f4f7fb;
            color: #172033;
        }
        .page {
            max-width: 980px;
            margin: 0 auto;
            padding: 32px 20px 48px;
        }
        .panel {
            background: #ffffff;
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(18, 38, 63, 0.08);
            padding: 24px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 28px;
        }
        p {
            margin: 0 0 20px;
            color: #52627a;
        }
        .row {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 12px;
            align-items: end;
            margin-bottom: 20px;
        }
        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #c8d3e1;
            border-radius: 8px;
            background: #fbfdff;
        }
        button {
            height: 44px;
            padding: 0 18px;
            border: 0;
            border-radius: 8px;
            background: #1f6feb;
            color: #fff;
            cursor: pointer;
            font-weight: 600;
        }
        button:disabled {
            cursor: not-allowed;
            background: #96afcf;
        }
        .hint {
            font-size: 14px;
            color: #6a7b94;
            margin-bottom: 18px;
        }
        .progress-wrap {
            margin: 18px 0 22px;
        }
        .progress-bar {
            height: 16px;
            background: #e8eef7;
            border-radius: 999px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #1f6feb, #2fbf71);
            transition: width 0.2s ease;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
            margin: 18px 0 24px;
        }
        .stat {
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            padding: 14px;
            background: #fbfdff;
        }
        .stat-label {
            font-size: 12px;
            color: #6a7b94;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .stat-value {
            font-size: 22px;
            font-weight: 700;
        }
        .status-line {
            margin-top: 10px;
            font-size: 14px;
            color: #31445f;
        }
        .records {
            border: 1px solid #d9e2ef;
            border-radius: 8px;
            overflow: hidden;
        }
        .records-header {
            padding: 14px 16px;
            background: #f8fbff;
            border-bottom: 1px solid #d9e2ef;
            font-weight: 700;
        }
        .records-list {
            list-style: none;
            margin: 0;
            padding: 0;
            max-height: 360px;
            overflow: auto;
        }
        .records-list li {
            display: grid;
            grid-template-columns: 92px 1fr 120px;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid #edf2f8;
            font-size: 14px;
        }
        .records-list li:last-child {
            border-bottom: 0;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .created { background: #eaf8f0; color: #19703a; }
        .updated { background: #eaf2ff; color: #1f5fcc; }
        .failed { background: #fdecec; color: #b42318; }
        .empty {
            padding: 16px;
            color: #6a7b94;
            font-size: 14px;
        }
        @media (max-width: 800px) {
            .row, .stats, .records-list li {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="panel">
            <h1>User CSV Import</h1>
            <p>Upload a CSV file and import records into the <strong>users</strong> table with live progress.</p>

            <div class="hint">CSV headers supported: <code>name</code>, <code>email</code>, <code>password</code>. If password is empty, a random password is generated.</div>

            <div class="row">
                <input type="file" id="csvFile" accept=".csv,text/csv">
                <button id="startImport">Start Import</button>
            </div>

            <div class="progress-wrap">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill"></div>
                </div>
                <div class="status-line" id="statusLine">Waiting for CSV file.</div>
            </div>

            <div class="stats">
                <div class="stat"><div class="stat-label">Total</div><div class="stat-value" id="totalCount">0</div></div>
                <div class="stat"><div class="stat-label">Completed</div><div class="stat-value" id="completedCount">0</div></div>
                <div class="stat"><div class="stat-label">Remaining</div><div class="stat-value" id="remainingCount">0</div></div>
                <div class="stat"><div class="stat-label">Created</div><div class="stat-value" id="createdCount">0</div></div>
                <div class="stat"><div class="stat-label">Updated</div><div class="stat-value" id="updatedCount">0</div></div>
                <div class="stat"><div class="stat-label">Failed</div><div class="stat-value" id="failedCount">0</div></div>
            </div>

            <div class="records">
                <div class="records-header">Live Record Status</div>
                <ul class="records-list" id="recordsList">
                    <li class="empty">No records processed yet.</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        const batchSize = 25;
        const fileInput = document.getElementById('csvFile');
        const startButton = document.getElementById('startImport');
        const progressFill = document.getElementById('progressFill');
        const statusLine = document.getElementById('statusLine');
        const recordsList = document.getElementById('recordsList');

        const totalCount = document.getElementById('totalCount');
        const completedCount = document.getElementById('completedCount');
        const remainingCount = document.getElementById('remainingCount');
        const createdCount = document.getElementById('createdCount');
        const updatedCount = document.getElementById('updatedCount');
        const failedCount = document.getElementById('failedCount');

        const counters = {
            total: 0,
            completed: 0,
            created: 0,
            updated: 0,
            failed: 0
        };

        function resetDashboard() {
            counters.total = 0;
            counters.completed = 0;
            counters.created = 0;
            counters.updated = 0;
            counters.failed = 0;
            progressFill.style.width = '0%';
            totalCount.textContent = '0';
            completedCount.textContent = '0';
            remainingCount.textContent = '0';
            createdCount.textContent = '0';
            updatedCount.textContent = '0';
            failedCount.textContent = '0';
            statusLine.textContent = 'Waiting for CSV file.';
            recordsList.innerHTML = '<li class="empty">No records processed yet.</li>';
        }

        function updateDashboard() {
            totalCount.textContent = counters.total;
            completedCount.textContent = counters.completed;
            remainingCount.textContent = Math.max(counters.total - counters.completed, 0);
            createdCount.textContent = counters.created;
            updatedCount.textContent = counters.updated;
            failedCount.textContent = counters.failed;

            const percent = counters.total === 0 ? 0 : (counters.completed / counters.total) * 100;
            progressFill.style.width = percent.toFixed(2) + '%';
        }

        function appendResult(result, absoluteRowNumber) {
            const emptyRow = recordsList.querySelector('.empty');
            if (emptyRow) {
                emptyRow.remove();
            }

            const item = document.createElement('li');
            item.innerHTML = `
                <div>Row ${absoluteRowNumber}</div>
                <div>${escapeHtml(result.email || 'No email')}<br><small>${escapeHtml(result.message)}</small></div>
                <div><span class="badge ${result.status}">${escapeHtml(result.status)}</span></div>
            `;

            recordsList.prepend(item);

            while (recordsList.children.length > 15) {
                recordsList.removeChild(recordsList.lastChild);
            }
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function parseCsv(text) {
            const rows = [];
            let current = '';
            let row = [];
            let inQuotes = false;

            for (let i = 0; i < text.length; i++) {
                const char = text[i];
                const nextChar = text[i + 1];

                if (char === '"') {
                    if (inQuotes && nextChar === '"') {
                        current += '"';
                        i++;
                    } else {
                        inQuotes = !inQuotes;
                    }
                    continue;
                }

                if (char === ',' && !inQuotes) {
                    row.push(current);
                    current = '';
                    continue;
                }

                if ((char === '\n' || char === '\r') && !inQuotes) {
                    if (char === '\r' && nextChar === '\n') {
                        i++;
                    }
                    row.push(current);
                    rows.push(row);
                    row = [];
                    current = '';
                    continue;
                }

                current += char;
            }

            if (current.length > 0 || row.length > 0) {
                row.push(current);
                rows.push(row);
            }

            return rows
                .filter(columns => columns.some(value => String(value).trim() !== ''))
                .map(columns => columns.map(value => String(value).trim()));
        }

        function mapRows(rawRows) {
            if (rawRows.length === 0) {
                return [];
            }

            const headers = rawRows[0].map(header => header.toLowerCase());
            const nameIndex = headers.indexOf('name');
            const emailIndex = headers.indexOf('email');
            const passwordIndex = headers.indexOf('password');

            if (nameIndex === -1 || emailIndex === -1) {
                throw new Error('CSV must contain name and email headers.');
            }

            return rawRows.slice(1).map(columns => ({
                name: columns[nameIndex] || '',
                email: columns[emailIndex] || '',
                password: passwordIndex === -1 ? '' : (columns[passwordIndex] || '')
            }));
        }

        async function sendBatch(batch, batchStartIndex) {
            const response = await fetch('/uploadfile/import-batch', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ rows: batch })
            });

            if (!response.ok) {
                const errorData = await response.json().catch(() => ({}));
                throw new Error(errorData.message || 'Batch import failed.');
            }

            const data = await response.json();

            counters.completed += batch.length;
            counters.created += data.created || 0;
            counters.updated += data.updated || 0;
            counters.failed += data.failed || 0;
            updateDashboard();

            (data.results || []).forEach((result, index) => {
                appendResult(result, batchStartIndex + index + 1);
            });
        }

        startButton.addEventListener('click', async () => {
            const file = fileInput.files[0];
            if (!file) {
                alert('Please choose a CSV file.');
                return;
            }

            resetDashboard();
            startButton.disabled = true;
            statusLine.textContent = 'Reading CSV file...';

            try {
                const fileText = await file.text();
                const rawRows = parseCsv(fileText);
                const rows = mapRows(rawRows);

                counters.total = rows.length;
                updateDashboard();

                if (rows.length === 0) {
                    throw new Error('CSV file has no data rows.');
                }

                for (let start = 0; start < rows.length; start += batchSize) {
                    const batch = rows.slice(start, start + batchSize);
                    statusLine.textContent = `Importing records ${start + 1} to ${start + batch.length} of ${rows.length}...`;
                    await sendBatch(batch, start);
                }

                statusLine.textContent = `Import complete. ${counters.completed} processed, ${Math.max(counters.total - counters.completed, 0)} remaining.`;
            } catch (error) {
                statusLine.textContent = error.message || 'Import failed.';
            } finally {
                startButton.disabled = false;
            }
        });

        resetDashboard();
    </script>
</body>
</html>
