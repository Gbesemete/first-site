<?php
require_once 'config/database.php';
require_once 'includes/session.php';

$search = isset($_GET['search']) ? $_GET['search'] : '';
$location = isset($_GET['location']) ? $_GET['location'] : '';
$type = isset($_GET['type']) ? $_GET['type'] : '';

$sql = "SELECT j.*, u.company_name FROM jobs j 
        JOIN users u ON j.employer_id = u.id 
        WHERE j.status = 'active'";

$params = [];

if($search) {
    $sql .= " AND (j.title LIKE ? OR j.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if($location) {
    $sql .= " AND j.location LIKE ?";
    $params[] = "%$location%";
}

if($type) {
    $sql .= " AND j.job_type = ?";
    $params[] = $type;
}

$sql .= " ORDER BY j.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-3">
        <div class="card">
            <div class="card-header">
                <h5>Filter Jobs</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="mb-3">
                        <label>Search</label>
                        <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Job title or keywords">
                    </div>
                    
                    <div class="mb-3">
                        <label>Location</label>
                        <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($location); ?>" placeholder="City or remote">
                    </div>
                    
                    <div class="mb-3">
                        <label>Job Type</label>
                        <select name="type" class="form-control">
                            <option value="">All Types</option>
                            <option value="full-time" <?php echo $type == 'full-time' ? 'selected' : ''; ?>>Full Time</option>
                            <option value="part-time" <?php echo $type == 'part-time' ? 'selected' : ''; ?>>Part Time</option>
                            <option value="contract" <?php echo $type == 'contract' ? 'selected' : ''; ?>>Contract</option>
                            <option value="internship" <?php echo $type == 'internship' ? 'selected' : ''; ?>>Internship</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-9">
        <h4>Jobs</h4>
        <?php foreach($jobs as $job): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($job['title']); ?></h5>
                    <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($job['company_name']); ?></h6>
                    <p class="card-text">
                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location']); ?><br>
                        <i class="fas fa-clock"></i> <?php echo ucfirst($job['job_type']); ?><br>
                        <?php if($job['salary_min'] && $job['salary_max']): ?>
                            <i class="fas fa-money-bill"></i> $<?php echo number_format($job['salary_min']); ?> - $<?php echo number_format($job['salary_max']); ?>
                        <?php endif; ?>
                    </p>
                    <a href="job-details.php?id=<?php echo $job['id']; ?>" class="btn btn-primary">View Details</a>
                </div>
                <div class="card-footer text-muted">
                    Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if(empty($jobs)): ?>
            <div class="alert alert-info">No jobs found matching your criteria.</div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>