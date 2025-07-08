<!DOCTYPE html>
<html>
<head>
    <title>🔒 Private Trip Tracker</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

    <style>
        body { font-family: sans-serif; padding: 20px; }
        .location-box { font-size: 20px; margin-top: 20px; }
    </style>
</head>
<body>
    <h1>🔐 Private Trip Location: {{ $tripCode }}</h1>

    <div class="location-box">
        <strong>Latitude:</strong> <span id="lat">--</span><br>
        <strong>Longitude:</strong> <span id="long">--</span>
    </div>

    <script>
        window.Echo = undefined; // reset if already loaded
        window.Pusher = Pusher;

        Pusher.logToConsole = true;

        const pusher = new Pusher('{{ env('PUSHER_APP_KEY') }}', {
            cluster: '{{ env('PUSHER_APP_CLUSTER') }}',
            authEndpoint: '/pusher/auth',
            auth: {
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            }
        });

        const channel = pusher.subscribe('private-trip.{{ $tripCode }}');

        channel.bind('pusher:subscription_succeeded', () => {
            console.log('✅ Subscribed to private-trip.{{ $tripCode }}');
        });

        channel.bind('location.updated', (data) => {
            console.log('📍 Location Update:', data);
            document.getElementById('lat').textContent = data.lat;
            document.getElementById('long').textContent = data.long;
        });

        channel.bind('pusher:subscription_error', (status) => {
            console.error('❌ Subscription Error:', status);
        });
    </script>
</body>
</html>
