<?php
require_once '../config/database.php';
session_start();
// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../user/login.php');
    exit();
}

$pdo = getDBConnection();

// Handle workout schedule actions
if ($_POST['action'] ?? '' === 'add_schedule') {
    $title = $_POST['title'];
    $day_of_week = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $workout_type = $_POST['workout_type'];
    $trainer = $_POST['trainer'];
    $description = $_POST['description'];
    $max_participants = !empty($_POST['max_participants']) ? (int)$_POST['max_participants'] : null;
    $status = $_POST['status'] ?? 'active';

    $stmt = $pdo->prepare("
        INSERT INTO workout_schedules (title, day_of_week, start_time, end_time, workout_type, trainer, description, max_participants, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$title, $day_of_week, $start_time, $end_time, $workout_type, $trainer, $description, $max_participants, $status]);

    header('Location: manage_workout_schedule.php?success=1');
    exit();
}

if ($_POST['action'] ?? '' === 'update_schedule') {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $day_of_week = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $workout_type = $_POST['workout_type'];
    $trainer = $_POST['trainer'];
    $description = $_POST['description'];
    $max_participants = !empty($_POST['max_participants']) ? (int)$_POST['max_participants'] : null;
    $status = $_POST['status'];

    $stmt = $pdo->prepare("
        UPDATE workout_schedules 
        SET title=?, day_of_week=?, start_time=?, end_time=?, workout_type=?, trainer=?, description=?, max_participants=?, status=? 
        WHERE id=?
    ");
    $stmt->execute([$title, $day_of_week, $start_time, $end_time, $workout_type, $trainer, $description, $max_participants, $status, $id]);

    header('Location: manage_workout_schedule.php?success=1');
    exit();
}

if ($_POST['action'] ?? '' === 'delete_schedule') {
    $id = $_POST['id'];
    $stmt = $pdo->prepare("DELETE FROM workout_schedules WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: manage_workout_schedule.php?success=1');
    exit();
}

// Add max_participants column if it doesn't exist
try {
    // Check if column exists first
    $stmt = $pdo->query("SHOW COLUMNS FROM workout_schedules LIKE 'max_participants'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE workout_schedules ADD COLUMN max_participants INT DEFAULT NULL");
    }
} catch (PDOException $e) {
    // Column might already exist or other error
}

// Get all workout schedules
$stmt = $pdo->query("
    SELECT * FROM workout_schedules 
    ORDER BY 
        FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
        start_time ASC
");
$schedules = $stmt->fetchAll();

// Get statistics
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM workout_schedules");
$stats['total'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as active FROM workout_schedules WHERE status = 'active'");
$stats['active'] = $stmt->fetch()['active'];

$stmt = $pdo->query("SELECT COUNT(DISTINCT workout_type) as types FROM workout_schedules");
$stats['types'] = $stmt->fetch()['types'];

$stmt = $pdo->query("SELECT COUNT(DISTINCT trainer) as trainers FROM workout_schedules WHERE trainer IS NOT NULL AND trainer != ''");
$stats['trainers'] = $stmt->fetch()['trainers'];

// Get workout types for filter
$stmt = $pdo->query("SELECT DISTINCT workout_type FROM workout_schedules ORDER BY workout_type");
$workout_types = $stmt->fetchAll();

// Get trainers for filter
$stmt = $pdo->query("SELECT DISTINCT trainer FROM workout_schedules WHERE trainer IS NOT NULL AND trainer != '' ORDER BY trainer");
$trainers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Workout Schedule - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .main-content {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            margin: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .btn-custom {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
            color: white;
        }

        .schedule-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            border-left: 5px solid #3498db;
        }

        .schedule-card:hover {
            transform: translateY(-3px);
        }

        .schedule-card.inactive {
            opacity: 0.6;
            border-left-color: #95a5a6;
        }

        .stat-card {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .stat-card.success {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .stat-card.warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.3);
        }

        .stat-card.info {
            background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
            box-shadow: 0 5px 15px rgba(155, 89, 182, 0.3);
        }

        .day-badge {
            font-size: 0.8rem;
            padding: 0.3rem 0.6rem;
        }

        .time-badge {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
            border: 1px solid rgba(52, 152, 219, 0.3);
        }

        .workout-type-badge {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border: 1px solid rgba(46, 204, 113, 0.3);
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Manage Workout Schedule
                </h2>
                <div>
                    <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                        <i class="fas fa-plus me-2"></i>
                        Add Schedule
                    </button>
                    <a href="dashboard.php" class="btn btn-custom">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    Workout schedule operation completed successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                                <p class="mb-0">Total Schedules</p>
                            </div>
                            <i class="fas fa-calendar-alt fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card success">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-0"><?php echo $stats['active']; ?></h3>
                                <p class="mb-0">Active Schedules</p>
                            </div>
                            <i class="fas fa-play-circle fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card warning">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-0"><?php echo $stats['types']; ?></h3>
                                <p class="mb-0">Workout Types</p>
                            </div>
                            <i class="fas fa-dumbbell fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card info">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-0"><?php echo $stats['trainers']; ?></h3>
                                <p class="mb-0">Trainers</p>
                            </div>
                            <i class="fas fa-user-tie fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <select class="form-select" id="dayFilter">
                        <option value="">All Days</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                        <option value="Sunday">Sunday</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <select class="form-select" id="typeFilter">
                        <option value="">All Workout Types</option>
                        <?php foreach ($workout_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['workout_type']); ?>">
                                <?php echo htmlspecialchars($type['workout_type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <select class="form-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <!-- Workout Schedules -->
            <div class="row" id="scheduleContainer">
                <?php foreach ($schedules as $schedule): ?>
                    <div class="col-md-6 col-lg-4 schedule-item"
                        data-day="<?php echo $schedule['day_of_week']; ?>"
                        data-type="<?php echo $schedule['workout_type']; ?>"
                        data-status="<?php echo $schedule['status']; ?>">
                        <div class="schedule-card <?php echo $schedule['status'] !== 'active' ? 'inactive' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="mb-0"><?php echo htmlspecialchars($schedule['title']); ?></h5>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="#" onclick="editSchedule(<?php echo htmlspecialchars(json_encode($schedule)); ?>)">
                                                <i class="fas fa-edit me-2"></i>Edit
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="#" onclick="deleteSchedule(<?php echo $schedule['id']; ?>)">
                                                <i class="fas fa-trash me-2"></i>Delete
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="mb-3">
                                <span class="badge bg-primary day-badge me-2"><?php echo $schedule['day_of_week']; ?></span>
                                <span class="badge time-badge me-2">
                                    <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> -
                                    <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                                </span>
                                <span class="badge workout-type-badge"><?php echo htmlspecialchars($schedule['workout_type']); ?></span>
                            </div>

                            <?php if (isset($schedule['trainer']) && $schedule['trainer']): ?>
                                <div class="mb-2">
                                    <i class="fas fa-user-tie me-2 text-muted"></i>
                                    <strong>Trainer:</strong> <?php echo htmlspecialchars($schedule['trainer']); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($schedule['max_participants']) && $schedule['max_participants']): ?>
                                <div class="mb-2">
                                    <i class="fas fa-users me-2 text-muted"></i>
                                    <strong>Max Participants:</strong> <?php echo $schedule['max_participants']; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($schedule['description']) && $schedule['description']): ?>
                                <p class="text-muted mb-2"><?php echo htmlspecialchars($schedule['description']); ?></p>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-<?php echo $schedule['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($schedule['status']); ?>
                                </span>
                                <small class="text-muted">
                                    Created: <?php echo date('M d, Y', strtotime($schedule['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($schedules)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">No workout schedules found</h4>
                    <p class="text-muted">Create your first workout schedule to get started!</p>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                        <i class="fas fa-plus me-2"></i>Add First Schedule
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Workout Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_schedule">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Workout Title</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Day of Week</label>
                                <select name="day_of_week" class="form-select" required>
                                    <option value="">Select Day</option>
                                    <option value="Monday">Monday</option>
                                    <option value="Tuesday">Tuesday</option>
                                    <option value="Wednesday">Wednesday</option>
                                    <option value="Thursday">Thursday</option>
                                    <option value="Friday">Friday</option>
                                    <option value="Saturday">Saturday</option>
                                    <option value="Sunday">Sunday</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Time</label>
                                <input type="time" name="start_time" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Time</label>
                                <input type="time" name="end_time" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Workout Type</label>
                                <input type="text" name="workout_type" class="form-control"
                                    placeholder="e.g., Cardio, Strength, Yoga" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Trainer</label>
                                <input type="text" name="trainer" class="form-control"
                                    placeholder="Trainer name">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Max Participants</label>
                                <input type="number" name="max_participants" class="form-control"
                                    min="1" placeholder="Optional">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"
                                placeholder="Workout description..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Schedule Modal -->
    <div class="modal fade" id="editScheduleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Workout Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editScheduleForm">
                    <input type="hidden" name="action" value="update_schedule">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Workout Title</label>
                                <input type="text" name="title" id="edit_title" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Day of Week</label>
                                <select name="day_of_week" id="edit_day_of_week" class="form-select" required>
                                    <option value="">Select Day</option>
                                    <option value="Monday">Monday</option>
                                    <option value="Tuesday">Tuesday</option>
                                    <option value="Wednesday">Wednesday</option>
                                    <option value="Thursday">Thursday</option>
                                    <option value="Friday">Friday</option>
                                    <option value="Saturday">Saturday</option>
                                    <option value="Sunday">Sunday</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Time</label>
                                <input type="time" name="start_time" id="edit_start_time" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Time</label>
                                <input type="time" name="end_time" id="edit_end_time" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Workout Type</label>
                                <input type="text" name="workout_type" id="edit_workout_type" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Trainer</label>
                                <input type="text" name="trainer" id="edit_trainer" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Max Participants</label>
                                <input type="number" name="max_participants" id="edit_max_participants" class="form-control" min="1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" id="edit_status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this workout schedule? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete_schedule">
                        <input type="hidden" name="id" id="delete_id">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editSchedule(schedule) {
            document.getElementById('edit_id').value = schedule.id;
            document.getElementById('edit_title').value = schedule.title;
            document.getElementById('edit_day_of_week').value = schedule.day_of_week;
            document.getElementById('edit_start_time').value = schedule.start_time;
            document.getElementById('edit_end_time').value = schedule.end_time;
            document.getElementById('edit_workout_type').value = schedule.workout_type;
            document.getElementById('edit_trainer').value = schedule.trainer || '';
            document.getElementById('edit_max_participants').value = schedule.max_participants || '';
            document.getElementById('edit_status').value = schedule.status;
            document.getElementById('edit_description').value = schedule.description || '';

            new bootstrap.Modal(document.getElementById('editScheduleModal')).show();
        }

        function deleteSchedule(id) {
            document.getElementById('delete_id').value = id;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        // Filter functionality
        document.getElementById('dayFilter').addEventListener('change', filterSchedules);
        document.getElementById('typeFilter').addEventListener('change', filterSchedules);
        document.getElementById('statusFilter').addEventListener('change', filterSchedules);

        function filterSchedules() {
            const dayFilter = document.getElementById('dayFilter').value;
            const typeFilter = document.getElementById('typeFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;

            const scheduleItems = document.querySelectorAll('.schedule-item');

            scheduleItems.forEach(item => {
                const day = item.getAttribute('data-day');
                const type = item.getAttribute('data-type');
                const status = item.getAttribute('data-status');

                let show = true;

                if (dayFilter && day !== dayFilter) show = false;
                if (typeFilter && type !== typeFilter) show = false;
                if (statusFilter && status !== statusFilter) show = false;

                item.style.display = show ? 'block' : 'none';
            });
        }
    </script>
</body>

</html>