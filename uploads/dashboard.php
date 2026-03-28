<?php
require_once '../includes/header.php';

// Check if user is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header("Location: ../login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Total users
$query = "SELECT COUNT(*) as total FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total employers
$query = "SELECT COUNT(*) as total FROM users WHERE role = 'employer'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_employers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total applicants
$query = "SELECT COUNT(*) as total FROM users WHERE role = 'applicant'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_applicants'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total jobs
$query = "SELECT COUNT(*) as total FROM jobs";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_jobs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Pending jobs
$query = "SELECT COUNT(*) as total FROM jobs WHERE status = 'pending'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['pending_jobs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total applications
$query = "SELECT COUNT(*) as total FROM applications";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_applications'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Recent users
$query = "SELECT * FROM users ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent jobs
$query = "SELECT j.*, u.full_name as employer_name FROM jobs j 
          JOIN users u ON j.employer_id = u.id 
          ORDER BY j.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container mt-4">
    <h2>Admin Dashboard</h2>
    <p class="text-muted">Welcome back, <?php echo $_SESSION['full_name']; ?>!</p>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <i class="fas fa-users fa-3x mb-2"></i>
                <h3><?php echo $stats['total_users']; ?></h3>
                <p class="mb-0">Total Users</p>
                <small><?php echo $stats['total_employers']; ?> Employers | <?php echo $stats['total_applicants']; ?> Applicants</small>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <i class="fas fa-briefcase fa-3x mb-2"></i>
                <h3><?php echo $stats['total_jobs']; ?></h3>
                <p class="mb-0">Total Jobs</p>
                <small><?php echo $stats['pending_jobs']; ?> Pending Approval</small>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <i class="fas fa-file-alt fa-3x mb-2"></i>
                <h3><?php echo $stats['total_applications']; ?></h3>
                <p class="mb-0">Total Applications</p>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <i class="fas fa-chart-line fa-3x mb-2"></i>
                <h3><?php echo round(($stats['total_applications'] / max($stats['total_jobs'], 1)), 1); ?></h3>
                <p class="mb-0">Avg. Applications/Job</p>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Recent Users</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : ($user['role'] == 'employer' ? 'info' : 'success'); ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <a href="manage_users.php" class="btn btn-primary btn-sm">View All Users</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Recent Jobs</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Employer</th>
                                    <th>Status</th>
                                    <th>Posted</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_jobs as $job): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($job['title']); ?></td>
                                        <td><?php echo htmlspecialchars($job['employer_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $job['status'] == 'open' ? 'success' : ($job['status'] == 'closed' ? 'danger' : 'warning'); ?>">
                                                <?php echo ucfirst($job['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($job['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <a href="manage_jobs.php" class="btn btn-primary btn-sm">View All Jobs</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <a href="manage_users.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-user-plus"></i> Add New User
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="manage_categories.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-tags"></i> Manage Categories
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="reports.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-chart-bar"></i> View Reports
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="settings.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-cog"></i> System Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>