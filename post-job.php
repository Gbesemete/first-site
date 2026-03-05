<?php
require_once 'config/database.php';
require_once 'includes/session.php';

if(!isLoggedIn() || !isEmployer()) {
    redirect('login.php');
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $location = $_POST['location'];
    $job_type = $_POST['job_type'];
    $description = $_POST['description'];
    $requirements = $_POST['requirements'];
    $salary_min = $_POST['salary_min'] ?: null;
    $salary_max = $_POST['salary_max'] ?: null;
    
    $stmt = $pdo->prepare("INSERT INTO jobs (employer_id, title, company, location, job_type, description, requirements, salary_min, salary_max) 
                           VALUES (?, ?, (SELECT company_name FROM users WHERE id = ?), ?, ?, ?, ?, ?, ?)");
    
    if($stmt->execute([$_SESSION['user_id'], $title, $_SESSION['user_id'], $location, $job_type, $description, $requirements, $salary_min, $salary_max])) {
        $success = "Job posted successfully!";
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4>Post a New Job</h4>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label>Job Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Location</label>
                        <input type="text" name="location" class="form-control" placeholder="e.g., New York, NY or Remote" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Job Type</label>
                        <select name="job_type" class="form-control" required>
                            <option value="full-time">Full Time</option>
                            <option value="part-time">Part Time</option>
                            <option value="contract">Contract</option>
                            <option value="internship">Internship</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Minimum Salary (USD)</label>
                            <input type="number" name="salary_min" class="form-control" step="1000">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label>Maximum Salary (USD)</label>
                            <input type="number" name="salary_max" class="form-control" step="1000">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Job Description</label>
                        <textarea name="description" class="form-control" rows="5" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Requirements</label>
                        <textarea name="requirements" class="form-control" rows="5" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Post Job</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>