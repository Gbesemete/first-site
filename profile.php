<?php
require_once 'config/database.php';
require_once 'includes/session.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user's experiences
$stmt = $pdo->prepare("SELECT * FROM experiences WHERE user_id = ? ORDER BY end_date DESC");
$stmt->execute([$user_id]);
$experiences = $stmt->fetchAll();

// Get user's education
$stmt = $pdo->prepare("SELECT * FROM education WHERE user_id = ? ORDER BY end_date DESC");
$stmt->execute([$user_id]);
$education = $stmt->fetchAll();

// Get user's posted jobs if employer
if(isEmployer()) {
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE employer_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $posted_jobs = $stmt->fetchAll();
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <img src="<?php echo $user['profile_pic'] ?: 'https://via.placeholder.com/150'; ?>" 
                     class="rounded-circle mb-3" width="150" height="150" alt="Profile">
                <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                <p class="text-muted">
                    <?php echo htmlspecialchars($user['headline'] ?: $user['user_type']); ?>
                </p>
                <?php if($user['location']): ?>
                    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user['location']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header">
                <h5>About</h5>
            </div>
            <div class="card-body">
                <p><?php echo nl2br(htmlspecialchars($user['about'] ?: 'No about information provided.')); ?></p>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Experience</h5>
            </div>
            <div class="card-body">
                <?php if(empty($experiences)): ?>
                    <p class="text-muted">No experience added yet.</p>
                <?php else: ?>
                    <?php foreach($experiences as $exp): ?>
                        <div class="mb-3">
                            <h6><?php echo htmlspecialchars($exp['title']); ?></h6>
                            <p class="text-muted">
                                <?php echo htmlspecialchars($exp['company']); ?> | 
                                <?php echo date('M Y', strtotime($exp['start_date'])); ?> - 
                                <?php echo $exp['current'] ? 'Present' : date('M Y', strtotime($exp['end_date'])); ?>
                            </p>
                            <p><?php echo nl2br(htmlspecialchars($exp['description'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if(isEmployer() && !empty($posted_jobs)): ?>
        <div class="card">
            <div class="card-header">
                <h5>Posted Jobs</h5>
            </div>
            <div class="card-body">
                <?php foreach($posted_jobs as $job): ?>
                    <div class="mb-3">
                        <h6><?php echo htmlspecialchars($job['title']); ?></h6>
                        <p class="text-muted">
                            Posted: <?php echo date('M d, Y', strtotime($job['created_at'])); ?> | 
                            Status: <?php echo ucfirst($job['status']); ?>
                        </p>
                        <a href="job-details.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-primary">View Job</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>