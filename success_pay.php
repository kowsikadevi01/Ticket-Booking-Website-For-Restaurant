<?php
session_start();
if (!isset($_SESSION['booking_data'])) {
    header('Location: index.php');
    exit;
}

$data = $_SESSION['booking_data'];
extract($data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Your Biryani Festival Tickets</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* [Keep all the CSS styles from SECOND CODE's success page] */
    </style>
</head>
<body>
<div class="tickets-container">
    <div class="success-message">
        <h2 style="margin:0;color:#28a745;">🎉 Booking Successful!</h2>
        <p style="margin:10px 0 0;font-size:16px;">Your tickets have been booked. Details have been sent to your email.</p>
    </div>
    <h2 style="text-align: center; color: #ff6b6b; margin-bottom: 10px;">Your Tickets (<?= ($quantity + $kids_quantity) ?>)</h2>
    <p style="text-align:center;color:#666;margin-top:0;">Here are your delicious biryani tickets!</p>
    
    <div class="ticket-card">
        <div class="ticket-header">
            <h3 style="color:white;margin:0;font-size:20px;">All Tickets Combined</h3>
        </div>
        
        <div class="qr-container">
            <img src="<?= $qr_file ?>" alt="Combined QR Code" width="200" style="border: 5px solid white; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
            <p style="margin:15px 0 0;font-weight:500;color:#666;">Present this QR code at the venue</p>
        </div>
        
        <h3 style="margin:25px 0 15px;">Your Ticket Numbers:</h3>
        <ul class="ticket-list">
            <?php foreach ($ticket_nos as $index => $ticket_no): 
                $ticket_type = ($index < $quantity) ? 'Adult' : 'Kid';
                $type_class = ($index < $quantity) ? 'adult-ticket' : 'kid-ticket'; ?>
                <li style="font-weight:500;"><?= $ticket_no ?> <span class="ticket-type <?= $type_class ?>"><?= $ticket_type ?></span></li>
            <?php endforeach; ?>
        </ul>
        
        <div class="ticket-actions">
            <a href="<?= $pdf_file ?>" download class="action-btn download-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                Download Tickets
            </a>
            <a href="whatsapp://send?text=<?= urlencode('Check out my Biryani Festival tickets! 🎟️\n\n'.
                'Event: Biryani Festival 2025\n'.
                'Venue: Hotel Paviesh Park, Bhavani\n'.
                'Date: 15 August 2025\n'.
                'Time: 6:30 PM - 9:30 PM\n'.
                'Adult Tickets: '.$quantity.'\n'.
                'Kid Tickets: '.$kids_quantity.'\n'.
                'Ticket Numbers:\n'.implode("\n", array_map(function($i, $t) use ($quantity) { 
                    $type = ($i < $quantity) ? "Adult" : "Kid"; 
                    return ($i+1).'. '.$t.' ('.$type.')'; 
                }, array_keys($ticket_nos), $ticket_nos)).'\n\n'.
                'Download tickets: '.(isset($_SERVER['HTTPS']) ? "https" : "http").'://'.$_SERVER['HTTP_HOST'].'/'.$pdf_file) ?>" 
               class="action-btn whatsapp-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1-2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                Share via WhatsApp
            </a>
        </div>
    </div>
    
    <div style="text-align: center; padding: 10px; color: #888;">
        <small>
            POWERED BY 
            <strong style="color: #1D204B;">
                <span style="color: #F29C1F;">V-</span>
                Fran
            </strong>
        </small>
    </div>

    <?php if (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)): ?>
        <div class="gift-notification">
            🎁 You gifted tickets to <strong style="color:#218838;"><?= htmlspecialchars($gift_card) ?></strong>. They'll receive them shortly!
        </div>
    <?php endif; ?>
</div>
</body>
</html>
<?php
// Clear the session data
unset($_SESSION['booking_data']);
?>