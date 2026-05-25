<?php
/**
 * Page de maintenance
 * Support: +243976704762
 */

$page_title = 'Maintenance - VelocePass';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - VelocePass</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #06060A 0%, #101018 100%);
            color: #FFFFFF;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .maintenance-container {
            text-align: center;
            padding: 2rem;
            max-width: 600px;
        }
        
        .icon {
            font-size: 80px;
            margin-bottom: 2rem;
            animation: pulse 2s infinite;
        }
        
        h1 {
            font-size: 3rem;
            color: #D4AF37;
            margin-bottom: 1rem;
        }
        
        p {
            color: #8A8A9A;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .support {
            background: rgba(212, 175, 55, 0.1);
            border: 1px solid #D4AF37;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .support a {
            color: #D4AF37;
            text-decoration: none;
        }
        
        .progress-bar {
            width: 100%;
            height: 4px;
            background: rgba(255,255,255,0.1);
            border-radius: 2px;
            margin-top: 2rem;
            overflow: hidden;
        }
        
        .progress {
            width: 60%;
            height: 100%;
            background: #D4AF37;
            animation: loading 2s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        @keyframes loading {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
        
        @media (max-width: 768px) {
            h1 { font-size: 2rem; }
            .icon { font-size: 60px; }
        }
    </style>
</head>
<body>
    <div class="maintenance-container">
        <div class="icon">🔧</div>
        <h1>Maintenance en cours</h1>
        <p>Nous effectuons une mise à jour pour vous offrir une meilleure expérience.</p>
        <p>Le site sera de retour dans quelques instants.</p>
        
        <div class="progress-bar">
            <div class="progress"></div>
        </div>
        
        <div class="support">
            <strong>Support technique 24/7</strong><br>
            <a href="tel:+243976704762">📞 +243 976 704 762</a><br>
            <small>Ou écrivez à support@velocepass.com</small>
        </div>
        
        <p style="margin-top: 2rem; font-size: 0.875rem;">
            <span id="countdown">5</span> secondes avant actualisation automatique
        </p>
    </div>
    
    <script>
        let countdown = 5;
        const interval = setInterval(() => {
            countdown--;
            document.getElementById('countdown').textContent = countdown;
            if (countdown <= 0) {
                clearInterval(interval);
                location.reload();
            }
        }, 1000);
    </script>
</body>
</html>