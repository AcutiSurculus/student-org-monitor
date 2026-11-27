<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Org Monitor</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="container">
    <!-- Header -->
    <div style="margin-bottom: 20px;">
        <h2>Welcome back, Mike!</h2>
        <p style="color: #666;">MCC Artisans Multimedia</p>
    </div>

    <!-- Top Card: ML Predictor -->
    <div class="card">
        <h3>Award Qualification Status</h3>
        <p style="font-size: 0.9rem; margin-bottom: 10px;">Machine Learning Prediction: Leadership Award</p>
        <div class="progress-bar-bg">
            <div class="progress-fill"></div>
        </div>
        <p style="margin-top: 8px; font-weight: bold; color: #003366;">85% on track</p>
    </div>

    <!-- Second Card: Stats -->
    <div class="card">
        <h3>My Stats</h3>
        <h1 style="color: #f1c40f; font-size: 2.5rem;">420</h1>
        <p>Total Points Earned</p>
    </div>

    <!-- Third Card: Action Center -->
    <div class="card">
        <h3>Active Tasks</h3>
        <div style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
            <p><strong>Design Event Tarpaulin</strong></p>
            <p style="font-size: 0.85rem; color: #666;">Due: October 5 | 50 Points</p>
            <button class="btn-primary">Submit Work</button>
        </div>
    </div>

    <!-- Bottom Section: Public Leaderboard -->
    <div class="card">
        <h3>Campus Leaderboard</h3>
        <p>1. Sidlakanan Publication - 5,420 pts</p>
        <p>2. MCC Artisans Multimedia - 4,100 pts</p>
        <p>3. CBMC - 3,850 pts</p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>