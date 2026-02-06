<!DOCTYPE html>
<html>

<head>
    <title>Test Code Generator API</title>
    <style>
        body {
            font-family: Arial;
            padding: 20px;
            background: #f5f5f5;
        }

        .test-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin: 10px 0;
        }

        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
        }

        .code {
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
        }

        button {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #0056b3;
        }
    </style>
</head>

<body>
    <h1>🔧 Test Code Generator API</h1>

    <div class="test-box">
        <h3>Select Category:</h3>
        <select id="category" style="padding: 10px; font-size: 16px; width: 300px;">
            <option value="">Loading...</option>
        </select>
        <button onclick="testGenerate()" style="margin-left: 10px;">🎯 Generate Code</button>
    </div>

    <div class="test-box" id="result" style="display: none;">
        <h3>Result:</h3>
        <div id="result_content"></div>
    </div>

    <div class="test-box">
        <h3>Test All Categories:</h3>
        <button onclick="testAllCategories()">🚀 Test All</button>
        <div id="all_results" style="margin-top: 15px;"></div>
    </div>

    <script>
        // Load categories
        async function loadCategories() {
            try {
                const res = await fetch('../api/get_categories.php');
                const cats = await res.json();
                const select = document.getElementById('category');
                select.innerHTML = '<option value="">-- Pilih Kategori --</option>';
                cats.forEach(cat => {
                    select.innerHTML += `<option value="${cat.id}">${cat.name} (${cat.prefix})</option>`;
                });
            } catch (e) {
                alert('Error loading categories: ' + e);
            }
        }

        // Test single generation
        async function testGenerate() {
            const catId = document.getElementById('category').value;
            if (!catId) {
                alert('Pilih kategori dulu!');
                return;
            }

            const resultDiv = document.getElementById('result');
            const contentDiv = document.getElementById('result_content');
            resultDiv.style.display = 'block';
            contentDiv.innerHTML = '⏳ Generating...';

            try {
                const url = `../api/item_code_generator.php?action=generate&category_id=${catId}`;
                console.log('Calling:', url);

                const res = await fetch(url);
                const text = await res.text();
                console.log('Response:', text);

                const data = JSON.parse(text);

                if (data.success) {
                    contentDiv.innerHTML = `
                        <div class="success">
                            ✅ <strong>SUCCESS!</strong><br/>
                            <div class="code" style="margin: 10px 0;">Code: ${data.code}</div>
                            Prefix: ${data.prefix} | Number: ${data.number}
                        </div>
                    `;
                } else {
                    contentDiv.innerHTML = `
                        <div class="error">
                            ❌ <strong>FAILED!</strong><br/>
                            ${data.message}<br/>
                            ${data.file ? 'File: ' + data.file + ':' + data.line : ''}
                        </div>
                    `;
                }
            } catch (e) {
                contentDiv.innerHTML = `
                    <div class="error">
                        ❌ <strong>ERROR!</strong><br/>
                        ${e.message}
                    </div>
                `;
            }
        }

        // Test all categories
        async function testAllCategories() {
            const resultDiv = document.getElementById('all_results');
            resultDiv.innerHTML = '<p>⏳ Testing all categories...</p>';

            try {
                const res = await fetch('../api/get_categories.php');
                const cats = await res.json();

                let html = '<table border="1" cellpadding="10" style="width: 100%; margin-top: 10px;">';
                html += '<tr><th>Category</th><th>Prefix</th><th>Generated Code</th><th>Status</th></tr>';

                for (const cat of cats) {
                    try {
                        const genRes = await fetch(`../api/item_code_generator.php?action=generate&category_id=${cat.id}`);
                        const data = await genRes.json();

                        if (data.success) {
                            html += `<tr style="background: #d4edda;">
                                <td>${cat.name}</td>
                                <td><strong>${cat.prefix}</strong></td>
                                <td><strong style="font-size: 16px;">${data.code}</strong></td>
                                <td>✅ SUCCESS</td>
                            </tr>`;
                        } else {
                            html += `<tr style="background: #f8d7da;">
                                <td>${cat.name}</td>
                                <td><strong>${cat.prefix}</strong></td>
                                <td>-</td>
                                <td>❌ ${data.message}</td>
                            </tr>`;
                        }
                    } catch (e) {
                        html += `<tr style="background: #f8d7da;">
                            <td>${cat.name}</td>
                            <td><strong>${cat.prefix}</strong></td>
                            <td>-</td>
                            <td>❌ ${e.message}</td>
                        </tr>`;
                    }
                }

                html += '</table>';
                resultDiv.innerHTML = html;

            } catch (e) {
                resultDiv.innerHTML = `<div class="error">Error: ${e.message}</div>`;
            }
        }

        // Load on start
        loadCategories();
    </script>
</body>

</html>