<?php
require_once 'config/database.php';
require_once 'includes/session.php';

// Fetch recent jobs
$stmt = $pdo->query("SELECT j.*, u.company_name FROM jobs j 
                      JOIN users u ON j.employer_id = u.id 
                      WHERE j.status = 'active' 
                      ORDER BY j.created_at DESC LIMIT 6");
$recent_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12 text-center mb-5">
        <h1>Welcome to JobScope</h1>
        <p class="lead">Connect with professionals and find your dream job</p>
        <?php if(!isLoggedIn()): ?>
            <a href="register.php" class="btn btn-primary btn-lg">Get Started</a>
        <?php endif; ?>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <h3>Recent Job Postings</h3>
    </div>
</div>

<div class="row">
    <?php foreach($recent_jobs as $job): ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($job['title']); ?></h5>
                    <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($job['company']); ?></h6>
                    <p class="card-text">
                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location']); ?><br>
                        <i class="fas fa-clock"></i> <?php echo ucfirst($job['job_type']); ?>
                    </p>
                    <a href="job-details.php?id=<?php echo $job['id']; ?>" class="btn btn-outline-primary">View Job</a>
                </div>
                <div class="card-footer text-muted">
                    Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>