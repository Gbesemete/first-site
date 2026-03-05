<?php
require_once 'config/database.php';
require_once 'includes/session.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

include 'includes/header.php';

if(isJobSeeker()) {
    // Job seeker viewing their applications
    $stmt = $pdo->prepare("SELECT a.*, j.title, j.company, j.location, u.company_name 
                           FROM applications a 
                           JOIN jobs j ON a.job_id = j.id 
                           JOIN users u ON j.employer_id = u.id 
                           WHERE a.user_id = ? 
                           ORDER BY a.applied_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $applications = $stmt->fetchAll();
    ?>
    
    <div class="row">
        <div class="col-12">
            <h2>My Applications</h2>
            
            <?php if(empty($applications)): ?>
                <div class="alert alert-info">
                    You haven't applied for any jobs yet. 
                    <a href="jobs.php">Browse jobs</a> to get started!
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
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
                                    <td><?php echo htmlspecialchars($app['title']); ?></td>
                                    <td><?php echo htmlspecialchars($app['company_name']); ?></td>
                                    <td><?php echo htmlspecialchars($app['location']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                                    <td>
                                        <?php
                                        $status_class = [
                                            'pending' => 'warning',
                                            'reviewed' => 'info',
                                            'accepted' => 'success',
                                            'rejected' => 'danger'
                                        ];
                                        $status = $app['status'];
                                        ?>
                                        <span class="badge bg-<?php echo $status_class[$status] ?? 'secondary'; ?>">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="job-details.php?id=<?php echo $app['job_id']; ?>" class="btn btn-sm btn-primary">
                                            View Job
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
<?php } elseif(isEmployer()) {
    // Employer viewing applications for their jobs
    $job_id = isset($_GET['job_id']) ? $_GET['job_id'] : null;
    
    if($job_id) {
        // View applications for specific job
        $stmt = $pdo->prepare("SELECT a.*, u.full_name, u.email, u.headline 
                               FROM applications a 
                               JOIN users u ON a.user_id = u.id 
                               WHERE a.job_id = ? 
                               ORDER BY a.applied_at DESC");
        $stmt->execute([$job_id]);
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
                <h2>Applications for: <?php echo htmlspecialchars($job['title']); ?></h2>
                <a href="applications.php" class="btn btn-secondary mb-3">← Back to all jobs</a>
                
                <?php if(empty($applications)): ?>
                    <div class="alert alert-info">
                        No applications received for this job yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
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
                                        <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($app['email']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                                        <td>
                                            <select class="form-select form-select-sm status-select" 
                                                    data-application-id="<?php echo $app['id']; ?>">
                                                <option value="pending" <?php echo $app['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="reviewed" <?php echo $app['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                                <option value="accepted" <?php echo $app['status'] == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                                <option value="rejected" <?php echo $app['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary view-application" 
                                                    data-application-id="<?php echo $app['id']; ?>"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#applicationModal">
                                                View Details
                                            </button>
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
        $stmt = $pdo->prepare("SELECT j.*, 
                               (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as application_count 
                               FROM jobs j 
                               WHERE j.employer_id = ? 
                               ORDER BY j.created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $jobs = $stmt->fetchAll();
        ?>
        
        <div class="row">
            <div class="col-12">
                <h2>My Job Postings</h2>
                
                <?php if(empty($jobs)): ?>
                    <div class="alert alert-info">
                        You haven't posted any jobs yet. 
                        <a href="post-job.php">Post a job</a> to get started!
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Job Title</th>
                                    <th>Posted Date</th>
                                    <th>Status</th>
                                    <th>Applications</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($jobs as $job): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($job['title']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($job['created_at'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $job['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($job['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo $job['application_count']; ?> applications
                                            </span>
                                        </td>
                                        <td>
                                            <a href="applications.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm btn-primary">
                                                View Applications
                                            </a>
                                            <a href="job-details.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-secondary">
                                                View Job
                                            </a>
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
<div class="modal fade" id="applicationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Application Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="applicationDetails">
                Loading...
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
                // Show success message
                alert('Status updated successfully!');
            }
        });
    });
});

// View application details
document.querySelectorAll('.view-application').forEach(button => {
    button.addEventListener('click', function() {
        const applicationId = this.dataset.applicationId;
        
        fetch('get-application-details.php?id=' + applicationId)
        .then(response => response.text())
        .then(html => {
            document.getElementById('applicationDetails').innerHTML = html;
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>