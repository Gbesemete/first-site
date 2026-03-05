<?php
require_once 'config/database.php';
require_once 'includes/session.php';

if(isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = trim($_POST['full_name']);
    $user_type = $_POST['user_type'];
    $company_name = isset($_POST['company_name']) ? trim($_POST['company_name']) : null;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (email, password, full_name, user_type, company_name) VALUES (?, ?, ?, ?, ?)");
        if($stmt->execute([$email, $password, $full_name, $user_type, $company_name])) {
            $success = "Registration successful! Please login.";
        }
    } catch(PDOException $e) {
        $error = "Email already exists!";
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4>Register for JobScope</h4>
            </div>
            <div class="card-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>I am a:</label>
                        <select name="user_type" class="form-control" id="userType" required>
                            <option value="job_seeker">Job Seeker</option>
                            <option value="employer">Employer</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="companyField" style="display: none;">
                        <label>Company Name</label>
                        <input type="text" name="company_name" class="form-control">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Register</button>
                    <a href="login.php" class="btn btn-link">Already have an account?</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('userType').addEventListener('change', function() {
    document.getElementById('companyField').style.display = 
        this.value === 'employer' ? 'block' : 'none';
});
</script>

<?php include 'includes/footer.php'; ?>