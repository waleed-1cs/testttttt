<?php
session_start();

// DATABASE CONNECTION
$host = 'localhost';
$user = 'root';
$password = 'Mohamed_2006';
$database = 'studixa';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// DEFAULT COUNTS
$counts = [
    'Pending' => 0,
    'In Progress' => 0,
    'Done' => 0
];

// CHECK IF TABLE EXISTS
$checkTable = $conn->query("SHOW TABLES LIKE 'tasks'");

if ($checkTable->num_rows > 0) {

    $res = $conn->query("
        SELECT status, COUNT(*) as c 
        FROM tasks 
        GROUP BY status
    ");

    if ($res) {

        while ($row = $res->fetch_assoc()) {

            $counts[$row['status']] = (int) $row['c'];

        }

    }

}

$total = array_sum($counts);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks - Studixa</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Syne:wght@700;800&display=swap"
        rel="stylesheet">
    <link rel="icon" href="data:,">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #A7F3D0, #BAE6FD);
            padding: 80px 40px 40px;
            min-height: 100vh;
        }

        /* ── NAV ── */
        .main-navigation-bar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 60px;
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            border-bottom: 2px solid #34D399;
            z-index: 1000;
        }

        .website-logo {
            color: #A7F3D0;
            font-family: 'Syne', sans-serif;
            font-size: 22px;
            font-weight: 800;
            text-decoration: none;
        }

        .website-logo:hover {
            color: #34D399;
        }

        .navigation-links-container {
            display: flex;
            gap: 28px;
            align-items: center;
        }

        .navigation-links-container a {
            color: #94A3B8;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color .3s;
        }

        .navigation-links-container a:hover {
            color: #34D399;
        }

        .login-nav-button,
        .signup-nav-button {
            background: linear-gradient(90deg, #34D399, #38BDF8);
            color: #064E3B !important;
            padding: 8px 20px;
            border-radius: 10px;
            font-weight: 700 !important;
        }

        /* ── LAYOUT ── */
        .tasks-layout {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            max-width: 1400px;
            margin: 0 auto;
        }

        .tasks-table-section {
            flex: 2;
            background: rgba(255, 255, 255, .95);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, .1);
        }

        .add-task-section {
            flex: 1;
            background: rgba(255, 255, 255, .95);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, .1);
            height: fit-content;
        }

        .section-title {
            color: #065F46;
            font-size: 22px;
            font-weight: bold;
            border-left: 5px solid #34D399;
            padding-left: 15px;
            margin-bottom: 20px;
        }

        /* ── TABLE ── */
        .task-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-row {
            background: linear-gradient(90deg, #34D399, #38BDF8);
        }

        .header-cell {
            padding: 16px 12px;
            text-align: left;
            color: #064E3B;
            font-weight: 800;
            font-size: 14px;
        }

        .header-cell:first-child {
            border-radius: 20px 0 0 0;
        }

        .header-cell:last-child {
            border-radius: 0 20px 0 0;
        }

        .task-row {
            border-bottom: 1px solid #D1FAE5;
            transition: background .3s;
        }

        .task-row:hover {
            background: #F0FDFA;
        }

        .task-cell,
        .subject-cell,
        .date-cell,
        .status-cell,
        .actions-cell {
            padding: 12px;
            color: #065F46;
            font-size: 13px;
        }

        /* ── STATUS BADGES ── */
        .status-pending {
            background: #FEF3C7;
            color: #92400E;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }

        .status-progress {
            background: #DBEAFE;
            color: #1E40AF;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }

        .status-done {
            background: #D1FAE5;
            color: #065F46;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }

        /* ── BUTTONS ── */
        .edit-btn,
        .delete-btn {
            border: none;
            padding: 5px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 11px;
            font-weight: bold;
            margin-right: 5px;
            transition: .3s;
        }

        .edit-btn {
            background: #38BDF8;
            color: white;
        }

        .edit-btn:hover {
            background: #0284C7;
            transform: scale(1.05);
        }

        .delete-btn {
            background: #EF4444;
            color: white;
        }

        .delete-btn:hover {
            background: #DC2626;
            transform: scale(1.05);
        }

        /* ── MODAL ── */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, .5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .edit-modal {
            background: white;
            border-radius: 20px;
            padding: 30px;
            width: 400px;
            max-width: 90%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, .2);
        }

        .edit-modal h3 {
            color: #065F46;
            margin-bottom: 20px;
            font-size: 22px;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .save-btn {
            flex: 1;
            background: linear-gradient(90deg, #34D399, #38BDF8);
            color: #064E3B;
            border: none;
            padding: 10px;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
        }

        .cancel-btn {
            flex: 1;
            background: #EF4444;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
        }

        /* ── FORM ── */
        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            color: #065F46;
            font-weight: bold;
            margin-bottom: 6px;
            font-size: 13px;
        }

        .form-input,
        .form-select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #D1FAE5;
            background: #F0FDFA;
            font-size: 13px;
            font-family: 'Nunito', sans-serif;
        }

        .add-btn {
            background: linear-gradient(90deg, #34D399, #38BDF8);
            color: #064E3B;
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            margin-top: 10px;
        }

        .add-btn:hover {
            transform: scale(1.02);
            box-shadow: 0 5px 15px rgba(0, 0, 0, .2);
        }

        /* ── SUMMARY ── */
        .summary-section {
            background: rgba(255, 255, 255, .95);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, .1);
            margin-top: 25px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }

        .summary-stats {
            display: flex;
            gap: 20px;
            justify-content: space-around;
            flex-wrap: wrap;
        }

        .stat-card {
            flex: 1;
            text-align: center;
            padding: 18px;
            background: #F0FDFA;
            border-radius: 15px;
            min-width: 100px;
            transition: .3s;
            border: 1px solid #D1FAE5;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, .1);
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #065F46;
        }

        .stat-label {
            color: #065F46;
            margin-top: 6px;
            font-weight: bold;
            font-size: 13px;
        }

        /* ── EMPTY ROW ── */
        .empty-row td {
            text-align: center;
            padding: 40px;
            color: #6B7280;
            font-size: 14px;
        }

        @media (max-width:768px) {
            body {
                padding: 70px 20px 30px;
            }

            .tasks-layout {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <!-- NAV -->
    <div class="main-navigation-bar">
        <a href="index.php" class="website-logo"><i class="fas fa-graduation-cap"></i> Studixa</a>
        <div class="navigation-links-container">
            <a href="Task9.php" style="color:#34D399;">Tasks</a>
            <a href="study-planner.html">Planner</a>
            <a href="quiz.html"> Quiz</a>
            <a href="dashboard.php"> Dashboard</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php" class="login-nav-button"> Logout</a>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div id="editModal" class="modal-overlay">
        <div class="edit-modal">
            <h3>Edit Task</h3>
            <input type="hidden" id="editTaskId">
            <div class="form-group">
                <label class="form-label">Task Name</label>
                <input type="text" id="editTaskName" class="form-input">
            </div>
            <div class="form-group">
                <label class="form-label">Subject</label>
                <input type="text" id="editSubject" class="form-input">
            </div>
            <div class="form-group">
                <label class="form-label">Due Date</label>
                <input type="date" id="editDueDate" class="form-input">
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select id="editStatus" class="form-select">
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Done">Done</option>
                </select>
            </div>
            <div class="modal-buttons">
                <button class="save-btn" onclick="saveEdit()">Save</button>
                <button class="cancel-btn" onclick="closeModal()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- MAIN LAYOUT -->
    <div class="tasks-layout">
        <!-- TABLE -->
        <div class="tasks-table-section">
            <h2 class="section-title">My Tasks</h2>
            <table class="task-table">
                <thead>
                    <tr class="header-row">
                        <th class="header-cell">Task</th>
                        <th class="header-cell">Subject</th>
                        <th class="header-cell">Due Date</th>
                        <th class="header-cell">Status</th>
                        <th class="header-cell">Actions</th>
                    </tr>
                </thead>
                <tbody id="taskTableBody">
                    <tr class="empty-row">
                        <td colspan="5">Loading tasks…</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ADD FORM -->
        <div class="add-task-section">
            <h2 class="section-title">Add New Task</h2>
            <div class="form-group">
                <label class="form-label">Task Name</label>
                <input type="text" class="form-input" id="newTaskName" placeholder="Enter task name">
            </div>
            <div class="form-group">
                <label class="form-label">Subject</label>
                <input type="text" class="form-input" id="newSubject" placeholder="Enter subject">
            </div>
            <div class="form-group">
                <label class="form-label">Due Date</label>
                <input type="date" class="form-input" id="newDueDate">
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select class="form-select" id="newStatus">
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Done">Done</option>
                </select>
            </div>
            <button class="add-btn" onclick="addNewTask()">Add Task</button>
        </div>
    </div>

    <!-- SUMMARY -->
    <div class="summary-section">
        <h2 class="section-title">Task Summary</h2>
        <div class="summary-stats">
            <div class="stat-card">
                <div class="stat-number" id="pendingCount"><?= $counts['Pending'] ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="progressCount"><?= $counts['In Progress'] ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="doneCount"><?= $counts['Done'] ?></div>
                <div class="stat-label">Done</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="totalCount"><?= $total ?></div>
                <div class="stat-label">Total Tasks</div>
            </div>
        </div>
    </div>

    <script>
        const API = 'tasks_api.php'; // ← all requests go here, never returns HTML

        /* ── HELPERS ── */
        function statusHTML(s) {
            const map = {
                'Pending': '<span class="status-pending">Pending</span>',
                'In Progress': '<span class="status-progress">In Progress</span>',
                'Done': '<span class="status-done">Done</span>',
            };
            return map[s] || s;
        }

        function escapeHtml(t) {
            const d = document.createElement('div');
            d.textContent = t;
            return d.innerHTML;
        }

        /* ── LOAD TASKS ── */
        function loadTasks() {
            fetch(`${API}?action=get`)
                .then(r => r.json())
                .then(tasks => {
                    const tbody = document.getElementById('taskTableBody');
                    if (!tasks.length) {
                        tbody.innerHTML = '<tr class="empty-row"><td colspan="5">No tasks yet. Add your first task!</td></tr>';
                    } else {
                        tbody.innerHTML = tasks.map(t => `
                        <tr class="task-row">
                            <td class="task-cell">${escapeHtml(t.name)}</td>
                            <td class="subject-cell">${escapeHtml(t.subject)}</td>
                            <td class="date-cell">${t.dueDate}</td>
                            <td class="status-cell">${statusHTML(t.status)}</td>
                            <td class="actions-cell">
                                <button class="edit-btn"   onclick="openEdit(${t.id},'${escapeHtml(t.name)}','${escapeHtml(t.subject)}','${t.dueDate}','${t.status}')">Edit</button>
                                <button class="delete-btn" onclick="deleteTask(${t.id})">Delete</button>
                            </td>
                        </tr>`).join('');
                    }
                    // update summary
                    let p = 0, pr = 0, d = 0;
                    tasks.forEach(t => { if (t.status === 'Pending') p++; else if (t.status === 'In Progress') pr++; else d++; });
                    document.getElementById('pendingCount').textContent = p;
                    document.getElementById('progressCount').textContent = pr;
                    document.getElementById('doneCount').textContent = d;
                    document.getElementById('totalCount').textContent = tasks.length;
                })
                .catch(() => alert('Could not load tasks. Is tasks_api.php in the same folder?'));
        }

        /* ── ADD TASK ── */
        function addNewTask() {
            const name = document.getElementById('newTaskName').value.trim();
            const subject = document.getElementById('newSubject').value.trim();
            const dueDate = document.getElementById('newDueDate').value;
            const status = document.getElementById('newStatus').value;

            if (!name || !subject || !dueDate) { alert('Please fill all fields'); return; }

            fetch(`${API}?action=add`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name, subject, dueDate, status })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('newTaskName').value = '';
                        document.getElementById('newSubject').value = '';
                        document.getElementById('newDueDate').value = '';
                        loadTasks();
                    } else {
                        alert('Error: ' + (data.error || 'Could not add task'));
                    }
                });
        }

        /* ── DELETE TASK ── */
        function deleteTask(id) {
            if (!confirm('Delete this task?')) return;
            fetch(`${API}?action=delete&id=${id}`)
                .then(r => r.json())
                .then(data => { if (data.success) loadTasks(); else alert('Delete failed'); });
        }

        /* ── OPEN EDIT MODAL (data passed directly — no extra fetch needed) ── */
        function openEdit(id, name, subject, dueDate, status) {
            document.getElementById('editTaskId').value = id;
            document.getElementById('editTaskName').value = name;
            document.getElementById('editSubject').value = subject;
            document.getElementById('editDueDate').value = dueDate;
            document.getElementById('editStatus').value = status;
            document.getElementById('editModal').style.display = 'flex';
        }

        /* ── SAVE EDIT ── */
        function saveEdit() {
            const id = parseInt(document.getElementById('editTaskId').value);
            const name = document.getElementById('editTaskName').value.trim();
            const subject = document.getElementById('editSubject').value.trim();
            const dueDate = document.getElementById('editDueDate').value;
            const status = document.getElementById('editStatus').value;

            if (!name || !subject || !dueDate) { alert('Please fill all fields'); return; }

            fetch(`${API}?action=update`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, name, subject, dueDate, status })
            })
                .then(r => r.json())
                .then(data => { if (data.success) { closeModal(); loadTasks(); } else alert('Update failed'); });
        }

        /* ── MODAL ── */
        function closeModal() { document.getElementById('editModal').style.display = 'none'; }
        document.getElementById('editModal').addEventListener('click', e => { if (e.target.id === 'editModal') closeModal(); });

        /* ── INIT ── */
        document.getElementById('newDueDate').min = new Date().toISOString().split('T')[0];
        loadTasks();
    </script>
</body>

</html>