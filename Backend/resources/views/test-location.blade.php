<!DOCTYPE html>
<html>
<head>
    <title>Live Trip Location</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>

    <style>
        body { font-family: sans-serif; padding: 20px; }
        .location-box { font-size: 20px; margin-top: 20px; }
    </style>
</head>
<body>

    <h1>📍 Live Trip Location</h1>

    <div class="location-box">
        <strong>Latitude:</strong> <span id="lat">--</span><br>
        <strong>Longitude:</strong> <span id="long">--</span>
    </div>

    <script>
    // 1. تهيئة Pusher
    const pusher = new Pusher('5e1d90d0dd1787d3dd27', {
        cluster: 'us2',
        forceTLS: true,
        enabledTransports: ['ws', 'wss']
    });

    // 2. التحقق من الاتصال
    pusher.connection.bind('connected', () => {
        console.log('✅ Pusher connected. Socket ID:', pusher.connection.socket_id);
        
        // 3. الاشتراك في القناة الصحيحة (trip.12 كما في API)
        const channel = pusher.subscribe('trip.TR000000012');
        
        // 4. تحقق من نجاح الاشتراك
        channel.bind('pusher:subscription_succeeded', () => {
            console.log('🎉 Successfully subscribed to channel: trip.TR000000012');
            
            // 5. الاستماع للحدث المباشر
            channel.bind('trip.updated', (data) => {
                console.log('📡 Raw Event Data:', data);
                document.getElementById('lat').textContent = data.lat;
                document.getElementById('long').textContent = data.long;
            });
        });
        
        // 6. معالجة أخطاء الاشتراك
        channel.bind('pusher:subscription_error', (error) => {
            console.error('❌ Subscription error:', error);
        });
    });

    // 7. معالجة أخطاء الاتصال
    pusher.connection.bind('error', (err) => {
        console.error('❌ Connection error:', err);
    });
    </script>
</body>
</html>