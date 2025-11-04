<?php
require_once '../config/database.php';
session_start();

$pdo = getDBConnection();

// Get all active workout schedules
$stmt = $pdo->query("
    SELECT * FROM workout_schedules 
    WHERE status = 'active'
    ORDER BY 
        FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
        start_time ASC
");
$schedules = $stmt->fetchAll();

// Group schedules by day
$schedules_by_day = [];
foreach ($schedules as $schedule) {
    $schedules_by_day[$schedule['day_of_week']][] = $schedule;
}

// Get workout types for filter
$stmt = $pdo->query("SELECT DISTINCT workout_type FROM workout_schedules WHERE status = 'active' ORDER BY workout_type");
$workout_types = $stmt->fetchAll();

// Get trainers for filter
$stmt = $pdo->query("SELECT DISTINCT trainer FROM workout_schedules WHERE status = 'active' AND trainer IS NOT NULL AND trainer != '' ORDER BY trainer");
$trainers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workout Schedule - Gym Management</title>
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
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .navbar-custom {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            margin: 20px;
            padding: 10px 20px;
        }
        .navbar-brand, .nav-link {
            color: white !important;
            font-weight: 600;
        }
        .nav-link:hover {
            color: #3498db !important;
        }
        .day-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .day-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .workout-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
            transition: all 0.3s ease;
        }
        .workout-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .time-badge {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
            border: 1px solid rgba(52, 152, 219, 0.3);
            padding: 0.3rem 0.6rem;
            border-radius: 15px;
            font-size: 0.85rem;
        }
        .workout-type-badge {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border: 1px solid rgba(46, 204, 113, 0.3);
            padding: 0.3rem 0.6rem;
            border-radius: 15px;
            font-size: 0.85rem;
        }
        .trainer-badge {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
            border: 1px solid rgba(155, 89, 182, 0.3);
            padding: 0.3rem 0.6rem;
            border-radius: 15px;
            font-size: 0.85rem;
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
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-calendar-alt me-2"></i>
                Workout Schedule
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="workout_schedule.php">Schedule</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="../member/dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="payment_methods.php">Payment Methods</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex">
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="navbar-text me-3">
                        Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-sign-out-alt me-1"></i>
                        Logout
                    </a>
                    <?php else: ?>
                    <a href="login.php" class="btn btn-outline-light btn-sm me-2">
                        <i class="fas fa-sign-in-alt me-1"></i>
                        Login
                    </a>
                    <a href="register.php" class="btn btn-light btn-sm">
                        <i class="fas fa-user-plus me-1"></i>
                        Register
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="text-center mb-5">
            <h2 class="display-4 fw-bold text-dark mb-3">
                <i class="fas fa-calendar-alt me-3"></i>
                Weekly Workout Schedule
            </h2>
            <p class="lead text-muted">Join our expert-led workout sessions throughout the week</p>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <h5 class="mb-3">
                <i class="fas fa-filter me-2"></i>
                Filter Workouts
            </h5>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Workout Type</label>
                    <select class="form-select" id="typeFilter">
                        <option value="">All Types</option>
                        <?php foreach ($workout_types as $type): ?>
                        <option value="<?php echo htmlspecialchars($type['workout_type']); ?>">
                            <?php echo htmlspecialchars($type['workout_type']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Trainer</label>
                    <select class="form-select" id="trainerFilter">
                        <option value="">All Trainers</option>
                        <?php foreach ($trainers as $trainer): ?>
                        <option value="<?php echo htmlspecialchars($trainer['trainer']); ?>">
                            <?php echo htmlspecialchars($trainer['trainer']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Time of Day</label>
                    <select class="form-select" id="timeFilter">
                        <option value="">All Times</option>
                        <option value="morning">Morning (6 AM - 12 PM)</option>
                        <option value="afternoon">Afternoon (12 PM - 6 PM)</option>
                        <option value="evening">Evening (6 PM - 10 PM)</option>
                    </select>
                </div>
            </div>
            <div class="text-center">
                <button class="btn btn-outline-secondary" onclick="clearFilters()">
                    <i class="fas fa-times me-2"></i>Clear Filters
                </button>
            </div>
        </div>

        <!-- Weekly Schedule -->
        <?php 
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        foreach ($days as $day): 
        ?>
        <div class="day-section" id="day-<?php echo strtolower($day); ?>">
            <div class="day-header">
                <h3 class="mb-0">
                    <i class="fas fa-calendar-day me-2"></i>
                    <?php echo $day; ?>
                </h3>
            </div>
            
            <?php if (isset($schedules_by_day[$day]) && !empty($schedules_by_day[$day])): ?>
            <div class="row">
                <?php foreach ($schedules_by_day[$day] as $schedule): ?>
                <div class="col-md-6 workout-item" 
                     data-type="<?php echo htmlspecialchars($schedule['workout_type']); ?>"
                     data-trainer="<?php echo htmlspecialchars($schedule['trainer'] ?? ''); ?>"
                     data-start-time="<?php echo $schedule['start_time']; ?>">
                    <div class="workout-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="mb-0"><?php echo htmlspecialchars($schedule['title']); ?></h5>
                            <span class="time-badge">
                                <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                            </span>
                        </div>
                        
                        <div class="mb-3">
                            <span class="workout-type-badge me-2">
                                <i class="fas fa-dumbbell me-1"></i>
                                <?php echo htmlspecialchars($schedule['workout_type']); ?>
                            </span>
                            <?php if (isset($schedule['trainer']) && $schedule['trainer']): ?>
                            <span class="trainer-badge">
                                <i class="fas fa-user-tie me-1"></i>
                                <?php echo htmlspecialchars($schedule['trainer']); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (isset($schedule['description']) && $schedule['description']): ?>
                        <p class="text-muted mb-3"><?php echo htmlspecialchars($schedule['description']); ?></p>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <?php if (isset($schedule['max_participants']) && $schedule['max_participants']): ?>
                            <small class="text-muted">
                                <i class="fas fa-users me-1"></i>
                                Max: <?php echo $schedule['max_participants']; ?> participants
                            </small>
                            <?php else: ?>
                            <small class="text-muted">
                                <i class="fas fa-infinity me-1"></i>
                                Unlimited participants
                            </small>
                            <?php endif; ?>
                            
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <button class="btn btn-sm btn-outline-primary" onclick="showInterestModal('<?php echo htmlspecialchars($schedule['title']); ?>', '<?php echo $day; ?>', '<?php echo date('g:i A', strtotime($schedule['start_time'])); ?>')">
                                <i class="fas fa-heart me-1"></i>
                                Interested
                            </button>
                            <?php else: ?>
                            <a href="login.php" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-sign-in-alt me-1"></i>
                                Login to Join
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No workouts scheduled for <?php echo $day; ?></h5>
                <p class="text-muted">Check back later for updates!</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <!-- Call to Action -->
        <div class="text-center mt-5 p-4 bg-light rounded-3">
            <h4 class="mb-3">Ready to Start Your Fitness Journey?</h4>
            <p class="text-muted mb-4">Join our gym and get access to all these amazing workout sessions!</p>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="index.php" class="btn btn-custom">
                    <i class="fas fa-eye me-2"></i>
                    View Packages
                </a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn btn-success">
                    <i class="fas fa-user-plus me-2"></i>
                    Join Now
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Interest Modal -->
    <div class="modal fade" id="interestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-heart me-2"></i>
                        Show Interest
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Great choice!</strong> You've shown interest in <span id="workout-name"></span> on <span id="workout-day"></span> at <span id="workout-time"></span>.
                    </div>
                    <p>This feature is coming soon! In the future, you'll be able to:</p>
                    <ul>
                        <li>Reserve your spot in workout sessions</li>
                        <li>Get notifications about schedule changes</li>
                        <li>Track your workout attendance</li>
                        <li>Connect with other participants</li>
                    </ul>
                    <p class="text-muted">For now, just show up at the scheduled time and our trainers will welcome you!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="index.php" class="btn btn-primary">View Packages</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showInterestModal(workoutName, day, time) {
            document.getElementById('workout-name').textContent = workoutName;
            document.getElementById('workout-day').textContent = day;
            document.getElementById('workout-time').textContent = time;
            new bootstrap.Modal(document.getElementById('interestModal')).show();
        }

        // Filter functionality
        document.getElementById('typeFilter').addEventListener('change', filterWorkouts);
        document.getElementById('trainerFilter').addEventListener('change', filterWorkouts);
        document.getElementById('timeFilter').addEventListener('change', filterWorkouts);

        function filterWorkouts() {
            const typeFilter = document.getElementById('typeFilter').value;
            const trainerFilter = document.getElementById('trainerFilter').value;
            const timeFilter = document.getElementById('timeFilter').value;
            
            const workoutItems = document.querySelectorAll('.workout-item');
            const daySections = document.querySelectorAll('.day-section');
            
            workoutItems.forEach(item => {
                const type = item.getAttribute('data-type');
                const trainer = item.getAttribute('data-trainer');
                const startTime = item.getAttribute('data-start-time');
                
                let show = true;
                
                if (typeFilter && type !== typeFilter) show = false;
                if (trainerFilter && trainer !== trainerFilter) show = false;
                
                if (timeFilter) {
                    const hour = parseInt(startTime.split(':')[0]);
                    if (timeFilter === 'morning' && (hour < 6 || hour >= 12)) show = false;
                    if (timeFilter === 'afternoon' && (hour < 12 || hour >= 18)) show = false;
                    if (timeFilter === 'evening' && (hour < 18 || hour >= 22)) show = false;
                }
                
                item.style.display = show ? 'block' : 'none';
            });
            
            // Hide day sections with no visible workouts
            daySections.forEach(section => {
                const visibleWorkouts = section.querySelectorAll('.workout-item[style="display: block"], .workout-item:not([style*="display: none"])');
                const hasWorkouts = section.querySelectorAll('.workout-item').length > 0;
                
                if (hasWorkouts && visibleWorkouts.length === 0) {
                    section.style.display = 'none';
                } else {
                    section.style.display = 'block';
                }
            });
        }

        function clearFilters() {
            document.getElementById('typeFilter').value = '';
            document.getElementById('trainerFilter').value = '';
            document.getElementById('timeFilter').value = '';
            
            document.querySelectorAll('.workout-item').forEach(item => {
                item.style.display = 'block';
            });
            
            document.querySelectorAll('.day-section').forEach(section => {
                section.style.display = 'block';
            });
        }
    </script>
</body>
</html>