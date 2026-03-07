<?php
require_once 'config/database.php';
require_once 'includes/session.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

include 'includes/header.php';

// Display any session messages
if(isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php 
        echo $_SESSION['error'];
        unset($_SESSION['error']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php 
        echo $_SESSION['success'];
        unset($_SESSION['success']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php
if(isJobSeeker()) {
    // JOB SEEKER SECTION - View their applications
    $stmt = $pdo->prepare("
        SELECT a.*, 
               j.id as job_id, 
               j.title as job_title, 
               j.location as job_location,
               j.job_type,
               j.salary_min,
               j.salary_max,
               u.company_name,
               u.full_name as employer_name
        FROM applications a 
        JOIN jobs j ON a.job_id = j.id 
        JOIN users u ON j.employer_id = u.id 
        WHERE a.user_id = ? 
        ORDER BY a.applied_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $applications = $stmt->fetchAll();
    ?>
    
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-file-alt text-primary"></i> My Applications</h2>
                <a href="jobs.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Browse More Jobs
                </a>
            </div>
            
            <?php if(empty($applications)): ?>
                <div class="alert alert-info text-center py-5">
                    <i class="fas fa-inbox fa-4x mb-3 text-muted"></i>
                    <h4>No Applications Yet</h4>
                    <p class="mb-3">You haven't applied for any jobs yet. Start exploring opportunities!</p>
                    <a href="jobs.php" class="btn btn-primary">
                        <i class="fas fa-search"></i> Browse Jobs
                    </a>
                </div>
            <?php else: ?>
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Applications</h6>
                                        <h2 class="mb-0"><?php echo count($applications); ?></h2>
                                    </div>
                                    <i class="fas fa-file-alt fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Pending</h6>
                                        <h2 class="mb-0">
                                            <?php 
                                            echo count(array_filter($applications, function($app) {
                                                return ($app['status'] ?? '') == 'pending';
                                            }));
                                            ?>
                                        </h2>
                                    </div>
                                    <i class="fas fa-clock fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Reviewed</h6>
                                        <h2 class="mb-0">
                                            <?php 
                                            echo count(array_filter($applications, function($app) {
                                                return ($app['status'] ?? '') == 'reviewed';
                                            }));
                                            ?>
                                        </h2>
                                    </div>
                                    <i class="fas fa-eye fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Accepted</h6>
                                        <h2 class="mb-0">
                                            <?php 
                                            echo count(array_filter($applications, function($app) {
                                                return ($app['status'] ?? '') == 'accepted';
                                            }));
                                            ?>
                                        </h2>
                                    </div>
                                    <i class="fas fa-check-circle fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Applications Table -->
                <div class="card">
                    <div class="card-header bg-white">
                        <ul class="nav nav-tabs card-header-tabs">
                            <li class="nav-item">
                                <a class="nav-link active" data-bs-toggle="tab" href="#all">All Applications</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#pending">Pending</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#reviewed">Reviewed</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#accepted">Accepted</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#rejected">Rejected</a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content">
                            <div class="tab-pane active" id="all">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Job Title</th>
                                                <th>Company</th>
                                                <th>Location</th>
                                                <th>Applied Date</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($applications as $app): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($app['job_title'] ?? 'N/A'); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock"></i> <?php echo ucfirst($app['job_type'] ?? 'N/A'); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($app['company_name'] ?? $app['employer_name'] ?? 'N/A'); ?></strong>
                                                    </td>
                                                    <td>
                                                        <i class="fas fa-map-marker-alt text-muted"></i>
                                                        <?php echo htmlspecialchars($app['job_location'] ?? 'Not specified'); ?>
                                                    </td>
                                                    <td>
                                                        <i class="far fa-calendar-alt text-muted"></i>
                                                        <?php echo date('M d, Y', strtotime($app['applied_at'])); ?>
                                                        <br>
                                                        <small class="text-muted"><?php echo date('h:i A', strtotime($app['applied_at'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status = $app['status'] ?? 'pending';
                                                        $status_colors = [
                                                            'pending' => 'warning',
                                                            'reviewed' => 'info',
                                                            'accepted' => 'success',
                                                            'rejected' => 'danger'
                                                        ];
                                                        $status_icons = [
                                                            'pending' => 'fa-clock',
                                                            'reviewed' => 'fa-eye',
                                                            'accepted' => 'fa-check-circle',
                                                            'rejected' => 'fa-times-circle'
                                                        ];
                                                        $color = $status_colors[$status] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $color; ?> p-2">
                                                            <i class="fas <?php echo $status_icons[$status] ?? 'fa-question-circle'; ?> me-1"></i>
                                                            <?php echo ucfirst($status); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <a href="job-details.php?id=<?php echo $app['job_id']; ?>" 
                                                               class="btn btn-outline-primary" 
                                                               title="View Job Details"
                                                               target="_blank">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <?php if(!empty($app['resume'])): ?>
                                                                <a href="<?php echo htmlspecialchars($app['resume']); ?>" 
                                                                   class="btn btn-outline-success" 
                                                                   target="_blank"
                                                                   title="Download Resume">
                                                                    <i class="fas fa-download"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                            <button type="button" 
                                                                    class="btn btn-outline-info view-application" 
                                                                    data-application-id="<?php echo $app['id']; ?>"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#applicationModal"
                                                                    title="View Application Details">
                                                                <i class="fas fa-info-circle"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Other tabs (pending, reviewed, etc.) would go here -->
                            <?php
                            $statuses = ['pending', 'reviewed', 'accepted', 'rejected'];
                            foreach($statuses as $status_filter):
                            ?>
                            <div class="tab-pane" id="<?php echo $status_filter; ?>">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Job Title</th>
                                                <th>Company</th>
                                                <th>Location</th>
                                                <th>Applied Date</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $filtered_apps = array_filter($applications, function($app) use ($status_filter) {
                                                return ($app['status'] ?? '') == $status_filter;
                                            });
                                            
                                            foreach($filtered_apps as $app): 
                                            ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($app['job_title'] ?? 'N/A'); ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($app['company_name'] ?? $app['employer_name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($app['job_location'] ?? 'Not specified'); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $status_colors[$status_filter]; ?> p-2">
                                                            <?php echo ucfirst($status_filter); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="job-details.php?id=<?php echo $app['job_id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            View Job
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            
                                            <?php if(empty($filtered_apps)): ?>
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-4">
                                                        No <?php echo $status_filter; ?> applications found.
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
<?php } elseif(isEmployer()) {
    // EMPLOYER SECTION - View applications for their jobs
    $job_id = isset($_GET['job_id']) ? $_GET['job_id'] : null;
    
    if($job_id) {
        // View applications for specific job
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   u.id as user_id,
                   u.full_name, 
                   u.email, 
                   u.headline,
                   u.location as user_location,
                   u.about,
                   u.profile_pic,
                   j.title as job_title
            FROM applications a 
            JOIN users u ON a.user_id = u.id 
            JOIN jobs j ON a.job_id = j.id 
            WHERE a.job_id = ? AND j.employer_id = ?
            ORDER BY a.applied_at DESC
        ");
        $stmt->execute([$job_id, $_SESSION['user_id']]);
        $applications = $stmt->fetchAll();
        
        // Get job details
        $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ? AND employer_id = ?");
        $stmt->execute([$job_id, $_SESSION['user_id']]);
        $job = $stmt->fetch();
        
        if(!$job) {
            $_SESSION['error'] = "Job not found or you don't have permission to view it.";
            redirect('applications.php');
        }
        ?>
        
        <div class="row">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="applications.php">All Jobs</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($job['title']); ?></li>
                    </ol>
                </nav>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2><i class="fas fa-users text-primary"></i> Applications for: <?php echo htmlspecialchars($job['title']); ?></h2>
                    <a href="applications.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to all jobs
                    </a>
                </div>
                
                <?php if(empty($applications)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No applications received for this job yet.
                    </div>
                <?php else: ?>
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <h6>Total Applications</h6>
                                    <h3><?php echo count($applications); ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <h6>Pending Review</h6>
                                    <h3>
                                        <?php 
                                        echo count(array_filter($applications, function($app) {
                                            return ($app['status'] ?? '') == 'pending';
                                        }));
                                        ?>
                                    </h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <h6>Accepted</h6>
                                    <h3>
                                        <?php 
                                        echo count(array_filter($applications, function($app) {
                                            return ($app['status'] ?? '') == 'accepted';
                                        }));
                                        ?>
                                    </h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <h6>Review Rate</h6>
                                    <h3>
                                        <?php 
                                        $reviewed = count(array_filter($applications, function($app) {
                                            return ($app['status'] ?? '') != 'pending';
                                        }));
                                        $total = count($applications);
                                        echo $total > 0 ? round(($reviewed/$total)*100) . '%' : '0%';
                                        ?>
                                    </h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>Applicant</th>
                                    <th>Email</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($applications as $app): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo $app['profile_pic'] ?: 'https://via.placeholder.com/40'; ?>" 
                                                     class="rounded-circle me-2" width="40" height="40" alt="Profile">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($app['full_name'] ?? 'N/A'); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($app['headline'] ?? 'No headline'); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <i class="fas fa-envelope text-muted"></i>
                                            <a href="mailto:<?php echo htmlspecialchars($app['email'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($app['email'] ?? 'N/A'); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <i class="far fa-calendar-alt text-muted"></i>
                                            <?php echo date('M d, Y', strtotime($app['applied_at'])); ?>
                                            <br>
                                            <small class="text-muted"><?php echo date('h:i A', strtotime($app['applied_at'])); ?></small>
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm status-select" 
                                                    data-application-id="<?php echo $app['id']; ?>"
                                                    style="width: auto; min-width: 120px;">
                                                <option value="pending" <?php echo ($app['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="reviewed" <?php echo ($app['status'] ?? '') == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                                <option value="accepted" <?php echo ($app['status'] ?? '') == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                                <option value="rejected" <?php echo ($app['status'] ?? '') == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button class="btn btn-primary view-application" 
                                                        data-application-id="<?php echo $app['id']; ?>"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#applicationModal">
                                                    <i class="fas fa-eye"></i> Details
                                                </button>
                                                <?php if(!empty($app['resume'])): ?>
                                                    <a href="<?php echo htmlspecialchars($app['resume']); ?>" 
                                                       class="btn btn-success" 
                                                       target="_blank">
                                                        <i class="fas fa-file-pdf"></i> Resume
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    <?php } else {
        // Show all jobs with application counts
        $stmt = $pdo->prepare("
            SELECT j.*, 
                   (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as application_count,
                   (SELECT COUNT(*) FROM applications WHERE job_id = j.id AND status = 'pending') as pending_count
            FROM jobs j 
            WHERE j.employer_id = ? 
            ORDER BY j.created_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $jobs = $stmt->fetchAll();
        ?>
        
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2><i class="fas fa-briefcase text-primary"></i> My Job Postings</h2>
                    <a href="post-job.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Post New Job
                    </a>
                </div>
                
                <?php if(empty($jobs)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        You haven't posted any jobs yet. 
                        <a href="post-job.php" class="alert-link">Post a job</a> to get started!
                    </div>
                <?php else: ?>
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <h5>Total Jobs Posted</h5>
                                    <h2><?php echo count($jobs); ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <h5>Active Jobs</h5>
                                    <h2>
                                        <?php 
                                        echo count(array_filter($jobs, function($j) {
                                            return ($j['status'] ?? '') == 'active';
                                        }));
                                        ?>
                                    </h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <h5>Total Applications</h5>
                                    <h2>
                                        <?php 
                                        echo array_sum(array_column($jobs, 'application_count'));
                                        ?>
                                    </h2>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>Job Title</th>
                                    <th>Posted Date</th>
                                    <th>Status</th>
                                    <th>Applications</th>
                                    <th>Pending</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($jobs as $job): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($job['title']); ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location'] ?? 'Not specified'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <i class="far fa-calendar-alt text-muted"></i>
                                            <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                                        </td>
                                        <td>
                                            <?php if($job['status'] == 'active'): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check-circle"></i> Active
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-times-circle"></i> Closed
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info fs-6">
                                                <i class="fas fa-users"></i> 
                                                <?php echo $job['application_count'] ?? 0; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning fs-6">
                                                <i class="fas fa-clock"></i> 
                                                <?php echo $job['pending_count'] ?? 0; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="applications.php?job_id=<?php echo $job['id']; ?>" 
                                                   class="btn btn-primary"
                                                   title="View Applications">
                                                    <i class="fas fa-eye"></i> View Apps
                                                </a>
                                                <a href="job-details.php?id=<?php echo $job['id']; ?>" 
                                                   class="btn btn-info"
                                                   title="View Job">
                                                    <i class="fas fa-briefcase"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    <?php } ?>
    
<?php } ?>

<!-- Application Details Modal -->
<div class="modal fade" id="applicationModal" tabindex="-1" aria-labelledby="applicationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="applicationModalLabel">Application Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="applicationDetails">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading application details...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Update application status
document.querySelectorAll('.status-select').forEach(select => {
    select.addEventListener('change', function() {
        const applicationId = this.dataset.applicationId;
        const newStatus = this.value;
        
        if(!confirm('Are you sure you want to change the application status?')) {
            return;
        }
        
        fetch('update-application-status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                application_id: applicationId,
                status: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Status updated successfully!');
                location.reload(); // Reload to show updated status
            } else {
                alert('Error updating status: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating status');
        });
    });
});

// View application details
document.querySelectorAll('.view-application').forEach(button => {
    button.addEventListener('click', function() {
        const applicationId = this.dataset.applicationId;
        const modalBody = document.getElementById('applicationDetails');
        
        modalBody.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading application details...</p>
            </div>
        `;
        
        fetch('get-application-details.php?id=' + applicationId)
        .then(response => {
            if(!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.text();
        })
        .then(html => {
            modalBody.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            modalBody.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    Error loading application details. Please try again.
                </div>
            `;
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
