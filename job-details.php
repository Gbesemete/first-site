<?php
require_once 'config/database.php';
require_once 'includes/session.php';

// Check if job ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('jobs.php');
}

$job_id = $_GET['id'];

// Get job details with employer information
$stmt = $pdo->prepare("SELECT j.*, u.full_name as employer_name, u.company_name, u.email as employer_email 
                       FROM jobs j 
                       JOIN users u ON j.employer_id = u.id 
                       WHERE j.id = ?");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

// If job doesn't exist, redirect to jobs page
if(!$job) {
    $_SESSION['error'] = "Job not found!";
    redirect('jobs.php');
}

// Check if user has already applied (if logged in)
$has_applied = false;
if(isLoggedIn() && isJobSeeker()) {
    $stmt = $pdo->prepare("SELECT * FROM applications WHERE job_id = ? AND user_id = ?");
    $stmt->execute([$job_id, $_SESSION['user_id']]);
    $has_applied = $stmt->rowCount() > 0;
}

// Handle job application
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply'])) {
    if(!isLoggedIn()) {
        $_SESSION['error'] = "Please login to apply for this job";
        redirect('login.php');
    }
    
    if(!isJobSeeker()) {
        $_SESSION['error'] = "Only job seekers can apply for jobs";
        redirect('job-details.php?id=' . $job_id);
    }
    
    $cover_letter = $_POST['cover_letter'] ?? '';
    
    // Handle resume upload
    $resume_path = null;
    if(isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
        $allowed = ['pdf', 'doc', 'docx'];
        $filename = $_FILES['resume']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($ext, $allowed)) {
            $upload_dir = 'uploads/resumes/';
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = $upload_dir . $new_filename;
            
            if(move_uploaded_file($_FILES['resume']['tmp_name'], $upload_path)) {
                $resume_path = $upload_path;
            }
        }
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO applications (job_id, user_id, cover_letter, resume) VALUES (?, ?, ?, ?)");
        if($stmt->execute([$job_id, $_SESSION['user_id'], $cover_letter, $resume_path])) {
            $_SESSION['success'] = "Application submitted successfully!";
            redirect('job-details.php?id=' . $job_id);
        }
    } catch(PDOException $e) {
        if($e->errorInfo[1] == 1062) { // Duplicate entry error
            $_SESSION['error'] = "You have already applied for this job!";
        } else {
            $_SESSION['error'] = "Error submitting application: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<?php if(isset($_SESSION['error'])): ?>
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

<div class="row">
    <div class="col-md-8">
        <!-- Main Job Details -->
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="card-title"><?php echo htmlspecialchars($job['title']); ?></h2>
                <h5 class="text-primary"><?php echo htmlspecialchars($job['company_name'] ?: $job['employer_name']); ?></h5>
                
                <div class="row mt-4">
                    <div class="col-md-6">
                        <p><strong><i class="fas fa-map-marker-alt"></i> Location:</strong> 
                            <?php echo htmlspecialchars($job['location'] ?: 'Not specified'); ?>
                        </p>
                        <p><strong><i class="fas fa-clock"></i> Job Type:</strong> 
                            <?php echo ucfirst($job['job_type']); ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <?php if($job['salary_min'] && $job['salary_max']): ?>
                            <p><strong><i class="fas fa-money-bill-wave"></i> Salary Range:</strong> 
                                $<?php echo number_format($job['salary_min']); ?> - $<?php echo number_format($job['salary_max']); ?>
                            </p>
                        <?php endif; ?>
                        <p><strong><i class="fas fa-calendar"></i> Posted:</strong> 
                            <?php echo date('F j, Y', strtotime($job['created_at'])); ?>
                        </p>
                    </div>
                </div>

                <hr>

                <h4>Job Description</h4>
                <p class="mt-3"><?php echo nl2br(htmlspecialchars($job['description'])); ?></p>

                <h4 class="mt-4">Requirements</h4>
                <p class="mt-3"><?php echo nl2br(htmlspecialchars($job['requirements'])); ?></p>

                <?php if($job['status'] == 'closed'): ?>
                    <div class="alert alert-warning mt-4">
                        <i class="fas fa-exclamation-triangle"></i> This job posting is now closed.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Company Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>About the Company</h5>
            </div>
            <div class="card-body">
                <h6><?php echo htmlspecialchars($job['company_name'] ?: $job['employer_name']); ?></h6>
                <?php if($job['employer_email']): ?>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($job['employer_email']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Application Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Apply for this Job</h5>
            </div>
            <div class="card-body">
                <?php if($job['status'] == 'closed'): ?>
                    <div class="alert alert-warning">
                        This position is no longer accepting applications.
                    </div>
                <?php elseif(!isLoggedIn()): ?>
                    <p>Please <a href="login.php">login</a> or <a href="register.php">register</a> to apply for this job.</p>
                    <a href="login.php" class="btn btn-primary w-100">Login to Apply</a>
                <?php elseif(isEmployer()): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Employers cannot apply for jobs.
                    </div>
                <?php elseif($has_applied): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> You have already applied for this job!
                    </div>
                    <a href="applications.php" class="btn btn-primary w-100">View My Applications</a>
                <?php else: ?>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="cover_letter" class="form-label">Cover Letter (Optional)</label>
                            <textarea class="form-control" id="cover_letter" name="cover_letter" rows="4" placeholder="Tell us why you're interested in this position..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="resume" class="form-label">Resume (PDF, DOC, DOCX)</label>
                            <input type="file" class="form-control" id="resume" name="resume" accept=".pdf,.doc,.docx">
                            <small class="text-muted">Max file size: 5MB</small>
                        </div>
                        
                        <button type="submit" name="apply" class="btn btn-primary w-100">Submit Application</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Job Actions (for employers who posted this job) -->
        <?php if(isLoggedIn() && isEmployer() && $job['employer_id'] == $_SESSION['user_id']): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Manage Job</h5>
                </div>
                <div class="card-body">
                    <a href="edit-job.php?id=<?php echo $job['id']; ?>" class="btn btn-warning w-100 mb-2">
                        <i class="fas fa-edit"></i> Edit Job
                    </a>
                    
                    <?php if($job['status'] == 'active'): ?>
                        <a href="close-job.php?id=<?php echo $job['id']; ?>" class="btn btn-danger w-100 mb-2" onclick="return confirm('Are you sure you want to close this job?')">
                            <i class="fas fa-times-circle"></i> Close Job
                        </a>
                    <?php else: ?>
                        <a href="reopen-job.php?id=<?php echo $job['id']; ?>" class="btn btn-success w-100 mb-2">
                            <i class="fas fa-redo"></i> Reopen Job
                        </a>
                    <?php endif; ?>
                    
                    <a href="applications.php?job_id=<?php echo $job['id']; ?>" class="btn btn-info w-100">
                        <i class="fas fa-users"></i> View Applications
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Share Job -->
        <div class="card">
            <div class="card-header">
                <h5>Share this Job</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-around">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" class="text-primary">
                        <i class="fab fa-facebook fa-2x"></i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode('Check out this job: ' . $job['title']); ?>" target="_blank" class="text-info">
                        <i class="fab fa-twitter fa-2x"></i>
                    </a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" class="text-primary">
                        <i class="fab fa-linkedin fa-2x"></i>
                    </a>
                    <a href="mailto:?subject=Job Opportunity: <?php echo urlencode($job['title']); ?>&body=Check out this job: <?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" class="text-secondary">
                        <i class="fas fa-envelope fa-2x"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Similar Jobs -->
<div class="row mt-4">
    <div class="col-12">
        <h4>Similar Jobs You Might Like</h4>
    </div>
    <?php
    // Get similar jobs (same job type or same location)
    $stmt = $pdo->prepare("SELECT j.*, u.company_name 
                           FROM jobs j 
                           JOIN users u ON j.employer_id = u.id 
                           WHERE j.status = 'active' 
                           AND j.id != ? 
                           AND (j.job_type = ? OR j.location = ?)
                           LIMIT 3");
    $stmt->execute([$job_id, $job['job_type'], $job['location']]);
    $similar_jobs = $stmt->fetchAll();
    
    foreach($similar_jobs as $similar_job):
    ?>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($similar_job['title']); ?></h5>
                    <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($similar_job['company_name']); ?></h6>
                    <p class="card-text">
                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($similar_job['location']); ?><br>
                        <i class="fas fa-clock"></i> <?php echo ucfirst($similar_job['job_type']); ?>
                    </p>
                    <a href="job-details.php?id=<?php echo $similar_job['id']; ?>" class="btn btn-outline-primary btn-sm">View Job</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <?php if(empty($similar_jobs)): ?>
        <div class="col-12">
            <p class="text-muted">No similar jobs found at the moment.</p>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>