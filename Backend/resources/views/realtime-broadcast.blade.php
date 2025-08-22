<!DOCTYPE html>
<html>
<head>
    <title>📦 MarketPlace Socket Test</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>

    <style>
        body { font-family: sans-serif; padding: 20px; background: #f9f9f9; }
        .box {
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 0 10px #ddd;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

    <h1>🚚 New Shipment Request Monitor</h1>
    <div id="shipments"></div>

    <script>
        const user = {
            shipping_company: { id: 2 }
        };
        
        const companyId = user.shipping_company.id;
        const token = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiIxIiwianRpIjoiODcwODM2MzAyMWFiYmE3NjIxNGFkYzU5ZmM0MzNkMGY1NTdkNjdjYjllODMyNGZkOGM3NzY5NjMzMjk0ZGUwODk5NDU0Y2IwMDRkZGQ5OGYiLCJpYXQiOjE3NTU4NzU3MjcuODQwNDU3LCJuYmYiOjE3NTU4NzU3MjcuODQwNDU5LCJleHAiOjE3NjM4MjQ1MjcuODMyOTUxLCJzdWIiOiIyIiwic2NvcGVzIjpbXX0.VSGR5URsU7N00bpNAkOyZStQYkB-Bi6BUZkTB4xNQaoigtL9RjaUaSw-Y6GP17yaqhWL3Q1OtbQLgL3bDfw38_rxEGshaTaS8as8ePNqRz7fN1ojqoWAj8udVV1D_7KbXV30aPs3fvXgdFKgNgEDPOjNBSCu42MszTrIKcHiNmilBkIiKzDNEtY5rW-wAD52qLAMwHdDWvmeAp_fLc9rCUhg0kZv1pSYmJWk7Q6-eCKnQbn9LF2WUKLDY4UdquVrrXj5EdW6kSUL-OOOTo3f2W01tXGQSJfyXRozjl1inQ6qv52wIfNEe01yTuobUudEItuHfFMAMunjbOEJwXXjbXzmNUmuq2LBo2ogscUM0TrYPU7cjzO8eR3sPqNAVtmU1r778_kyL-5nSMl0IiE04f1jOUXJTK8hV8LQX07OaQonqxWLijlhgQgE2gJVNGZI8RRhbJyOJCcIYMZToK4G81EWXP95vZmG609d_4Bq87Pz8m13XdnvwzqlIF-JtA2WWdazJrHji0dPHGjc60NnQCaBn3rjUO2C6k6ruOpNxPBA_vX4nZUyWfT5XMYPAh6ZyNiiMrMMQIuQ76P1YNkH-PQpBxRj-RQeiy84MHKW0YdLD_7CenGeAj2ugBKdivMCwa31WQpJs_BxuL_1mhjA9O62ySli0tm4ErvAERXbUDE';
        const pusher = new Pusher('5e1d90d0dd1787d3dd27', {
            cluster: 'us2',
            authEndpoint: "https://backend.test/api/custom-broadcasting-auth",
            auth: {
                headers: {
                    'Authorization': 'Bearer' + token,
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            },
            forceTLS: true
        });

        const channelName = `private-marketPlace.shipping.${companyId}`;

        const channel = pusher.subscribe(channelName);

        channel.bind('pusher:subscription_succeeded', () => {
            console.log(`✅ Subscribed to ${channelName}`);
        });

        channel.bind('pusher:subscription_error', (err) => {
            console.error('❌ Subscription error:', err);
        });

        channel.bind('shipment-request.created', function(data) {
            console.log("📦 New Shipment:", data);

            const box = document.createElement('div');
            box.className = 'box';

            box.innerHTML = `
                <strong>ID:</strong> ${data.id}<br>
                <strong>Factory:</strong> ${data.factoryName}<br>
                <strong>From:</strong> ${data.fromCity.name}<br>
                <strong>To:</strong> ${data.toCity.name}<br>
                <strong>Instant:</strong> ${data.instantDelivery ? 'Yes' : 'No'}<br>
                <img src="${data.factoryImage}" width="100">
            `;

            document.getElementById('shipments').prepend(box);
        });
    </script>

</body>
</html>
