<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Organizations Monitoring System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="display: flex; align-items: center; min-height: 100vh; padding-bottom: 0;">

<div class="container" style="width: 100%;">
    
    <div class="text-center" style="margin-bottom: 25px;">
        <h1 style="color: #003366; margin-bottom: 5px;">MCC Org Monitor</h1>
        <p style="color: #666;">Student Organizations Monitoring System</p>
    </div>

    <div class="card text-center" style="padding: 30px 20px;">
        <h2 style="margin-bottom: 20px; color: #333;">Account Login</h2>
        
        <form id="loginForm">
            
            <!-- New Role Selection Dropdown -->
            <div class="form-group">
                <label for="role">Login As</label>
                <select id="role" name="role" class="form-control" required style="background-color: white;">
                    <option value="student">Student Member</option>
                    <option value="adviser">President or Adviser</option>
                    <option value="admin">System Administrator</option>
                </select>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="example@mcc.edu.ph" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="btn-primary" style="margin-top: 10px;">Secure Login</button>
        </form>
        
        <div style="margin-top: 25px; border-top: 1px solid #eee; padding-top: 20px;">
            <p style="font-size: 0.9rem; color: #666; margin-bottom: 10px;">Don't have an account yet?</p>
            <button type="button" class="btn-secondary">Register New Account</button>
        </div>
    </div>
    
</div>

<!-- Simple script to make the prototype redirect to the correct page -->
<script>
    document.getElementById('loginForm').addEventListener('submit', function(event) {
        event.preventDefault(); 
        let selectedRole = document.getElementById('role').value;
        
        if (selectedRole === 'student') {
            window.location.href = 'dashboards/student.php';
        } else if (selectedRole === 'adviser') {
            window.location.href = 'dashboards/adviser.php';
        } else if (selectedRole === 'admin') {
            window.location.href = 'dashboards/admin.php';
        }
    });
</script>

</body>
</html>