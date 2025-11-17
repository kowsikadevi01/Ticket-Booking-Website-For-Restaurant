<?php
$event_title = "Unlimited Biryani <span class='block lg:inline'>Feast 2.0</span>";
$event_titles = "Unlimited Biryani Feast 2.0";
$event_date = "August 15, 2025";
$event_time = "06:30 PM - 9:30 PM";
$event_location = "Paviesh Park, Bhavani";
$event_price = "499"; 
$event_price2 = "249"; 
$event_price3="249/499";
$booking_opens = "August 6";
$booking_closes = "August 14";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo strip_tags($event_title); ?> - Event Details</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --background: #ffffff;
            --foreground: #1f2937;
            --pastel-peach: #fed7aa;
            --pastel-pink: #fbcfe8;
            --muted-foreground: #6b7280;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--background) 0%, rgba(254, 215, 170, 0.05) 50%, rgba(251, 207, 232, 0.05) 100%);
            min-height: 100vh;
            overflow-x: hidden;
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: #000000;
            
        }
        
        .gradient-main {
            background: linear-gradient(135deg, #f97316 0%, #ec4899 100%);
        }
        
        .gradient-button {
            background: linear-gradient(135deg, #f97316 0%, #ec4899 100%);
        }
        
        .shadow-elegant {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .shadow-button {
            box-shadow: 0 4px 14px rgba(249, 115, 22, 0.4);
        }
        
        .border-pastel-pink {
            border-color: rgba(251, 207, 232, 0.2);
        }
        
        .content-text {
            text-align: justify;
            text-justify: inter-word;
            hyphens: auto;
        }
.sticky-booking {
  position: sticky;
  top: 120px;
  width: 450px; /* Slightly reduced width */
  max-height: calc(100vh - 140px);
  overflow-y: auto;
  float: right; /* Better positioning */
  margin-left: 40px; /* Space between content and card */
}


        
        /* Menu Grid Layout */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .menu-card {
            background: white;
            border-radius: 12px;
            padding: 1.25rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid #f3f4f6;
        }
        
        .menu-card h3 {
            position: relative;
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .menu-card h3:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 40px;
            height: 3px;
            border-radius: 3px;
        }
        
        .main-course h3:after { background: #f97316; }
        .starter h3:after { background: #ef4444; }
        .sides h3:after { background: #10b981; }
        .dessert h3:after { background: #8b5cf6; }
        
        .menu-item {
            margin-bottom: 0.5rem;
            position: relative;
            padding-left: 1.25rem;
        }
        
        .menu-item:before {
            content: 'â€¢';
            position: absolute;
            left: 0;
            color: currentColor;
        }
        
        /* Improved mobile layout */
        @media (max-width: 1023px) {
            body {
                position: relative;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .event-details-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.75rem;
            }
            
            .event-details-item {
                padding: 0.5rem;
                background-color: #f9fafb;
                border-radius: 0.5rem;
                font-size: 0.875rem;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            /* Sticky booking button for mobile */
            .sticky-booking-mobile {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: white;
                padding: 12px 16px;
                box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
                z-index: 100;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .hero-banner {
                height: 280px !important;
            }
        }
        
        /* Tablet styles */
        @media (min-width: 640px) and (max-width: 1023px) {
            .hero-banner {
                height: 350px !important;
            }
            
            .event-details-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            
            .event-details-item.col-span-2 {
                grid-column: span 2;
            }
            
            .menu-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* Booking info box */
        .booking-info-box {
            background-color: #f3f4f6;
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #f97316;
        }

        .booking-left {
            color: #ea580c;
            font-weight: 700;
        }

        .booking-right {
            color: #000000;
            font-weight: 600;
        }
        
        .discount-highlight {
            font-weight: 600;
            color: #ea580c;
        }
        
        /* Desktop content area */
        .desktop-content {
            max-width: 600px;
            margin-right: 420px; /* Space for sticky booking card */
        }
        .terms-container {
    max-width: 600px;
    margin: 40px auto;
    padding: 20px;
    background-color: #f9f9f9;
    color: #333;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-family: Arial, sans-serif;
  }

  .terms-container h2 {
    text-align: center;
    font-size: 20px;
    margin-bottom: 15px;
  }

  .terms-container ol {
    padding-left: 20px;
  }

  .terms-container li {
    margin-bottom: 10px;
    font-size: 14px;
    line-height: 1.6;
  }
    </style>
</head>
<header class="w-full px-4 py-3 flex items-center justify-between bg-white shadow-md">
    
  <!-- Logo -->
  <a href="/" class="flex items-center">
    <img 
      src="https://res.cloudinary.com/dwe6jzl04/image/upload/v1753683903/Paviesh_logo_ge7hbn.png" 
      alt="Your Logo" 
      class="h-10 w-auto"
    />
  </a>
</header>
<body class="antialiased">
<!-- Desktop Banner (hidden on small screens) -->
<section class="hidden sm:block relative w-full h-[400px] overflow-hidden">
  <img 
    src="https://res.cloudinary.com/dkmrwpj6c/image/upload/v1754132360/BAnner_e6r3eu.jpg" 
    alt="Desktop Banner" 
    class="w-full h-full object-cover" 
    loading="lazy"
  />
</section>

<!-- Mobile Banner (visible only on small screens) -->
<section class="block sm:hidden relative w-full h-auto bg-black">
  <img 
    src="https://res.cloudinary.com/dkmrwpj6c/image/upload/v1754132514/Mobile-Banner_mixvlj.jpg" 
    alt="Mobile Banner" 
    class="w-full h-auto object-contain mx-auto" 
    loading="lazy"
  />
</section>



    <!-- Mobile Layout -->
    <div class="lg:hidden px-4 py-6">
        <!-- Event Details Card -->
        

            <h1 class="text-xl font-bold text-gray-800 mb-4 leading-tight text-center">
                <?php echo $event_titles; ?>
            </h1>

            <!-- Horizontal Event Details -->
            <div class="event-details-grid mb-6">
                <div class="event-details-item flex items-center gap-2">
                    <svg class="w-4 h-4 text-pink-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span><?php echo $event_date; ?></span>
                </div>
                <div class="event-details-item flex items-center gap-2">
                    <svg class="w-4 h-4 text-pink-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span><?php echo $event_time; ?></span>
                </div>
                <div class="event-details-item flex items-center gap-2 col-span-2">
                    <svg class="w-4 h-4 text-pink-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    <span><?php echo $event_location; ?></span>
                </div>
                
                <!-- Mobile-Friendly One-Line Enquiry -->
                <div class="flex items-center justify-center mt-2 px-6 py-2 bg-orange-50 border border-orange-400 rounded-md shadow-sm w-fit mx-auto whitespace-nowrap">
                    <p class="text-sm font-medium text-gray-800 flex items-center space-x-1 m-0">
                        <span>ðŸ“ž For Enquiry:</span>
                        <a href="tel:+919842831557" class="text-blue-600 hover:underline">+91 98428 31557</a>
                    </p>
                </div>
            </div>
            
            <!-- Booking Info Box -->
            <div class="booking-info-box mb-6">
                <div class="flex justify-between items-start gap-3 mb-2 text-xs leading-snug sm:text-sm">
                    <div class="booking-left">
                        Bookings Open on <?php echo $booking_opens; ?><br>
                        Limited Tickets Only 
                    </div>
                    <div class="booking-right text-right">
                        <div>25% OFF on <?php echo $booking_opens; ?></div>
                        <div>10% OFF on August 7-9</div>
                    </div>
                </div>
            </div>

            
            <!-- Menu Grid for Mobile -->
            <div class="menu-grid">
                <div class="menu-card main-course">
                    <h3 class="font-bold text-lg text-orange-600">Main Course</h3>
                    <div class="text-gray-800 space-y-1">
                        <div class="menu-item">Ambur Special Mutton Dum Biryani</div>
                        <div class="menu-item">Dindigul Dum Biryani</div>
                        <div class="menu-item">Mangalorean Biryani</div>
                        <div class="menu-item">Thalassery Biryani</div>
                        <div class="menu-item">Jalfrezi Veg Biryani</div>
                    </div>
                </div>
                
                <div class="menu-card starter">
                    <h3 class="font-bold text-lg text-red-600">Starter</h3>
                    <div class="text-gray-800 space-y-1">
                        <div class="menu-item">Mutton Nenjulambu Soup</div>
                        <div class="menu-item">Malabar Fish Curry / Thokku</div>
                        <div class="menu-item">Chicken Kebab</div>
                    </div>
                </div>
                
                <div class="menu-card sides">
                    <h3 class="font-bold text-lg text-green-600">Sides & Accompaniments</h3>
                    <div class="text-gray-800 space-y-1">
                        <div class="menu-item">Kathirikai Katta</div>
                        <div class="menu-item">Onion Raita</div>
                        <div class="menu-item">Satti Thayir</div>
                        <div class="menu-item">Rasam</div>
                        <div class="menu-item">Gobi Kurkure</div>
                         <div class="menu-item">Appam</div>
                          <div class="menu-item">Sadham</div>
                    </div>
                </div>
                
                <div class="menu-card dessert">
                    <h3 class="font-bold text-lg text-purple-600">Desserts</h3>
                    <div class="text-gray-800 space-y-1">
                        <div class="menu-item">Malai Bread Halwa</div>
                        <div class="menu-item">Gulkand Phirni</div>
                        <div class="menu-item">Vazhapalam</div>
                        <div class="menu-item">Vetrilai Pakku</div>
                        <div class="menu-item">Ice Cream</div>
                    </div>
                </div>
            </div>
            
            <!-- What to Expect Section -->
            <div class="mb-6 mt-8">
                <div class="container mx-auto px-0 py-4">
                    <h3 class="text-xl font-bold text-left mb-4">What to Expect</h3>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <!-- Biryani Varieties Box (Orange) -->
                        <div class="rounded-lg p-3 text-center shadow-sm" style="background-color: #FFEDD5;">
                            <svg class="w-5 h-5 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #EA580C;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            <span class="font-medium text-sm" style="color: #9A3412;">5+ Biryani Varieties</span>
                        </div>
                        
                        
                    </div>
                </div>
                
                <p class="text-gray-800 leading-relaxed mb-4 content-text text-sm mt-4">
                    Join us for a spectacular Independence Day celebration featuring the finest biryani varieties from across Tamil Nadu. 
                    Experience authentic flavors, traditional recipes, and festive entertainment in the heart of Bhavani. 
                    Perfect for families and food enthusiasts alike!
                </p>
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
             <!-- Terms and Privacy Links -->
    <div class="text-center text-sm text-gray-500 mt-6">
      
      <a href="#" onclick="openModal('terms-and-conditions.html')" class="text-pink-600 hover:underline">Terms & Conditions</a> and 
      <a href="#" onclick="openModal('privacy-policy.html')" class="text-pink-600 hover:underline">Privacy Policy</a> 
   
    </div>


  <!-- Modal Script -->
  <script>
    function openModal(id) {
      document.getElementById(id).classList.remove('hidden');
    }

    function closeModal(id) {
      document.getElementById(id).classList.add('hidden');
    }
  </script>

        </div>
    </div>
    


<!-- Spacer to prevent overlap -->
<div class="hidden lg:block pt-0"></div>

<!-- Main content -->
<div class="pt-10">
  <!-- Your main page content -->
</div>

<!-- Scroll Trigger Script -->
<script>
  window.addEventListener("scroll", function () {
    const header = document.getElementById("scrollHeader");
    if (window.scrollY > 100) {
      header.classList.add("opacity-100", "pointer-events-auto");
      header.classList.remove("opacity-0", "pointer-events-none");
    } else {
      header.classList.remove("opacity-100", "pointer-events-auto");
      header.classList.add("opacity-0", "pointer-events-none");
    }
  });
</script>



    <div class="hidden lg:block">
        <div class="container mx-auto px-8 max-w-6xl py-12 relative">
            <!-- Sticky Booking Card (Right Side) -->
           <div class="sticky-booking w-[420px]">
    <div class="bg-white rounded-xl shadow-elegant border-2 border-pastel-pink w-full">
                    <div class="p-6">
                        <div class="text-center mb-6">
                            <h3 class="text-2xl font-bold text-gray-800 mb-2 leading-tight">Book Now</h3>
                           
                        </div>

                        <div class="space-y-3 mb-6">
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <h5 class="font-semibold mb-2 text-center">Unlimited Biryani Feast 2.0</h5>
                                <div class="flex justify-between items-center">
                                    <div>
                                        <div class="text-2xl font-bold text-pink-500">â‚¹<?php echo $event_price; ?></div>
                                        <div class="text-sm text-gray-500">Per person</div>
                                    </div>
                                  
                                    <div>
                                        <div class="text-2xl font-bold text-pink-500">â‚¹<?php echo $event_price2; ?></div>
                                        <div class="text-sm text-gray-500">Kids 6-12 years</div>
                                    </div>
                                    
                                    <div class="text-right">
                                        <div class="text-sm text-gray-500"><?php echo $event_date; ?></div>
                                        <div class="text-sm text-gray-500"><?php echo $event_time; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button onclick="window.location.href='https://hotelpavieshpark.in/briyani_booking.php'" class="gradient-button w-full text-white font-semibold py-4 rounded-full shadow-button hover:shadow-lg transform hover:scale-[1.02] transition-all duration-200">
                            Book My Entry Now
                        </button>

                        <p class="text-xs text-center text-gray-500 mt-4">
                            Secure booking â€¢ Instant confirmation 
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Main Content Area (Left Side) -->
            <div class="desktop-content">
                

                <h2 class="text-3xl font-bold text-gray-800 mb-6 leading-snug"><?php echo $event_title; ?></h2>
                
                <div class="space-y-4 mb-8">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-pink-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span class="text-lg"><?php echo $event_location; ?></span>
                    </div>
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-pink-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span class="text-lg"><?php echo $event_date; ?></span>
                    </div>
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-pink-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="text-lg"><?php echo $event_time; ?></span>
                    </div>
                    
                    <!-- Enquiry Section with Real Mobile Icon -->
                    <div class="flex items-center justify-center mt-6 px-4 py-3 bg-orange-50 border border-orange-200 rounded-lg shadow-sm w-fit mx-auto">
                        <!-- Real Mobile Icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-orange-600 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 3.75A1.75 1.75 0 018.75 2h6.5A1.75 1.75 0 0117 3.75v16.5A1.75 1.75 0 0115.25 22h-6.5A1.75 1.75 0 017 20.25V3.75zM9 18.75h6" />
                        </svg>

                        <!-- Enquiry Text -->
                        <span class="text-base sm:text-lg font-medium text-gray-800">
                            For Enquiry: 
                            <a href="tel:+919842831557" class="ml-1 text-orange-600 underline hover:text-orange-700">+91 98428 31557</a>
                        </span>
                    </div>
                </div>

                <!-- Booking Info Box -->
                <div class="booking-info-box mb-8">
                    <div class="flex justify-between items-start gap-3 mb-2 text-xs leading-snug sm:text-sm">
                        <div class="booking-left">
                            Bookings Open on <?php echo $booking_opens; ?><br>
                            Limited Ticktes Only 
                        </div>
                        <div class="booking-right text-right">
                            <div>25% OFF on <?php echo $booking_opens; ?></div>
                            <div>10% OFF on August 7-9</div>
                        </div>
                    </div>
                </div>
                
                <!-- Menu Grid for Desktop -->
                <div class="menu-grid mb-8">
                    <div class="menu-card main-course">
                        <h3 class="font-bold text-lg text-orange-600">Main Course</h3>
                        <div class="text-gray-800 space-y-1">
                            <div class="menu-item">Ambur special Mutton Dum Biryani</div>
                            <div class="menu-item">Dindigul Dum Biryani</div>
                            <div class="menu-item">Thalassery Biryani</div>
                            <div class="menu-item">Jalfrezi Veg Biryani</div>
                            <div class="menu-item">Mangalorean Biryani</div>
                        </div>
                    </div>
                    
                    <div class="menu-card starter">
                        <h3 class="font-bold text-lg text-red-600">Starter</h3>
                        <div class="text-gray-800 space-y-1">
                            <div class="menu-item">Mutton Nenjulambu Soup</div>
                            <div class="menu-item">Malabar Fish Curry / Thokku</div>
                            <div class="menu-item">Chicken Kebab</div>
                        </div>
                    </div>
                    
                    <div class="menu-card sides">
                        <h3 class="font-bold text-lg text-green-600">Sides & Accompaniments</h3>
                        <div class="text-gray-800 space-y-1">
                            <div class="menu-item">Kathirikai Katta</div>
                            <div class="menu-item">Onion Raita</div>
                            <div class="menu-item">Satti Thayir</div>
                            <div class="menu-item">Rasam</div>
                             <div class="menu-item">Gobi Kurkure</div>
                              <div class="menu-item">Sadham</div>
                              <div class="menu-item">Appam</div>
                        </div>
                    </div>
                    
                    <div class="menu-card dessert">
                        <h3 class="font-bold text-lg text-purple-600">Desserts</h3>
                        <div class="text-gray-800 space-y-1">
                            <div class="menu-item">Malai Bread Halwa</div>
                            <div class="menu-item">Gulkand Phirni</div>
                            <div class="menu-item">Vazhapalam</div>
                            <div class="menu-item">Vetrilai Pakku</div>
                            <div class="menu-item">Ice Cream</div>
                            
                        </div>
                    </div>
                </div>

                <p class="text-gray-800 text-lg leading-relaxed content-text mb-8">
                    Join us for a spectacular Independence Day celebration featuring the finest biryani varieties from across Tamil Nadu. 
                    Experience authentic flavors, traditional recipes, and festive entertainment in the heart of Bhavani. 
                    Perfect for families and food enthusiasts alike!
                </p>
                
               <div style="text-align: center; padding: 10px; color: #888;">
                    <small>
                        POWERED BY 
                        <strong style="color: #1D204B;">
                            <span style="color: #F29C1F;">V-</span>
                            Fran
                        </strong>
                    </small>
                </div>
                 <div class="text-center text-sm text-gray-500 mt-6">
      
      <a href="terms-and-conditions.html" target="_blank" class="text-pink-600 hover:underline">Terms & Conditions</a> and 
      <a href="privacy-policy.html" target="_blank" class="text-pink-600 hover:underline">Privacy Policy</a>.
   
    </div>


  <!-- Modal Script -->
  <script>
    function openModal(id) {
      document.getElementById(id).classList.remove('hidden');
    }

    function closeModal(id) {
      document.getElementById(id).classList.add('hidden');
    }
  </script>
            </div>
        </div>
    </div>
    
    <!-- Mobile Sticky Booking Button -->
    <div class="lg:hidden sticky-booking-mobile">
        <div>
            <div class="text-lg font-bold text-orange-600">â‚¹<?php echo $event_price3;?></div>
            <div class="text-xs text-gray-600">Book before <?php echo $booking_closes; ?></div>
        </div>
        <button onclick="window.location.href='https://hotelpavieshpark.in/briyani_booking.php'" class="gradient-button text-white font-semibold px-12 py-3 rounded-full shadow-button transform active:scale-95 transition-transform">
            Book Now
        </button>
    </div>
    

    <!-- Mobile viewport fix -->
    <script>
        // Prevent zooming on input focus
        document.addEventListener('DOMContentLoaded', function() {
            if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
                document.querySelector('meta[name="viewport"]').setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0');
            }
            
            // Add smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });
        });
    </script>
<script>
alert("Bookings are open from August 6 to August 14. Don't miss out!");

  document.addEventListener('DOMContentLoaded', function() {
    const today = new Date();
    const bookingStartDate = new Date('August 6, 2025 00:00:00');
    const bookingEndDate = new Date('August 14, 2025 23:59:59');
    const eventDate = new Date('August 15, 2025 00:00:00');

    // Disable if:
    // - Before August 6 (booking not open)
    // - After August 14 (booking closed, including event day)
    const shouldDisable = today < bookingStartDate || today > bookingEndDate;

    const buttons = document.querySelectorAll('button');
    buttons.forEach(button => {
      button.disabled = shouldDisable;
      
      if (shouldDisable) {
        button.style.opacity = '0.6';
        button.style.cursor = 'not-allowed';
      } else {
        button.style.opacity = '1';
        button.style.cursor = 'pointer';
      }
    });

    // Optional: Show a message if disabled
    if (shouldDisable) {
      const message = today < bookingStartDate 
        ? "Bookings will open on August 6, 2025" 
        : "Bookings are now closed";
      console.log(message); // Or display on the page
    }
  });
</script>    
</body>
</html>