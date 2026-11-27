<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adviser Dashboard - Org Monitor</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="container">
    <!-- Header -->
    <div style="margin-bottom: 20px;">
        <h2>MCC Artisans Multimedia</h2>
        <p style="color: #666;"><a href="student.php">Switch to Member View</a></p>
    </div>
    
    <!-- Top Card: Org Performance -->
    <div class="card">
        <h3>Organization Performance</h3>
        <p>Campus Rank: <strong>1st Place</strong></p>
        <h1 style="color: #003366; font-size: 2.5rem; margin-top: 10px;">5,420</h1>
        <p>Total Combined Points</p>
    </div>

    <!-- Second Card: Pending Approvals -->
    <div class="card">
        <h3>Pending Task Approvals</h3>
        <div style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
            <p><strong>Roselyn L. Baybay</strong></p>
            <p style="font-size: 0.85rem; color: #666;">Task: Meeting Minutes (Early Submission)</p>
            <div style="display: flex; gap: 10px; margin-top: 5px;">
                 <button class="btn-primary" style="flex: 1; padding: 8px;">Approve</button>
                 <button class="btn-secondary" style="flex: 1; padding: 8px; margin-top: 10px;">Reject</button>
            </div>
        </div>
    </div>

    <!-- Third Card: Task Creation -->
    <div class="card">
        <h3>Manage Activities</h3>
        <button class="btn-primary" style="background-color: #27ae60;">+ Create New Assignment</button>
    </div>

    <!-- Fourth Card: Internal Leaderboard -->
    <div class="card">
        <h3>Internal Leaderboard</h3>
        <p>1. Brent Laurence M. Ramos - 850 pts</p>
        <p>2. Shella A. Bangcale - 720 pts</p>
        <p>3. Glex Zion E. Añosa - 690 pts</p>
    </div>
</div>
<?php include '../includes/footer.php'; ?>