<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Org Monitor</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="container">
    <!-- Header -->
    <div style="margin-bottom: 20px;">
        <h2>MCC Admin Portal</h2>
        <p style="color: #666;">System Administrator View</p>
    </div>
    
    <!-- Top Card: System Health -->
    <div class="card">
        <h3>System Overview</h3>
        <div style="display: flex; justify-content: space-between; margin-top: 15px;">
            <div class="text-center">
                <h2 style="color: #003366;">1,250</h2>
                <p style="font-size: 0.85rem;">Active Students</p>
            </div>
            <div class="text-center">
                <h2 style="color: #003366;">24</h2>
                <p style="font-size: 0.85rem;">Organizations</p>
            </div>
            <div class="text-center">
                <h2 style="color: #003366;">8,430</h2>
                <p style="font-size: 0.85rem;">Tasks Done</p>
            </div>
        </div>
    </div>

    <!-- Second Card: User Verification -->
    <div class="card">
        <h3>Pending Officer Approvals</h3>
        <div style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
            <p><strong>Juan Dela Cruz</strong></p>
            <p style="font-size: 0.85rem; color: #666;">Requested Role: Adviser - Chess Club</p>
            <button class="btn-primary" style="padding: 8px;">Verify Account</button>
        </div>
    </div>

    <!-- Third Card: Organization Management -->
    <div class="card">
        <h3>Organization Management</h3>
        <button class="btn-secondary">+ Register New Organization</button>
        <div style="margin-top: 15px;">
            <p style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span>IT Society</span>
                <span style="color: #27ae60; font-weight: bold;">Active</span>
            </p>
            <p style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span>Dance Troupe</span>
                <span style="color: #c0392b; font-weight: bold;">Suspended</span>
            </p>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>