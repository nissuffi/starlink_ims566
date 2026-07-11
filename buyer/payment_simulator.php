<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/functions.php';

// Retrieve mockup payment params
$bill_code = isset($_GET['bill_code']) ? sanitize_input($_GET['bill_code']) : 'MOCK_CODE';
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$amount = isset($_GET['amount']) ? (float)$_GET['amount'] : 0.00;
$ref_no = isset($_GET['ref_no']) ? sanitize_input($_GET['ref_no']) : '';
$channel = isset($_GET['channel']) ? sanitize_input($_GET['channel']) : 'fpx';

// Identify if it's an order or an advertisement
$is_ad = (strpos($ref_no, 'AD_') === 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ToyyibPay Sandbox Payment Simulator</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        h1, h2, h3 { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl overflow-hidden border border-slate-200">
        
        <!-- Header -->
        <div class="bg-red-700 text-white p-6 text-center relative">
            <div class="absolute top-4 left-4 bg-white/20 px-2 py-0.5 rounded text-[10px] uppercase font-bold tracking-wider">
                Dev Sandbox
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight">toyyib<span>Pay</span></h1>
            <p class="text-xs text-red-200 mt-1">Simulated Online Payment Gateway</p>
        </div>
        
        <!-- Content Body -->
        <div class="p-8 space-y-6">
            <!-- Alert Info -->
            <div class="bg-blue-50 border border-blue-200 text-blue-800 p-4 rounded-2xl text-xs space-y-1.5">
                <p class="font-bold"><i class="fa-solid fa-circle-info mr-1"></i>Local Simulation Mode</p>
                <p class="text-blue-700 leading-relaxed">Mimicking payment channel: <span class="font-extrabold uppercase text-blue-900"><?php echo htmlspecialchars($channel); ?></span>.</p>
            </div>
            
            <!-- Details Grid -->
            <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200 space-y-3.5 text-sm">
                <div class="flex justify-between items-center text-slate-500">
                    <span>Merchant Name:</span>
                    <span class="font-bold text-slate-800">Starlink2 Malaysia</span>
                </div>
                <div class="flex justify-between items-center text-slate-500">
                    <span>Payment For:</span>
                    <span class="font-bold text-slate-800"><?php echo $is_ad ? 'Advertisement Booster' : 'Wholesale Order'; ?></span>
                </div>
                <div class="flex justify-between items-center text-slate-500">
                    <span>Reference No:</span>
                    <span class="font-bold text-slate-800"><?php echo $ref_no; ?></span>
                </div>
                <div class="flex justify-between items-center text-slate-500">
                    <span>Bill Code:</span>
                    <span class="font-mono text-xs bg-slate-200 px-2 py-0.5 rounded text-slate-700"><?php echo $bill_code; ?></span>
                </div>
                <hr class="border-slate-200 my-2">
                <div class="flex justify-between items-baseline">
                    <span class="font-bold text-slate-700">Amount Payable:</span>
                    <span class="text-2xl font-black text-red-700"><?php echo format_price($amount); ?></span>
                </div>
            </div>
            
            <!-- Dynamic Channel Selector Tabs inside Simulator -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Change Payment Method</label>
                <div class="grid grid-cols-3 gap-2 bg-slate-50 p-1 rounded-xl border border-slate-200 text-[11px] font-bold text-center">
                    <a href="payment_simulator.php?bill_code=<?php echo urlencode($bill_code); ?>&order_id=<?php echo $order_id; ?>&amount=<?php echo $amount; ?>&ref_no=<?php echo urlencode($ref_no); ?>&channel=fpx" class="py-2 rounded-lg transition-all <?php echo $channel === 'fpx' ? 'bg-red-700 text-white shadow' : 'text-slate-600 hover:text-slate-800'; ?>">
                        <i class="fa-solid fa-building-columns mr-1"></i>FPX
                    </a>
                    <a href="payment_simulator.php?bill_code=<?php echo urlencode($bill_code); ?>&order_id=<?php echo $order_id; ?>&amount=<?php echo $amount; ?>&ref_no=<?php echo urlencode($ref_no); ?>&channel=qr" class="py-2 rounded-lg transition-all <?php echo $channel === 'qr' ? 'bg-red-700 text-white shadow' : 'text-slate-600 hover:text-slate-800'; ?>">
                        <i class="fa-solid fa-qrcode mr-1"></i>QR Code
                    </a>
                    <a href="payment_simulator.php?bill_code=<?php echo urlencode($bill_code); ?>&order_id=<?php echo $order_id; ?>&amount=<?php echo $amount; ?>&ref_no=<?php echo urlencode($ref_no); ?>&channel=card" class="py-2 rounded-lg transition-all <?php echo $channel === 'card' ? 'bg-red-700 text-white shadow' : 'text-slate-600 hover:text-slate-800'; ?>">
                        <i class="fa-solid fa-credit-card mr-1"></i>Card
                    </a>
                </div>
            </div>
            
            <!-- Simulated Form Views -->
            <?php if ($channel === 'fpx'): ?>
                <!-- FPX Bank Selector View -->
                <div class="space-y-3">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Select Bank (FPX)</label>
                    <select class="w-full bg-slate-50 border border-slate-250 rounded-xl px-4 py-3 text-slate-800 text-sm focus:outline-none focus:border-red-700 transition-all font-semibold">
                        <option value="maybank">Maybank2u</option>
                        <option value="cimb">CIMB Clicks</option>
                        <option value="publicbank">Public Bank</option>
                        <option value="rhb">RHB Now</option>
                        <option value="bankislam">Bank Islam</option>
                        <option value="hlb">Hong Leong Connect</option>
                        <option value="ambank">AmOnline</option>
                    </select>
                    <p class="text-[10px] text-slate-400">You will be redirected to your secure bank login to authenticate payment.</p>
                </div>
                
            <?php elseif ($channel === 'qr'): ?>
                <!-- DuitNow QR Scanner View -->
                <div class="space-y-4 flex flex-col items-center justify-center text-center">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider self-start">Scan DuitNow QR</label>
                    
                    <div class="relative p-4 bg-white border-2 border-red-500 rounded-3xl shadow-sm flex flex-col items-center">
                        <!-- DuitNow Header Badge -->
                        <div class="bg-red-500 text-white font-extrabold px-4 py-1 rounded-full text-[10px] uppercase tracking-wider mb-3">
                            DuitNow QR
                        </div>
                        <!-- Mock QR Pattern -->
                        <div class="w-40 h-40 bg-slate-100 rounded-2xl flex items-center justify-center border border-slate-200 relative overflow-hidden">
                            <i class="fa-solid fa-qrcode text-8xl text-slate-800 opacity-80"></i>
                            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-red-500/10 to-transparent animate-pulse"></div>
                        </div>
                        <p class="text-[9px] text-slate-400 mt-2.5">Starlink B2B Payment Gateway QR</p>
                    </div>
                    
                    <p class="text-[10px] text-slate-400 max-w-xs">Scan using your bank e-wallet or GrabPay/TnG app to complete transfer.</p>
                </div>
                
            <?php elseif ($channel === 'card'): ?>
                <!-- Credit Card Detail Input Form -->
                <div class="space-y-4">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Card Payment Details</label>
                    
                    <!-- Styled Mock Card Preview -->
                    <div class="bg-gradient-to-br from-slate-850 to-slate-900 text-white rounded-2xl p-5 shadow-md relative overflow-hidden flex flex-col justify-between h-36 border border-slate-700">
                        <div class="absolute -right-8 -top-8 w-24 h-24 bg-white/5 rounded-full"></div>
                        <div class="flex justify-between items-start">
                            <i class="fa-solid fa-microchip text-3xl text-amber-300 opacity-90"></i>
                            <i class="fa-brands fa-cc-visa text-3xl text-white/80"></i>
                        </div>
                        <div class="space-y-1 mt-4">
                            <div class="text-sm font-mono tracking-widest text-slate-300">•••• •••• •••• ••••</div>
                            <div class="flex justify-between items-center text-[9px] text-slate-400 uppercase tracking-wider font-semibold">
                                <span>Cardholder Name</span>
                                <span>Expiry</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Simple Input Mockups -->
                    <div class="space-y-3 text-xs">
                        <div>
                            <input type="text" placeholder="Cardholder Name" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:border-red-700 transition-all font-semibold">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <input type="text" placeholder="Card Number (16-digit)" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:border-red-700 transition-all font-semibold">
                            </div>
                            <div>
                                <input type="text" placeholder="CVV" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:border-red-700 transition-all font-semibold">
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="grid grid-cols-2 gap-4 pt-2">
                <!-- Success Button -->
                <a href="payment_success.php?status_id=1&billcode=<?php echo $bill_code; ?>&order_id=<?php echo $order_id; ?>&ref_no=<?php echo $ref_no; ?>&channel=<?php echo urlencode($channel); ?>" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3.5 rounded-xl shadow text-center text-sm transition-all duration-200 flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Confirm Payment</span>
                </a>
                
                <!-- Failed/Cancel Button -->
                <a href="payment_failed.php?status_id=3&billcode=<?php echo $bill_code; ?>&order_id=<?php echo $order_id; ?>&ref_no=<?php echo $ref_no; ?>" class="w-full bg-slate-100 hover:bg-red-50 hover:text-red-700 text-slate-600 border border-slate-300 font-bold py-3.5 rounded-xl text-center text-sm transition-all duration-200 flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-circle-xmark"></i>
                    <span>Cancel Payment</span>
                </a>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="bg-slate-50 border-t border-slate-100 p-4 text-center text-[10px] text-slate-400">
            Powered by ToyyibPay API Simulator. Strictly for local testing.
        </div>
    </div>
</body>
</html>
