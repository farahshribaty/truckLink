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
        const companyId = 1;

        const pusher = new Pusher('5e1d90d0dd1787d3dd27', {
            cluster: 'us2',
            authEndpoint: "https://backend.test/broadcasting/auth",
            auth: {
                headers: {
                    'Authorization': 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiIxIiwianRpIjoiYmI2NzYyMTIzYTZiNjdhYTQ1ZjUxM2M3MDMxYmQ3OGJmYjFiNGYzOTEzMjU3OTYxZDk2MTU0NzljZjE1MzhhZjZkOWNlYmVkYzdiOGFlZjEiLCJpYXQiOjE3NTMxNzA2MjAuNDg5ODA5LCJuYmYiOjE3NTMxNzA2MjAuNDg5ODEyLCJleHAiOjE3NjExMTk0MjAuNDY5MDg2LCJzdWIiOiIxIiwic2NvcGVzIjpbXX0.qTnBwuOD1OdI6_d5y2h0JB1vRjKlIeJ3Xx4yh5cAAsGxkoce5Q0cW7CuNtRQ2gtUXTCgMMFp0LvyShxCivTSw3pmEp-fOkaaypTO5qWD_FZNwq5jpXggPqjet8Yusc5p5CNklNxIqL_8igjxX1nC4FkbfS5xb7ud3INJcGYmHI2JMqoD4dHkEdxf6FZ-ZswIvuJlyO6cuBQeVagzdZE7S8ydumOzo9HrJppfJUyqgIfZbsmlo3u7JWx_7SDpDnk3h8-rlxLTsCKvQPdB1MBuq-gErSSPkuBLyCcdYY3jPMJDHAqr2TOxdgsGqZzt6cmfCtIVts4KZle2FVRE2_I2rz6de-ULr_3s3O7QiNIsC_f-BzHnhLs0Cifh-w7RUakYAA9T_YTnZ2UKgdvfCaJyWIZDzQdUDsXPXrR6PYRfdO30I5YhAfzZDnIk1vruiqghG2hYTiamFiKB8N5hZ29zmnwu7EbXHmw9yFfztV3QAnwxXXj7FQBmtdCb2m_72tJ2yOul2IUZ1HN4JSmlsmEcZnU8n4hOUwgaLcFHnGA6_g8zr9MQkgQN1pgRuTYHuczPVKjVB8jS2HaEVkegtkZN0KXVYrOw5xf-TReP8CrvN2Zm-TJ9DL6X2-OrvsMnNfOPyGChkUgnpZz7LQwzPwRWJcBvdwLJWQJH2BN1GD-j-w8',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            },
            forceTLS: true
        });

        const channelName = `private-market-place.shipping.${companyId}`;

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
